<?php

namespace Database\Seeders;

use App\Models\{Community, CommunityPostComment};
use Illuminate\Database\Seeder;

/**
 * Menambahkan percakapan contoh (postingan, komentar, suka) di komunitas contoh.
 * Data ada di database/seeders/data/percakapan-komunitas.json.
 * Aman dijalankan berulang:  php artisan db:seed --class=KomunitasPercakapanSeeder
 */
class KomunitasPercakapanSeeder extends Seeder
{
    public function run(): void
    {
        $file = database_path('seeders/data/percakapan-komunitas.json');
        $data = is_file($file) ? json_decode(file_get_contents($file), true) : [];
        foreach ($data as $name => $threads) {
            $c = Community::where('name', $name)->first();
            if (!$c) {
                continue;
            }
            $members = $c->members()->get()->values();
            $n = $members->count();
            if ($n < 2) {
                continue;
            }
            foreach ($threads as $ti => [$body, $comments]) {
                if ($c->posts()->where('body', $body)->exists()) {
                    continue;
                }
                $poster = $members[$ti % $n];
                $at = now()->subHours(40 - $ti * 14 + random_int(0, 5));
                $post = $c->posts()->create(['user_id' => $poster->id, 'body' => $body]);
                $post->forceFill(['created_at' => $at, 'updated_at' => $at])->saveQuietly();
                $likers = $members->where('id', '!=', $poster->id)->take(2)->pluck('id')->all();
                $post->likers()->syncWithoutDetaching($likers);
                $post->update(['likes_count' => count($likers)]);
                foreach ($comments as $ci => $text) {
                    $author = $members->where('id', '!=', $poster->id)->values();
                    $author = $author[($ci + $ti) % max(1, $author->count())];
                    $when = (clone $at)->addMinutes(25 * ($ci + 1) + random_int(0, 10));
                    $cm = CommunityPostComment::create(['community_post_id' => $post->id, 'user_id' => $author->id, 'body' => $text]);
                    $cm->forceFill(['created_at' => $when, 'updated_at' => $when])->saveQuietly();
                }
                $post->update(['comments_count' => count($comments)]);
            }
            $c->refreshCounts();
        }
    }
}
