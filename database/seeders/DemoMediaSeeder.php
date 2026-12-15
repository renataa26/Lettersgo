<?php

namespace Database\Seeders;

use App\Models\Article;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Menambahkan foto sampul dan gambar di dalam isi artikel demo.
 * Aman dijalankan berulang:  php artisan db:seed --class=DemoMediaSeeder
 */
class DemoMediaSeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');
        // Salin gambar demo ke storage/app/public/demo bila belum ada.
        foreach (glob(database_path('seeders/demo-images/foto-*.jpg')) ?: [] as $file) {
            $to = 'demo/'.basename($file);
            if (!$disk->exists($to)) {
                $disk->put($to, file_get_contents($file));
            }
        }

        $covers = array_map(fn ($f) => 'demo/'.basename($f), glob(database_path('seeders/demo-images/foto-*.jpg')) ?: []);
        $inline = $covers;

        Article::unguarded(function () use ($covers, $inline) {
            foreach (Article::orderBy('id')->get() as $i => $a) {
                $upd = [];
                if (!$a->cover) {
                    $upd['cover'] = $covers[$i % count($covers)];
                }
                // Sebagian artikel juga memuat gambar di dalam isi (setelah paragraf pertama).
                if ($i % 2 === 0 && !str_contains((string)$a->getRawOriginal('body'), '<img')) {
                    $img = '<img src="/media/'.$inline[$i % count($inline)].'" alt="">';
                    $body = (string)$a->getRawOriginal('body');
                    $pos = strpos($body, '</p>');
                    $upd['body'] = $pos === false ? $body.$img : substr($body, 0, $pos + 4).$img.substr($body, $pos + 4);
                }
                if (!$a->tags) {
                    $upd['tags'] = array_values(array_unique([mb_strtolower((string)$a->category), 'lettersgo']));
                }
                if ($upd) {
                    $a->update($upd);
                }
            }
        });
    }
}
