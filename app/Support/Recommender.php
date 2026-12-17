<?php

namespace App\Support;

use App\Models\Article;
use App\Models\Community;
use App\Models\Read;
use App\Models\User;
use App\Models\UserInterest;
use Illuminate\Support\Collection;

/**
 * Mesin rekomendasi berbasis minat pembaca (content-based, online learning).
 *
 * Cara kerja:
 * 1. Setiap interaksi pembaca (buka, baca 50%/90%, suka, simpan, komentar, gabung komunitas)
 *    menaikkan atau menurunkan skor minat pada KATEGORI dan TAG artikel tersebut.
 *    Bobot tiap sinyal berbeda: suka > simpan > komentar > baca tuntas > buka.
 * 2. Skor meluruh seiring waktu (waktu paruh 14 hari), sehingga minat lama perlahan memudar
 *    dan minat yang baru cepat terdeteksi.
 * 3. Skor dinormalisasi menjadi profil minat (distribusi peluang). Setiap artikel kandidat dinilai
 *    dari kemiripan dengan profil (kategori 70% + tag 30%), ditambah penulis yang diikuti,
 *    popularitas, dan kebaruan.
 * 4. Hasil diurutkan ulang dengan penalti keragaman (MMR sederhana) dan satu slot eksplorasi
 *    agar pembaca tetap menemukan topik baru. Seluruh proses deterministik, jadi paginasi stabil.
 */
class Recommender
{
    public const HALF_LIFE_DAYS = 14;
    public const MAX_SCORE = 60.0;

    /** Bobot tiap jenis sinyal. Nilai negatif = pembatalan (unlike / unsave). */
    private const WEIGHTS = [
        'open' => 1.0,
        'like' => 3.0, 'unlike' => -3.0, 'save' => 2.5, 'unsave' => -2.5,
        'comment' => 2.0, 'join' => 2.0, 'interest' => 4.0,
    ];

    /** Tambah/kurangi skor satu topik dengan peluruhan waktu. */
    public static function bump(int $uid, string $kind, string $topic, float $delta): void
    {
        $topic = mb_substr(trim($topic), 0, 60);
        if ($topic === '') {
            return;
        }
        $now = now();
        $row = UserInterest::where(['user_id' => $uid, 'kind' => $kind, 'topic' => $topic])->first();
        if ($row) {
            $days = max(0, ($now->timestamp - $row->updated_at->timestamp) / 86400);
            $decayed = $row->score * pow(0.5, $days / self::HALF_LIFE_DAYS);
            $row->forceFill(['score' => min(self::MAX_SCORE, max(0, $decayed + $delta)), 'updated_at' => $now])->save();

            return;
        }
        if ($delta > 0) {
            UserInterest::create(['user_id' => $uid, 'kind' => $kind, 'topic' => $topic, 'score' => min(self::MAX_SCORE, $delta)]);
        }
    }

    /** Terapkan satu artikel ke profil minat (kategori penuh, tag setengah bobot). */
    private static function applyArticle(int $uid, Article $a, float $w): void
    {
        self::bump($uid, 'category', (string)$a->category, $w);
        foreach (array_slice((array)$a->tags, 0, 6) as $tag) {
            self::bump($uid, 'tag', mb_strtolower((string)$tag), $w * 0.5);
        }
    }

    /** Catat satu interaksi pembaca. Tidak pernah melempar error agar fitur utama tetap jalan. */
    public static function track(?User $u, string $event, Article $a, float $x = 1.0): void
    {
        if (!$u) {
            return;
        }
        try {
            $w = self::WEIGHTS[$event] ?? 0;
            if ($w == 0) {
                return;
            }
            self::bootstrap($u);
            self::applyArticle($u->id, $a, $w * $x);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Catat minat eksplisit (kategori favorit di Pengaturan > Kelola Minat). */
    public static function trackCategory(?User $u, string $event, string $category): void
    {
        if (!$u) {
            return;
        }
        try {
            self::bootstrap($u);
            self::bump($u->id, 'category', $category, self::WEIGHTS[$event] ?? 0);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Catat minat bebas sebagai tag agar cocok dengan tag artikel. */
    public static function trackTag(?User $u, string $event, string $tag): void
    {
        if (!$u) {
            return;
        }
        try {
            self::bootstrap($u);
            self::bump($u->id, 'tag', mb_strtolower(trim($tag)), self::WEIGHTS[$event] ?? 0);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Cold start: bangun profil awal dari minat pilihan dan riwayat yang sudah ada. */
    private static function bootstrap(User $u): void
    {
        if (UserInterest::where('user_id', $u->id)->exists()) {
            return;
        }
        foreach ((array)$u->setting('minat.interests', []) as $topic) {
            $isCategory = in_array($topic, config('lettersgo.categories'), true);
            self::bump($u->id, $isCategory ? 'category' : 'tag', $isCategory ? (string)$topic : mb_strtolower((string)$topic), self::WEIGHTS['interest']);
        }
        foreach (Read::where('user_id', $u->id)->with('article')->get() as $r) {
            if ($r->article) {
                self::applyArticle($u->id, $r->article, 1.5);
            }
        }
        foreach ($u->likes()->get() as $a) {
            self::applyArticle($u->id, $a, self::WEIGHTS['like']);
        }
        foreach ($u->saves()->get() as $a) {
            self::applyArticle($u->id, $a, self::WEIGHTS['save']);
        }
    }

    /** @return array{category: array<string,float>, tag: array<string,float>} peluang minat (jumlah = 1) */
    public static function profile(User $u): array
    {
        self::bootstrap($u);
        $now = time();
        $cat = [];
        $tag = [];
        foreach (UserInterest::where('user_id', $u->id)->get() as $r) {
            $s = $r->score * pow(0.5, max(0, ($now - $r->updated_at->timestamp) / 86400) / self::HALF_LIFE_DAYS);
            if ($s < 0.05) {
                continue;
            }
            if ($r->kind === 'category') {
                $cat[$r->topic] = $s;
            } else {
                $tag[$r->topic] = $s;
            }
        }
        // Minat pilihan selalu dipertahankan; kategori sistem dipetakan ke kategori,
        // sedangkan topik buatan pengguna dicocokkan dengan tag artikel.
        foreach ((array)$u->setting('minat.interests', []) as $topic) {
            if (in_array($topic, config('lettersgo.categories'), true)) {
                $cat[$topic] = max($cat[$topic] ?? 0, 2.0);
            } else {
                $key = mb_strtolower((string)$topic);
                $tag[$key] = max($tag[$key] ?? 0, 2.0);
            }
        }

        return ['category' => self::normalize($cat), 'tag' => self::normalize($tag)];
    }

    private static function normalize(array $scores): array
    {
        $sum = array_sum($scores);
        if ($sum <= 0) {
            return [];
        }
        foreach ($scores as $k => $v) {
            $scores[$k] = $v / $sum;
        }
        arsort($scores);

        return $scores;
    }

    /** Label tingkat minat dari peluang relatif terhadap topik teratas. */
    public static function level(float $relative): string
    {
        if ($relative >= 0.66) {
            return __('Sangat tertarik');
        }
        if ($relative >= 0.33) {
            return __('Tertarik');
        }

        return __('Mulai tertarik');
    }

    /**
     * Urutan artikel untuk "Untuk kamu". Setiap item membawa rec_score, rec_why
     * (follow | interest | popular | explore | new) dan rec_match (persen kecocokan).
     */
    public static function rank(?User $u, int $limit = 150): Collection
    {
        $pool = Article::visibleTo($u)->where('articles.mod_score', '<', 50)->with('user')->latest('articles.id')->take(300)->get();
        if ($pool->isEmpty()) {
            return $pool;
        }
        $maxViews = max(1, (int)$pool->max('views_count'));
        $prof = $u ? self::profile($u) : ['category' => [], 'tag' => []];
        $cat = $prof['category'];
        $tag = $prof['tag'];
        $maxC = $cat ? max($cat) : 1;
        $maxT = $tag ? max($tag) : 1;
        $fol = $u ? $u->following()->pluck('users.id')->all() : [];
        $reads = $u ? Read::where('user_id', $u->id)->pluck('article_id')->flip()->all() : [];
        $now = time();

        $scored = [];
        foreach ($pool as $a) {
            $c = ($cat[$a->category] ?? 0) / $maxC;
            $tags = array_map(fn ($t) => mb_strtolower((string)$t), array_slice((array)$a->tags, 0, 6));
            $tg = 0;
            foreach ($tags as $t) {
                $tg += ($tag[$t] ?? 0) / $maxT;
            }
            $tg = $tags ? min(1, $tg / min(3, count($tags))) : 0;
            $content = 0.7 * $c + 0.3 * $tg;
            $pop = log(1 + $a->views_count) / log(1 + $maxViews);
            $fresh = exp(-max(0, ($now - $a->created_at->timestamp) / 86400) / 30);
            $follow = in_array($a->user_id, $fol) ? 1 : 0;

            $score = $u ? (0.50 * $content + 0.18 * $follow + 0.14 * $pop + 0.18 * $fresh) : (0.55 * $pop + 0.45 * $fresh);
            if (isset($reads[$a->id])) {
                $score *= 0.4; // sudah dibaca: turunkan
            }
            if ($u && $a->user_id === $u->id) {
                $score *= 0.2;
            }
            if ($a->featured) {
                $score += 0.03;
            }
            $why = $follow ? 'follow' : ($content >= 0.35 ? 'interest' : ($pop >= 0.6 ? 'popular' : 'new'));
            $a->rec_score = $score;
            $a->rec_why = $why;
            $a->rec_match = (int)round(100 * $content);
            $scored[] = $a;
        }
        usort($scored, fn ($x, $y) => $y->rec_score <=> $x->rec_score);

        // Penalti keragaman: jangan menumpuk kategori/penulis yang sama berurutan.
        $out = [];
        $seenCat = [];
        $seenAuthor = [];
        $rest = $scored;
        while ($rest && count($out) < $limit) {
            $bestK = null;
            $bestV = -INF;
            foreach (array_slice($rest, 0, 25, true) as $k => $a) {
                $v = $a->rec_score - 0.08 * ($seenCat[$a->category] ?? 0) - 0.05 * ($seenAuthor[$a->user_id] ?? 0);
                if ($v > $bestV) {
                    $bestV = $v;
                    $bestK = $k;
                }
            }
            $pick = $rest[$bestK];
            unset($rest[$bestK]);
            $out[] = $pick;
            $seenCat[$pick->category] = ($seenCat[$pick->category] ?? 0) + 1;
            $seenAuthor[$pick->user_id] = ($seenAuthor[$pick->user_id] ?? 0) + 1;
        }

        // Slot eksplorasi (posisi ke-4): artikel terbaik dari kategori di luar minat teratas.
        if ($u && count($out) > 5 && $cat) {
            $top = array_slice(array_keys($cat), 0, 3);
            foreach ($out as $i => $a) {
                if ($i > 3 && !in_array($a->category, $top, true) && !isset($reads[$a->id])) {
                    $a->rec_why = 'explore';
                    array_splice($out, $i, 1);
                    array_splice($out, 3, 0, [$a]);
                    break;
                }
            }
        }

        return collect($out)->values();
    }

    /** Rekomendasi komunitas: kecocokan kategori dengan minat + popularitas + aktivitas terbaru. */
    public static function communities(?User $u, int $n = 6): Collection
    {
        $joined = $u ? $u->communities()->pluck('communities.id')->all() : [];
        $all = Community::whereNotIn('id', $joined)->with('owner')->get();
        if ($all->isEmpty()) {
            return $all;
        }
        $cat = $u ? self::profile($u)['category'] : [];
        $maxC = $cat ? max($cat) : 1;
        $maxM = max(1, (int)$all->max('members_count'));
        $now = time();
        foreach ($all as $c) {
            $match = ($cat[$c->category] ?? 0) / $maxC;
            $pop = log(1 + $c->members_count) / log(1 + $maxM);
            $last = ($c->last_activity_at ?? $c->created_at)->timestamp;
            $fresh = exp(-max(0, ($now - $last) / 86400) / 14);
            $c->rec_score = 0.6 * $match + 0.25 * $pop + 0.15 * $fresh;
            $c->rec_match = (int)round(100 * $match);
        }

        return $all->sortByDesc('rec_score')->take($n)->values();
    }
}
