<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Memberi gambar sampul dan foto profil pada komunitas contoh.
 * Tidak menimpa gambar yang diunggah pemilik komunitas.
 * Aman dijalankan berulang:  php artisan db:seed --class=KomunitasMediaSeeder
 */
class KomunitasMediaSeeder extends Seeder
{
    public function run(): void
    {
        $disk = Storage::disk('public');
        $dir = database_path('seeders/demo-images/komunitas');
        $hasAvatar = Schema::hasColumn('communities', 'avatar');

        foreach (DB::table('communities')->get() as $c) {
            $slug = Str::slug($c->name);
            $cover = "$dir/cover-$slug.jpg";
            $avatar = "$dir/avatar-$slug.jpg";
            if (!is_file($cover)) {
                continue; // bukan komunitas contoh
            }
            $upd = [];
            $disk->put("komunitas/demo-cover-$slug.jpg", file_get_contents($cover));
            if (!$c->cover || str_starts_with((string)$c->cover, 'komunitas/demo-cover-')) {
                $upd['cover'] = "komunitas/demo-cover-$slug.jpg";
            }
            if ($hasAvatar && is_file($avatar)) {
                $disk->put("komunitas/demo-avatar-$slug.jpg", file_get_contents($avatar));
                if (!$c->avatar || str_starts_with((string)$c->avatar, 'komunitas/demo-avatar-')) {
                    $upd['avatar'] = "komunitas/demo-avatar-$slug.jpg";
                }
            }
            if ($upd) {
                DB::table('communities')->where('id', $c->id)->update($upd);
            }
        }
    }
}
