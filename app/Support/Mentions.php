<?php

namespace App\Support;

use App\Models\{Activity,User};

/** Tag pengguna dengan @username di komentar: pemilik username menerima notifikasi. */
class Mentions
{
    public const RE = '/(?<![\w@])@([A-Za-z0-9_.\-]{3,30})/u';

    /** @param array<int,int> $except id pengguna yang sudah menerima notifikasi lain dari komentar yang sama */
    public static function notify(string $body, ?int $article = null, ?int $community = null, ?int $ref = null, array $except = []): void
    {
        try {
            if (!preg_match_all(self::RE, $body, $m)) {
                return;
            }
            $names = array_values(array_unique(array_map(fn ($n) => mb_strtolower(rtrim($n, '.-')), $m[1])));
            $names = array_slice(array_filter($names), 0, 10);
            if (!$names) {
                return;
            }
            $users = User::whereRaw('lower(username) in ('.implode(',', array_fill(0, count($names), '?')).')', $names)->get();
            foreach ($users as $u) {
                if ($u->isBlocked() || $u->deactivated_at || in_array($u->id, $except, true)) {
                    continue;
                }
                Activity::send($u->id, 'mention', $article, $community, $ref);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Teks aman dengan @username berupa tautan ke profil. */
    public static function render(string $text): string
    {
        $safe = e($text);

        return nl2br(preg_replace_callback(self::RE, function ($m) {
            $name = rtrim($m[1], '.-');
            $tail = substr($m[1], strlen($name));

            return '<a href="'.e(route('profil.show', ['user' => $name])).'">@'.e($name).'</a>'.$tail;
        }, $safe));
    }
}
