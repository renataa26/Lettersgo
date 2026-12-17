<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Article;
use App\Models\Community;
use App\Models\CommunityPost;
use App\Models\CommunityPostComment;
use App\Models\Report;
use App\Models\User;
use App\Support\AutoModerator;
use App\Support\Mentions;
use App\Support\Recommender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Fitur komunitas: daftar, buat, detail, bergabung, postingan, like, komentar, dan peran anggota.
 */
class CommunityController extends Controller
{
    /** Pesan validasi dua bahasa (mengikuti bahasa antarmuka pengguna). */
    private function messages(): array
    {
        return [
            'name.required' => __('Nama komunitas wajib diisi.'),
            'name.max' => __('Nama komunitas maksimal 80 karakter.'),
            'name.unique' => __('Nama komunitas sudah dipakai.'),
            'description.required' => __('Deskripsi wajib diisi.'),
            'description.min' => __('Deskripsi minimal 20 karakter.'),
            'description.max' => __('Deskripsi maksimal 600 karakter.'),
            'category.required' => __('Pilih salah satu kategori.'),
            'category.in' => __('Kategori tidak valid.'),
            'rules.max' => __('Aturan komunitas maksimal 1500 karakter.'),
            'cover.image' => __('Foto sampul harus berupa gambar.'),
            'avatar.image' => __('Foto profil komunitas harus berupa gambar.'),
            'avatar.max' => __('Ukuran foto profil komunitas maksimal 5 MB.'),
            'cover.max' => __('Ukuran foto sampul maksimal 5 MB.'),
            'body.required' => __('Isi postingan tidak boleh kosong.'),
            'body.max' => __('Postingan maksimal 2000 karakter.'),
        ];
    }

    public function index(Request $r)
    {
        $u = auth()->user();
        $cats = config('lettersgo.categories');
        $cat = in_array($r->query('kategori'), $cats, true) ? $r->query('kategori') : null;

        $byCat = Community::query()->when($cat, fn ($q) => $q->where('category', $cat))
            ->orderByDesc('members_count')->take(12)->get();

        return view('communities.index', [
            'recommended' => Recommender::communities($u, 6),
            'popular' => Community::orderByDesc('members_count')->orderByDesc('posts_count')->take(6)->get(),
            'cats' => $cats,
            'cat' => $cat,
            'byCat' => $byCat,
            'joined' => $u ? $u->communities()->orderByDesc('community_members.created_at')->get() : collect(),
            'latest' => CommunityPost::with(['user', 'community'])->latest('id')->take(8)->get(),
        ]);
    }

    private function availableTopics(?Community $community = null): array
    {
        $userTopics = (array)(auth()->user()?->setting('minat.interests', []) ?? []);
        return collect(array_merge(config('lettersgo.categories'), $userTopics, [$community?->category]))
            ->map(fn ($topic) => trim((string)$topic))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function create()
    {
        return view('communities.form', ['community' => null, 'cats' => $this->availableTopics()]);
    }

    private function rulesFor(?Community $c = null): array
    {
        return [
            'name' => ['required', 'max:80', Rule::unique('communities', 'name')->ignore($c?->id)],
            'description' => 'required|max:600',
            'category' => ['required', Rule::in($this->availableTopics($c))],
            'rules' => 'nullable|max:1500',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ];
    }

    public function store(Request $r)
    {
        $u = auth()->user();
        $d = $r->validate($this->rulesFor(), $this->messages());
        $c = Community::create([
            'owner_id' => $u->id,
            'name' => $d['name'],
            'slug' => Community::uniqueSlug($d['name']),
            'description' => $d['description'],
            'category' => $d['category'],
            'rules' => $d['rules'] ?? null,
            'cover' => $r->hasFile('cover') ? $r->file('cover')->store('komunitas', 'public') : null,
            'avatar' => $r->hasFile('avatar') ? $r->file('avatar')->store('komunitas', 'public') : null,
            'last_activity_at' => now(),
        ]);
        $c->members()->attach($u->id, ['role' => 'owner']);
        $c->refreshCounts();

        return redirect()->route('komunitas.show', $c)->with('ok', __('Komunitas berhasil dibuat.'));
    }

    public function show(Community $community)
    {
        $u = auth()->user();
        $role = $community->roleOf($u);
        $community->load('owner');

        return view('communities.show', [
            'c' => $community,
            'role' => $role,
            'isMember' => $role !== null,
            'canMod' => $community->canModerate($u),
            'posts' => $community->posts()->with(['user', 'article.user', 'comments.user'])->withExists(['likers as liked' => fn ($q) => $q->where('users.id', $u?->id ?? 0)])
                ->latest('id')->take(30)->get(),
            'members' => $community->members()->orderByRaw("CASE community_members.role WHEN 'owner' THEN 0 WHEN 'moderator' THEN 1 ELSE 2 END")->orderBy('community_members.created_at')->get(),
            'staff' => $community->members()->wherePivotIn('role', ['owner', 'moderator'])->orderByRaw("CASE community_members.role WHEN 'owner' THEN 0 ELSE 1 END")->get(),
            'myArticles' => $u ? Article::published()->where('articles.user_id', $u->id)->latest('articles.id')->take(30)->get(['articles.id', 'articles.title']) : collect(),
        ]);
    }

    public function edit(Community $community)
    {
        abort_unless($this->isOwner($community), 403);

        return view('communities.form', ['community' => $community, 'cats' => $this->availableTopics($community)]);
    }

    public function update(Request $r, Community $community)
    {
        abort_unless($this->isOwner($community), 403);
        $d = $r->validate($this->rulesFor($community), $this->messages());
        foreach (['cover', 'avatar'] as $field) {
            if ($r->hasFile($field)) {
                if ($community->{$field}) {
                    Storage::disk('public')->delete($community->{$field});
                }
                $d[$field] = $r->file($field)->store('komunitas', 'public');
            } elseif ($r->boolean('remove_'.$field)) {
                if ($community->{$field}) {
                    Storage::disk('public')->delete($community->{$field});
                }
                $d[$field] = null;
            } else {
                unset($d[$field]);
            }
        }
        $community->update($d);

        return redirect()->route('komunitas.show', $community)->with('ok', __('Komunitas diperbarui.'));
    }

    private function isOwner(Community $c): bool
    {
        $u = auth()->user();

        return $u && ($u->id === $c->owner_id);
    }

    public function join(Community $community)
    {
        $u = auth()->user();
        if ($community->roleOf($u) === null) {
            $community->members()->attach($u->id, ['role' => 'member']);
            $community->refreshCounts(true);
            Recommender::trackCategory($u, 'join', $community->category);
            Activity::send($community->owner_id, 'c_join', null, $community->id);
        }

        return back()->with('ok', __('Kamu bergabung ke :name.', ['name' => $community->name]));
    }

    public function leave(Community $community)
    {
        $u = auth()->user();
        if ($community->owner_id === $u->id) {
            return back()->withErrors(['komunitas' => __('Pemilik tidak bisa keluar dari komunitasnya.')]);
        }
        $community->members()->detach($u->id);
        $community->refreshCounts();

        return back()->with('ok', __('Kamu keluar dari :name.', ['name' => $community->name]));
    }

    private function requireMember(Community $c): void
    {
        abort_unless($c->roleOf(auth()->user()) !== null, 403, __('Gabung ke komunitas untuk berpartisipasi.'));
    }

    public function post(Request $r, Community $community)
    {
        $u = auth()->user();
        $this->requireMember($community);
        $d = $r->validate(['body' => 'required|max:2000', 'article_id' => 'nullable|integer'], $this->messages());
        // Moderasi otomatis: tolak pesan yang jelas berbahaya/spam (tidak ada yang dihapus, hanya tidak dipublikasikan).
        $chk = AutoModerator::check($d['body'], $u);
        if ($chk['tier'] === 'block') {
            return back()->withErrors(['body' => __('Postingan ditolak otomatis: :r.', ['r' => implode('; ', $chk['reasons'])])])->withInput();
        }
        $articleId = null;
        if (!empty($d['article_id'])) {
            $articleId = Article::published()->where('articles.user_id', $u->id)->whereKey($d['article_id'])->value('articles.id');
        }
        $post = $community->posts()->create(['user_id' => $u->id, 'body' => $d['body'], 'article_id' => $articleId]);
        $community->refreshCounts(true);
        Mentions::notify($post->body, null, $community->id, $post->id);
        // Beri tahu pemilik dan moderator.
        $community->members()->wherePivotIn('role', ['owner', 'moderator'])->pluck('users.id')->each(
            fn ($id) => Activity::send((int)$id, 'c_post', null, $community->id, $post->id)
        );

        return redirect()->to(route('komunitas.show', $community).'#p'.$post->id)->with('ok', __('Postingan terkirim.'));
    }

    public function destroyPost(Community $community, CommunityPost $post)
    {
        abort_unless($post->community_id === $community->id, 404);
        $u = auth()->user();
        abort_unless($u->id === $post->user_id || $community->canModerate($u), 403);
        $post->delete();
        $community->refreshCounts();

        return back()->with('ok', __('Postingan dihapus.'));
    }

    public function like(Community $community, CommunityPost $post)
    {
        abort_unless($post->community_id === $community->id, 404);
        $u = auth()->user();
        $this->requireMember($community);
        $res = $post->likers()->toggle($u->id);
        $post->update(['likes_count' => $post->likers()->count()]);
        if (!empty($res['attached'])) {
            Activity::send($post->user_id, 'c_like', null, $community->id, $post->id);
        }

        return redirect()->to(route('komunitas.show', $community).'#p'.$post->id);
    }

    public function comment(Request $r, Community $community, CommunityPost $post)
    {
        abort_unless($post->community_id === $community->id, 404);
        $u = auth()->user();
        $this->requireMember($community);
        $d = $r->validate(['body' => 'required|max:1000', 'parent_id' => 'nullable|integer'], $this->messages());
        $chk = AutoModerator::check($d['body'], $u);
        if ($chk['tier'] === 'block') {
            return back()->withErrors(['body' => __('Komentar ditolak otomatis: :r.', ['r' => implode('; ', $chk['reasons'])])])->withInput();
        }
        // Balasan: induk harus komentar di postingan yang sama. Balasan dari balasan dikaitkan ke komentar teratas.
        $target = null;
        $parentId = null;
        if (!empty($d['parent_id'])) {
            $target = CommunityPostComment::where('community_post_id', $post->id)->find($d['parent_id']);
            abort_unless($target, 404);
            $parentId = $target->parent_id ?: $target->id;
        }
        $new = CommunityPostComment::create(['community_post_id' => $post->id, 'user_id' => $u->id, 'parent_id' => $parentId, 'body' => $d['body']]);
        $post->update(['comments_count' => $post->comments()->count()]);
        $skip = [$post->user_id];
        if ($target && $target->user_id !== $post->user_id) {
            Activity::send($target->user_id, 'reply', null, $community->id, $post->id);
            $skip[] = $target->user_id;
        }
        Activity::send($post->user_id, 'c_comment', null, $community->id, $post->id);
        Mentions::notify($d['body'], null, $community->id, $post->id, $skip);

        return redirect()->to(route('komunitas.show', $community).'#cm'.$new->id);
    }

    public function destroyComment(Community $community, CommunityPostComment $comment)
    {
        $post = $comment->post;
        abort_unless($post && $post->community_id === $community->id, 404);
        $u = auth()->user();
        abort_unless($u->id === $comment->user_id || $community->canModerate($u), 403);
        $comment->delete();
        $post->update(['comments_count' => $post->comments()->count()]);

        return back();
    }

    /** Hanya pemilik yang boleh menghapus komunitas (postingan, komentar, dan keanggotaan ikut terhapus). */
    public function destroy(Community $community)
    {
        abort_unless($this->isOwner($community), 403);
        foreach ([$community->cover, $community->avatar] as $file) {
            if ($file) {
                Storage::disk('public')->delete($file);
            }
        }
        Activity::where('community_id', $community->id)->delete();
        Report::where('reportable_type', Community::class)->where('reportable_id', $community->id)->delete();
        $community->delete();

        return redirect()->route('komunitas')->with('ok', __('Komunitas dihapus.'));
    }

    /** Pemilik menaikkan anggota menjadi moderator atau menurunkannya kembali. */
    public function role(Request $r, Community $community, User $user)
    {
        abort_unless($this->isOwner($community), 403);
        $role = $r->validate(['role' => 'required|in:moderator,member'])['role'];
        abort_if($user->id === $community->owner_id, 403);
        $before = $community->roleOf($user);
        abort_unless($before !== null, 404);
        $community->members()->updateExistingPivot($user->id, ['role' => $role]);
        // Beri tahu anggota yang perannya berubah (selalu terkirim, karena menyangkut tanggung jawabnya).
        if ($before !== $role) {
            $this->notifyRole($user->id, $role === 'moderator' ? 'c_mod' : 'c_demod', $community);
        }

        return back()->with('ok', __('Peran anggota diperbarui.'));
    }

    /** Moderator melepas perannya sendiri (kembali menjadi anggota biasa) dan pemilik diberi tahu. */
    public function stepDown(Community $community)
    {
        $u = auth()->user();
        abort_unless($community->roleOf($u) === 'moderator', 403);
        $community->members()->updateExistingPivot($u->id, ['role' => 'member']);
        $this->notifyRole($community->owner_id, 'c_step', $community);

        return back()->with('ok', __('Kamu tidak lagi menjadi moderator.'));
    }

    /** Notifikasi perubahan peran; tidak mengikuti pengaturan notifikasi komunitas karena penting. */
    private function notifyRole(int $to, string $type, Community $community): void
    {
        if ($to === auth()->id()) {
            return;
        }
        Activity::create([
            'user_id' => $to,
            'actor_id' => auth()->id(),
            'type' => $type,
            'community_id' => $community->id,
        ]);
    }

    public function kick(Community $community, User $user)
    {
        $me = auth()->user();
        abort_unless($community->canModerate($me), 403);
        abort_if($user->id === $community->owner_id, 403);
        $target = $community->roleOf($user);
        abort_unless($target !== null, 404);
        // Moderator hanya boleh mengeluarkan anggota biasa.
        abort_if($target === 'moderator' && !$this->isOwner($community), 403);
        $community->members()->detach($user->id);
        $community->refreshCounts();

        return back()->with('ok', __('Anggota dikeluarkan.'));
    }
}
