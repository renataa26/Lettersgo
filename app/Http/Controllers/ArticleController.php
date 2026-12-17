<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Article;
use App\Models\Read;
use App\Support\AutoModerator;
use App\Support\Recommender;
use App\Support\Sanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Mengelola artikel LETTERSGO, mulai dari pembuatan hingga interaksi pembaca.
 */
class ArticleController extends Controller
{
    /**
     * Memastikan pengguna yang sedang login adalah pemilik artikel.
     */
    private function ensureOwner(Article $article): void
    {
        $user = auth()->user();

        abort_unless(
            $user && $user->id === $article->user_id,
            403
        );
    }

    /**
     * Menampilkan detail artikel beserta informasi interaksi pembaca.
     */
    public function show(Article $article)
    {
        $user = auth()->user();

        // Artikel yang tidak boleh dilihat pengguna akan menghasilkan 404.
        abort_unless($article->canView($user), 404);

        // Ambil data penulis agar tidak perlu query tambahan di halaman Blade.
        $article->load('user');

        $isOwner = $user && $user->id === $article->user_id;
        $isPremiumLocked = $article->requiresPlus() && !$article->canRead($user);

        if ($isPremiumLocked) {
            // Jangan kirim cuplikan isi Premium kepada pengguna tanpa Plus.
            $article->setAttribute('body', '');
        }

        // Tambahkan jumlah tayangan satu kali per sesi untuk artikel ini.
        $viewSessionKey = "v{$article->id}";

        if (!session()->has($viewSessionKey)) {
            $article->increment('views_count');
            session([$viewSessionKey => 1]);
        }

        // Simpan atau perbarui riwayat baca jika pembacanya bukan pemilik artikel.
        if ($user && !$isOwner) {
            $read = Read::firstOrCreate([
                'user_id' => $user->id,
                'article_id' => $article->id,
            ]);
            $read->touch();

            // Sinyal minat: pertama kali membuka artikel ini.
            if ($read->wasRecentlyCreated) {
                Recommender::track($user, 'open', $article);
            }
        }

        return response()->view('article.show', [
            'article' => $article,
            'locked' => $isPremiumLocked,
            'owner' => $isOwner,

            // Periksa apakah pengguna menyukai, menyimpan, atau mengikuti penulis.
            'liked' => $user
                ? $user->likes()->whereKey($article->id)->exists()
                : false,
            'saved' => $user
                ? $user->saves()->whereKey($article->id)->exists()
                : false,
            'following' => $user
                ? $user->following()->whereKey($article->user_id)->exists()
                : false,

            // Tampilkan komentar utama dan balasannya yang tidak disembunyikan.
            'comments' => $article->comments()
                ->whereNull('hidden_at')
                ->where('is_feedback', false)
                ->whereNull('parent_id')
                ->with(['user', 'replies.user'])
                ->latest()
                ->get(),

            // Umpan balik khusus hanya ditampilkan kepada pemilik artikel.
            'feedback' => $isOwner
                ? $article->comments()
                    ->where('is_feedback', true)
                    ->with('user')
                    ->latest()
                    ->get()
                : collect(),

            'commentCount' => $article->comments()->whereNull('hidden_at')->where('is_feedback', false)->count(),
            'likes' => $article->likers()->count(),
            'readers' => $article->views_count,

            // Rekomendasikan maksimal tiga artikel lain dari penulis yang sama.
            'more' => Article::visibleTo($user)
                ->where('articles.user_id', $article->user_id)
                ->where('articles.id', '!=', $article->id)
                ->latest('articles.id')
                ->take(3)
                ->get(),
        ])->header('Cache-Control', 'private, no-store, no-cache, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    /** Topik yang boleh dipakai artikel: kategori bawaan dan minat pilihan pengguna. */
    private function availableTopics(?Article $article = null): array
    {
        $userTopics = (array)(auth()->user()?->setting('minat.interests', []) ?? []);
        return collect(array_merge(config('lettersgo.categories'), $userTopics, [$article?->category]))
            ->map(fn ($topic) => trim((string)$topic))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** Menampilkan formulir untuk membuat artikel baru. */
    public function create()
    {
        return view('article.form', [
            'article' => new Article(),
            'cats' => $this->availableTopics(),
        ]);
    }

    /** Menampilkan formulir edit setelah hak akses pemilik diperiksa. */
    public function edit(Article $article)
    {
        $this->ensureOwner($article);

        return view('article.form', [
            'article' => $article,
            'cats' => $this->availableTopics($article),
        ]);
    }

    /** Menyimpan artikel baru. */
    public function store(Request $request)
    {
        return $this->saveArticle($request, new Article());
    }

    /** Memperbarui artikel yang sudah ada. */
    public function update(Request $request, Article $article)
    {
        $this->ensureOwner($article);

        return $this->saveArticle($request, $article);
    }

    /**
     * Memvalidasi, membersihkan, dan menyimpan data artikel.
     * Method ini dipakai bersama oleh store() dan update().
     */
    private function saveArticle(Request $request, Article $article)
    {
        $data = $request->validate([
            'title' => 'required|max:150',
            'subtitle' => 'nullable|max:250',
            'body' => 'required',
            'category' => [
                'nullable',
                'string',
                'max:40',
                Rule::in($this->availableTopics($article)),
            ],
            'tags' => 'nullable|max:2000',
            'access' => 'required|in:public,premium',
            'aksi' => 'required|in:draft,publish,schedule',
            'publish_at' => 'required_if:aksi,schedule|nullable|date|after:now',
            'cover' => 'nullable|image|max:5120',
            'remove_cover' => 'nullable|boolean',
        ]);

        // Bersihkan HTML untuk mengurangi risiko konten berbahaya.
        $cleanBody = Sanitizer::clean($data['body']);

        // Tolak artikel yang tidak memiliki teks maupun gambar.
        if (trim(strip_tags($cleanBody, '<img>')) === '') {
            return back()
                ->withErrors(['body' => __('Isi tulisan masih kosong')])
                ->withInput();
        }

        // Tag dipisahkan spasi (koma juga diterima), tanpa batas jumlah.
        $tags = collect(preg_split('/[\s,]+/u', (string)($data['tags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($tag) => mb_substr(ltrim($tag, '#'), 0, 40))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $statusByAction = [
            'draft' => 'draft',
            'publish' => 'published',
            'schedule' => 'scheduled',
        ];

        // Hitung perkiraan waktu baca dengan asumsi 200 kata per menit.
        $wordCount = count(preg_split(
            '/\s+/u',
            trim(strip_tags($cleanBody)),
            -1,
            PREG_SPLIT_NO_EMPTY
        ));

        $article->fill([
            'title' => $data['title'],
            'subtitle' => $data['subtitle'] ?? null,
            'body' => $cleanBody,
            'category' => $data['category'] ?? '',
            'access' => $data['access'],
            'comments_on' => $request->boolean('comments_on'),
            'tags' => $tags,
            'status' => $statusByAction[$data['aksi']],
            'publish_at' => $data['aksi'] === 'schedule'
                ? $data['publish_at']
                : null,
            'reading_time' => max(1, (int) ceil($wordCount / 200)),
        ]);

        // Artikel baru dimiliki oleh pengguna yang sedang login.
        $article->user_id ??= auth()->id();

        // Jika cover baru diunggah, hapus cover lama lalu simpan cover baru.
        if ($request->hasFile('cover')) {
            if ($article->cover) {
                Storage::disk('public')->delete($article->cover);
            }

            $article->cover = $request->file('cover')->store('covers', 'public');
        } elseif ($request->boolean('remove_cover') && $article->cover) {
            Storage::disk('public')->delete($article->cover);
            $article->cover = null;
        }

        $article->save();

        // Moderasi otomatis: pindai isi; sembunyikan bila jelas berbahaya/spam, pulihkan bila sudah bersih.
        $hiddenMsg = AutoModerator::reviewArticle($article);
        $article->refresh();

        // Kirim notifikasi kepada pengikut ketika artikel pertama kali diterbitkan.
        if ($article->status === 'published' && !$article->notified && $article->hidden_at === null) {
            $followerIds = $article->user
                ->followers()
                ->get()
                ->filter(fn ($follower) => $follower->wants('new_article'))
                ->pluck('id');

            foreach ($followerIds as $followerId) {
                Activity::create([
                    'user_id' => $followerId,
                    'actor_id' => $article->user_id,
                    'type' => 'new_article',
                    'article_id' => $article->id,
                ]);
            }

            $article->update(['notified' => true]);
        }

        // Arahkan ke halaman artikel jika sudah terbit, selain itu ke profil penulis.
        if ($article->isLive()) {
            return redirect()
                ->route('artikel', $article)
                ->with('ok', __('Artikel diterbitkan'));
        }

        $message = $hiddenMsg ?: ($article->status === 'scheduled'
            ? __('Artikel dijadwalkan')
            : __('Draf disimpan'));

        return redirect()
            ->route('profil.show', $article->user)
            ->with('ok', $message);
    }

    /**
     * Menyimpan draf otomatis ketika pengguna sedang menulis artikel.
     */
    public function autosave(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|integer',
            'title' => 'nullable|max:150',
            'subtitle' => 'nullable|max:250',
            'body' => 'nullable|string',
            'cover' => 'nullable|image|max:5120',
            'remove_cover' => 'nullable|boolean',
        ]);

        // Jika ID tersedia, cari draf lama. Jika tidak, buat draf baru.
        $article = !empty($data['id'])
            ? Article::findOrFail($data['id'])
            : new Article([
                'user_id' => auth()->id(),
                'category' => '',
                'status' => 'draft',
            ]);

        // Pengguna hanya boleh autosave draf miliknya sendiri.
        abort_unless($article->user_id === auth()->id(), 403);
        abort_if($article->exists && $article->status !== 'draft', 409);

        $article->fill([
            'title' => $data['title'] ?: 'Tanpa judul',
            'subtitle' => $data['subtitle'] ?? null,
            'body' => Sanitizer::clean($data['body'] ?? ''),
        ]);

        // Sampul ikut tersimpan saat autosave, sehingga tidak hilang bila draf dibuka ulang.
        if ($request->hasFile('cover')) {
            if ($article->cover) {
                Storage::disk('public')->delete($article->cover);
            }

            $article->cover = $request->file('cover')->store('covers', 'public');
        } elseif ($request->boolean('remove_cover') && $article->cover) {
            Storage::disk('public')->delete($article->cover);
            $article->cover = null;
        }

        $article->save();

        return [
            'id' => $article->id,
            'at' => now()->format('H:i'),
            'cover_url' => $article->coverUrl(),
        ];
    }

    /** Menghapus artikel milik pengguna. */
    public function destroy(Article $article)
    {
        $this->ensureOwner($article);

        // Hapus berkas cover dari penyimpanan publik jika tersedia.
        if ($article->cover) {
            Storage::disk('public')->delete($article->cover);
        }

        $article->delete();

        return redirect()
            ->route('profil')
            ->with('ok', __('Artikel dihapus'));
    }

    /** Menambahkan atau membatalkan tanda suka pada artikel. */
    public function like(Article $article)
    {
        $user = auth()->user();

        abort_unless($article->canRead($user), 404);

        $result = $user->likes()->toggle($article->id);

        // Buat aktivitas hanya ketika like baru ditambahkan.
        if (!empty($result['attached'])) {
            Activity::send($article->user_id, 'like', $article->id);
        }

        // Sinyal minat: suka menaikkan skor topik, batal suka menurunkannya.
        Recommender::track($user, !empty($result['attached']) ? 'like' : 'unlike', $article);

        return back();
    }

    /** Menambahkan atau membatalkan artikel dari daftar tersimpan. */
    public function bookmark(Article $article)
    {
        $user = auth()->user();

        abort_unless($article->canRead($user), 404);

        $result = $user->saves()->toggle($article->id);

        Recommender::track($user, !empty($result['attached']) ? 'save' : 'unsave', $article);

        return back();
    }

    /** Menyematkan atau melepas sematan artikel milik pengguna. */
    public function pin(Article $article)
    {
        $user = auth()->user();

        abort_unless($user && $user->id === $article->user_id, 403);

        // Batasi maksimal tiga artikel yang disematkan oleh satu pengguna.
        if (
            !$article->pinned
            && $user->articles()->where('pinned', true)->count() >= 3
        ) {
            return back()->withErrors([
                'pin' => __('Maksimal 3 artikel disematkan'),
            ]);
        }

        $article->update(['pinned' => !$article->pinned]);

        return back();
    }
}
