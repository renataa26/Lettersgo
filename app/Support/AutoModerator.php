<?php

namespace App\Support;

use App\Models\{Activity,Article,Comment,ModerationLog,Payment,Read,Report,User};
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Moderasi sepenuhnya oleh sistem, dengan pengaman supaya kesalahan tidak berakibat fatal.
 *
 * PRINSIP PENGAMAN
 *  1. Semua tindakan dapat dibalik. Sistem hanya menyembunyikan konten, tidak pernah menghapusnya
 *     dan tidak pernah memblokir akun.
 *  2. Konten diblokir hanya bila bukti kuat: kata/pola berisiko DITAMBAH sinyal ajakan
 *     (tautan, kontak, kalimat promosi), atau pola berbahaya yang tegas (ancaman langsung,
 *     hasutan pembunuhan massal terhadap kelompok, eksploitasi anak). Membahas topik sensitif
 *     dalam esai (mis. bahaya judi online) tidak cukup untuk diblokir.
 *  3. Skor menengah (50-89) hanya "ditandai": konten tetap tampil, tetapi tidak direkomendasikan
 *     dan tidak bisa menjadi artikel pilihan.
 *  4. Penulis tepercaya (akun lama dengan artikel baik) tidak disembunyikan karena kasus spam
 *     yang masih ambigu; hanya pola berbahaya yang tegas yang tetap berlaku.
 *  5. Pelaporan: butuh minimal 3 pelapor berbeda yang akunnya sudah berumur, hanya menyembunyikan
 *     SEMENTARA (72 jam), lalu konten dipindai ulang dan dipulihkan otomatis bila bersih.
 *     Setelah 2 kali disembunyikan karena laporan dalam 30 hari, laporan baru tidak lagi
 *     menyembunyikan (mencegah serangan laporan massal).
 *  6. Penulis diberi tahu alasannya dan konten dipulihkan otomatis setelah diedit sehingga bersih.
 *  7. Semua keputusan dicatat di tabel moderation_logs.
 */
class AutoModerator
{
    public const BLOCK_ARTICLE = 90;
    public const BLOCK_COMMENT = 80;
    public const FLAG = 50;
    public const HIDE_HOURS = 72;
    public const REPORTS_NEEDED = 3;

    /** Keep failures in best-effort maintenance from escaping into a web response. */
    private static function reportSafely(\Throwable $e): void
    {
        try {
            report($e);
        } catch (\Throwable) {
            // Logging can fail too (for example when the disk is full).
        }
    }

    private static function hasRoomForSweep(): bool
    {
        $free = @disk_free_space(base_path());

        return $free === false || $free >= 64 * 1024 * 1024;
    }

    /** Istilah topik berisiko (spam judi/pinjol/porno/dll). Satu istilah saja tidak cukup untuk memblokir. */
    private const TOPIC = ['judi online','slot gacor','situs slot','agen slot','bandar togel','togel online','link alternatif','maxwin','pinjol',
        'pinjaman online cepat','jual followers','beli followers','jasa backlink','obat kuat','bokep','situs porno','nonton bokep','open bo','cewek panggilan',
        'jasa pijat plus','casino online','taruhan bola','sbobet','mix parlay','deposit pulsa','bonus new member','situs judi'];
    private const PROMO = ['daftar sekarang','klik link','klik tautan','link di bio','dapatkan bonus','deposit minimal','hubungi kami','chat wa','wa.me','t.me/','whatsapp','telegram'];
    private const PHISH = ['verifikasi akun','kode otp','kirim otp','anda memenangkan','selamat anda menang','hadiah anda','konfirmasi password','login di sini untuk'];

    private const GROUPS = 'cina|tionghoa|kristen|katolik|muslim|islam|yahudi|hindu|buddha|budha|papua|jawa|batak|madura|arab|syiah|ahmadiyah|gay|lgbt|atheis|ateis|kafir|india';

    /** @return array{score:int,severe:bool,reasons:array<int,string>} */
    public static function scan(string $html, string $ctx = 'article'): array
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string)preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $text);
        $low = mb_strtolower($text);
        $leet = strtr($low, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '@' => 'a', '$' => 's']);
        $reasons = [];
        $score = 0;
        $severe = false;

        // ---- Pola berbahaya yang tegas (bukan sekadar membahas topik) ----
        $hard = [
            ['/\b(bunuh|habisi|musnahkan|basmi|bantai|bakar)\s+semua\s+(orang\s+)?('.self::GROUPS.')\b/u', 100, __('hasutan kekerasan massal terhadap kelompok')],
            ['/\b(kill|exterminate|eradicate)\s+all\s+(jews|muslims|christians|blacks|gays|arabs|chinese)\b/u', 100, __('hasutan kekerasan massal terhadap kelompok')],
            ['/\b(bokep|porno|video\s+(sex|seks|mesum))\s+(anak|bocil|sd|smp|di\s+bawah\s+umur)\b/u', 100, __('konten seksual yang melibatkan anak')],
            ['/\b(child|kid)s?\s+(porn|sex)\b/u', 100, __('konten seksual yang melibatkan anak')],
            ['/\bcp\s+(link|grup|group)\b/u', 100, __('konten seksual yang melibatkan anak')],
        ];
        foreach ($hard as [$re, $pts, $why]) {
            if (preg_match($re, $low) || preg_match($re, $leet)) {
                $score = max($score, $pts);
                $severe = true;
                $reasons[] = $why;
            }
        }

        // Ancaman langsung terhadap seseorang. Di komentar/pesan: blokir. Di artikel (bisa fiksi): hanya tandai.
        $threat = '/\b(kubunuh|ku\s+bunuh|gue\s+bunuh|gua\s+bunuh|aku\s+bunuh\s+(kamu|lu|lo)|akan\s+kubunuh|kubakar\s+rumahmu|kuhabisi\s+kamu|gue\s+habisi\s+lo|i\s+will\s+kill\s+you|kill\s+yourself|bunuh\s+diri\s+saja|mati\s+saja\s+(kamu|lu|lo))\b/u';
        if (preg_match($threat, $low)) {
            $score = max($score, $ctx === 'article' ? 60 : 100);
            $severe = $severe || $ctx !== 'article';
            $reasons[] = __('ancaman langsung terhadap seseorang');
        }
        if (preg_match('/\bcara\s+(bunuh\s+diri|mengakhiri\s+hidup)\b/u', $low)) {
            $score = max($score, 60);
            $reasons[] = __('konten terkait melukai diri sendiri (ditandai, tidak disembunyikan)');
        }

        // ---- Spam: butuh topik berisiko DAN sinyal ajakan ----
        $topic = 0;
        foreach (self::TOPIC as $w) {
            if (str_contains($low, $w)) {
                $topic += 30;
            }
        }
        $topic = min(60, $topic);
        $urls = preg_match_all('/(?:https?:\/\/|www\.)\S+|\b[a-z0-9\-]+\.(?:com|net|org|xyz|top|site|online|club|info|bet|vip|cc)\b/i', $text)
            + preg_match_all('/href\s*=\s*["\']https?:/i', $html);
        $phones = preg_match_all('/(?:\+62|\b62|\b0)8\d{8,11}\b/', preg_replace('/[\s\-]/', '', $text));
        $solic = 0;
        if ($urls >= 1) {
            $solic += $urls >= 6 ? 40 : ($urls >= 3 ? 35 : 30);
        }
        if ($phones >= 1) {
            $solic += 30;
        }
        $promo = 0;
        foreach (self::PROMO as $w) {
            if (str_contains($low, $w)) {
                $promo += 20;
            }
        }
        $solic += min(40, $promo);
        $phish = 0;
        foreach (self::PHISH as $w) {
            if (str_contains($low, $w)) {
                $phish += 35;
            }
        }

        $spam = 0;
        if ($topic > 0 && $solic > 0) {
            $spam = min(100, $topic + $solic);
            $reasons[] = __('promosi/spam (topik berisiko disertai tautan atau ajakan)');
        }
        if ($phish > 0 && ($urls > 0 || $phones > 0)) {
            $spam = max($spam, min(100, 50 + $phish));
            $reasons[] = __('indikasi penipuan/phishing');
        }
        // Struktur seperti spam
        $struct = 0;
        $tokens = preg_split('/[^\p{L}\p{N}]+/u', $low, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($tokens) >= 20) {
            $freq = array_count_values(array_filter($tokens, fn ($t) => mb_strlen($t) >= 3));
            if ($freq && max($freq) / count($tokens) > 0.4) {
                $struct += 40;
                $reasons[] = __('kata diulang berlebihan');
            }
        }
        $letters = preg_match_all('/\p{L}/u', $text);
        if ($letters >= 60 && preg_match_all('/\p{Lu}/u', $text) / $letters > 0.8) {
            $struct += 20;
            $reasons[] = __('huruf kapital berlebihan');
        }
        if ($urls >= 10) {
            $struct += 50;
            $reasons[] = __('terlalu banyak tautan');
        }
        $spam = min(100, $spam + $struct);
        $score = max($score, $spam);

        // Data pribadi (potensi doxxing)
        if (preg_match('/\b\d{16}\b/', $text) || $phones >= 3) {
            $score = max($score, 60);
            $reasons[] = __('memuat data pribadi (nomor identitas/telepon)');
        }

        return ['score' => min(100, $score), 'severe' => $severe, 'reasons' => array_values(array_unique($reasons))];
    }

    /** Penulis tepercaya: akun >= 30 hari dengan >= 3 artikel terbit. */
    public static function trusted(?User $u): bool
    {
        return $u && $u->created_at->lte(now()->subDays(30)) && Article::where('user_id', $u->id)->published()->count() >= 3;
    }

    /** 'block' | 'flag' | 'clear' setelah memperhitungkan konteks dan kepercayaan penulis. */
    public static function tier(?User $author, array $scan, string $ctx): string
    {
        $block = $ctx === 'article' ? self::BLOCK_ARTICLE : self::BLOCK_COMMENT;
        if ($scan['score'] >= $block) {
            return (!$scan['severe'] && self::trusted($author)) ? 'flag' : 'block';
        }

        return $scan['score'] >= self::FLAG ? 'flag' : 'clear';
    }

    /** Untuk teks pendek (komunitas): pemindaian + tingkat. */
    public static function check(string $text, ?User $u): array
    {
        $scan = self::scan($text, 'comment');
        $scan['tier'] = self::tier($u, $scan, 'comment');

        return $scan;
    }

    private static function tell(int $uid, string $msg, ?int $articleId = null): void
    {
        Activity::create(['user_id' => $uid, 'type' => 'moderation', 'message' => $msg, 'article_id' => $articleId]);
    }

    private static function why(array $reasons): string
    {
        return $reasons ? implode('; ', $reasons) : __('pola berisiko');
    }

    // ------------------------------------------------------------------ artikel

    /** Dipanggil setiap artikel disimpan. @return string|null pesan bila artikel disembunyikan */
    public static function reviewArticle(Article $a): ?string
    {
        try {
            $scan = self::scan($a->title.' '.$a->subtitle.' '.$a->body, 'article');
            $tier = self::tier($a->user, $scan, 'article');
            $scanHidden = $a->hidden_at && $a->auto_reason && str_starts_with($a->auto_reason, 'scan:');

            if ($tier === 'block' && $a->status !== 'draft') {
                $reason = 'scan: '.self::why($scan['reasons']);
                $a->update(['hidden_at' => $a->hidden_at ?? now(), 'auto_hidden_until' => null, 'auto_reason' => mb_substr($reason, 0, 200), 'mod_score' => $scan['score']]);
                ModerationLog::record('article', $a->id, 'hide', $reason, $scan['score']);
                $msg = __('Artikel “:t” disembunyikan otomatis: :r. Ubah isinya lalu simpan; sistem akan memeriksa ulang dan memulihkannya jika sudah aman.', ['t' => $a->title, 'r' => self::why($scan['reasons'])]);
                self::tell($a->user_id, $msg, $a->id);

                return $msg;
            }
            $upd = ['mod_score' => $scan['score']];
            if ($scanHidden && $tier !== 'block') {
                $upd += ['hidden_at' => null, 'auto_hidden_until' => null, 'auto_reason' => null];
                ModerationLog::record('article', $a->id, 'restore', 'lolos pemindaian ulang setelah diedit', $scan['score']);
                self::tell($a->user_id, __('Artikel “:t” lolos pemeriksaan ulang dan tampil kembali.', ['t' => $a->title]), $a->id);
            } elseif ($tier === 'flag') {
                ModerationLog::record('article', $a->id, 'flag', self::why($scan['reasons']), $scan['score']);
            }
            $a->update($upd);
        } catch (\Throwable $e) {
            self::reportSafely($e);
        }

        return null;
    }

    // ----------------------------------------------------------------- komentar

    /** Dipanggil setelah komentar dibuat. @return string|null pesan bila komentar disembunyikan */
    public static function reviewComment(Comment $c): ?string
    {
        try {
            $scan = self::scan($c->body, 'comment');
            // Pesan yang sama dikirim berulang kali oleh satu akun = spam.
            $dup = Comment::where('user_id', $c->user_id)->where('body', $c->body)->where('created_at', '>=', now()->subDay())->count();
            if ($dup >= 3) {
                $scan['score'] = min(100, $scan['score'] + 60);
                $scan['reasons'][] = __('pesan yang sama dikirim berulang');
            }
            $tier = self::tier($c->user, $scan, 'comment');
            if ($tier === 'block') {
                $reason = 'scan: '.self::why($scan['reasons']);
                $c->update(['hidden_at' => now(), 'auto_hidden_until' => null, 'auto_reason' => mb_substr($reason, 0, 200)]);
                ModerationLog::record('comment', $c->id, 'hide', $reason, $scan['score']);
                $msg = __('Komentarmu disembunyikan otomatis: :r.', ['r' => self::why($scan['reasons'])]);
                self::tell($c->user_id, $msg, $c->article_id);

                return $msg;
            }
            if ($tier === 'flag') {
                ModerationLog::record('comment', $c->id, 'flag', self::why($scan['reasons']), $scan['score']);
            }
        } catch (\Throwable $e) {
            self::reportSafely($e);
        }

        return null;
    }

    // ------------------------------------------------------------------ laporan

    public static function onReport($subject): void
    {
        try {
            if (!($subject instanceof Article || $subject instanceof Comment) || $subject->hidden_at) {
                return;
            }
            $type = $subject instanceof Article ? 'article' : 'comment';
            $recent = ModerationLog::where('subject_type', $type)->where('subject_id', $subject->id)->where('action', 'hide')
                ->where('created_at', '>=', now()->subDays(30))->count();
            if ($recent >= 2) {
                return; // batas anti laporan massal
            }
            $valid = Report::where('reportable_type', get_class($subject))->where('reportable_id', $subject->id)->where('status', 'open')
                ->with('reporter')->get()
                ->filter(fn ($r) => $r->reporter && $r->reporter_id !== $subject->user_id && !$r->reporter->isBlocked() && $r->reporter->created_at->lte(now()->subDays(2)))
                ->unique('reporter_id');
            $text = $subject instanceof Article ? $subject->title.' '.$subject->body : $subject->body;
            $clean = self::scan($text, $subject instanceof Article ? 'article' : 'comment')['score'] < 20;
            $need = ($clean && self::trusted($subject->user)) ? self::REPORTS_NEEDED * 2 : self::REPORTS_NEEDED;
            if ($valid->count() < $need) {
                return;
            }
            $reason = 'laporan: '.$valid->count().' pelapor berbeda';
            $subject->update(['hidden_at' => now(), 'auto_hidden_until' => now()->addHours(self::HIDE_HOURS), 'auto_reason' => $reason]);
            ModerationLog::record($type, $subject->id, 'hide', $reason);
            $msg = $subject instanceof Article
                ? __('Artikel “:t” disembunyikan sementara selama :h jam karena banyak laporan. Sistem akan memeriksanya ulang dan memulihkannya jika tidak ada pelanggaran.', ['t' => $subject->title, 'h' => self::HIDE_HOURS])
                : __('Komentarmu disembunyikan sementara selama :h jam karena banyak laporan. Sistem akan memeriksanya ulang dan memulihkannya jika tidak ada pelanggaran.', ['h' => self::HIDE_HOURS]);
            self::tell($subject->user_id, $msg, $subject instanceof Article ? $subject->id : $subject->article_id);
        } catch (\Throwable $e) {
            self::reportSafely($e);
        }
    }

    // -------------------------------------------------------------- penyapu rutin

    /** Dijalankan tiap ±5 menit (scheduler) atau secara malas setelah respons beranda dikirim. */
    public static function sweep(): void
    {
        if (!self::hasRoomForSweep()) {
            return;
        }

        foreach (['restoreExpired', 'syncPayments', 'autoFeature'] as $job) {
            try {
                self::$job();
            } catch (\Throwable $e) {
                self::reportSafely($e);
            }
        }
    }

    public static function sweepLater(): void
    {
        app()->terminating(function () {
            if (!self::hasRoomForSweep()) {
                return;
            }

            try {
                if (Cache::add('lg:sweep', 1, 300)) {
                    self::sweep();
                }
            } catch (\Throwable $e) {
                self::reportSafely($e);
            }
        });
    }

    /** Pindai ulang konten yang masa sembunyi sementaranya habis; pulihkan bila bersih. */
    private static function restoreExpired(): void
    {
        foreach ([Article::class => 'article', Comment::class => 'comment'] as $cls => $type) {
            $cls::whereNotNull('hidden_at')->whereNotNull('auto_hidden_until')->where('auto_hidden_until', '<=', now())->limit(50)->get()->each(function ($s) use ($type) {
                $text = $type === 'article' ? $s->title.' '.$s->body : $s->body;
                $scan = self::scan($text, $type === 'article' ? 'article' : 'comment');
                if (self::tier($s->user, $scan, $type === 'article' ? 'article' : 'comment') === 'block') {
                    $s->update(['auto_hidden_until' => null, 'auto_reason' => mb_substr('scan: '.self::why($scan['reasons']), 0, 200)]);
                    ModerationLog::record($type, $s->id, 'hide', 'pemindaian ulang: tetap berisiko', $scan['score']);

                    return;
                }
                $s->update(['hidden_at' => null, 'auto_hidden_until' => null, 'auto_reason' => null]);
                Report::where('reportable_type', get_class($s))->where('reportable_id', $s->id)->where('status', 'open')->update(['status' => 'resolved']);
                ModerationLog::record($type, $s->id, 'restore', 'masa sembunyi sementara berakhir, konten bersih', $scan['score']);
                self::tell($s->user_id, $type === 'article'
                    ? __('Artikel “:t” dipulihkan: hasil pemeriksaan ulang tidak menemukan pelanggaran.', ['t' => $s->title])
                    : __('Komentarmu dipulihkan: hasil pemeriksaan ulang tidak menemukan pelanggaran.'), $type === 'article' ? $s->id : $s->article_id);
            });
        }
    }

    /** Sinkronkan pembayaran Midtrans yang masih menunggu, tanpa bergantung pada browser atau webhook. */
    private static function syncPayments(): void
    {
        if (!Midtrans::configured()) {
            return;
        }
        Payment::where('status', 'pending')->whereNotNull('order_id')->where('created_at', '<=', now()->subSeconds(20))->limit(20)->get()
            ->each(function ($p) {
                try {
                    $p->syncGateway();
                } catch (ConnectionException $e) {
                    // Gangguan DNS/jaringan Midtrans bersifat sementara. Pertahankan status
                    // pembayaran dan hentikan batch agar setiap pembayaran tidak timeout.
                    Log::warning('Sinkronisasi pembayaran Midtrans ditunda karena koneksi gagal.', [
                        'payment_id' => $p->id,
                        'message' => $e->getMessage(),
                    ]);

                    return false;
                } catch (\Throwable $e) {
                    self::reportSafely($e);
                }
            });
    }

    /**
     * Artikel pilihan otomatis. Skor = (baca + 3 suka + 2 komentar + 2,5 simpan) x kualitas x peluruhan umur,
     * dengan syarat: minimal pembaca unik, bukan artikel bertanda/tersembunyi, umur minimal 6 jam,
     * penulis tidak diblokir, dan maksimal 2 artikel per penulis.
     */
    private static function autoFeature(): void
    {
        Article::where('featured', true)->where(fn ($q) => $q->whereNotNull('hidden_at')->orWhere('mod_score', '>=', self::FLAG))->update(['featured' => false]);

        $arts = Article::visibleTo(null)->where('articles.mod_score', '<', self::FLAG)
            ->where('articles.created_at', '>=', now()->subDays((int)config('lettersgo.featured_window_days', 21)))
            ->where('articles.created_at', '<=', now()->subHours(6))
            ->withCount(['likers', 'savers', 'comments' => fn ($q) => $q->whereNull('hidden_at')->where('is_feedback', false)])->get();
        if ($arts->isEmpty()) {
            return;
        }
        $readers = Read::whereIn('article_id', $arts->pluck('id'))->selectRaw('article_id, count(*) as c')->groupBy('article_id')->pluck('c', 'article_id');
        $min = (int)config('lettersgo.featured_min_readers', 2);
        $ranked = $arts->map(function ($a) use ($readers) {
            $r = (int)($readers[$a->id] ?? 0);
            $eng = $r + 3 * $a->likers_count + 2 * $a->comments_count + 2.5 * $a->savers_count;
            $quality = 0.6 + 0.4 * min(1, ($a->likers_count + $a->savers_count) / max(1, $r));
            $age = max(0, now()->diffInHours($a->created_at, true)) / 24;
            $a->feat_score = $eng * $quality * exp(-$age / 10);
            $a->feat_readers = $r;

            return $a;
        })->filter(fn ($a) => $a->feat_readers >= $min)->sortByDesc('feat_score');

        $ids = [];
        $perAuthor = [];
        foreach ($ranked as $a) {
            if (($perAuthor[$a->user_id] ?? 0) >= 2) {
                continue;
            }
            $ids[] = $a->id;
            $perAuthor[$a->user_id] = ($perAuthor[$a->user_id] ?? 0) + 1;
            if (count($ids) >= (int)config('lettersgo.featured_slots', 5)) {
                break;
            }
        }
        if (!$ids) {
            return; // tidak ada kandidat layak: jangan kosongkan daftar yang sudah ada dan masih aman
        }
        $new = Article::whereIn('id', $ids)->where('featured', false)->pluck('id');
        Article::where('featured', true)->whereNotIn('id', $ids)->update(['featured' => false]);
        Article::whereIn('id', $ids)->update(['featured' => true]);
        foreach ($new as $id) {
            ModerationLog::record('article', (int)$id, 'feature', 'dipilih algoritma dari bacaan, suka, komentar, simpan');
        }
    }
}
