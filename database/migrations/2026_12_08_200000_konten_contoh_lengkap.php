<?php

use Database\Seeders\ArticleSeeder;
use Database\Seeders\CommunitySeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Memperbarui konten contoh: 15 artikel yang lebih panjang dengan foto asli, dan beberapa komunitas contoh.
 * Aman dijalankan berulang dan hanya menyentuh artikel/komunitas milik penulis contoh
 * (nadia, rakamahendra, alya, dimas). Konten milik akunmu sendiri tidak diubah.
 */
return new class () extends Migration {
    public function up(): void
    {
        $penulis = ['nadia@lettersgo.test', 'raka.mahendra@lettersgo.test', 'alya@lettersgo.test', 'dimas@lettersgo.test'];
        if (DB::table('users')->whereIn('email', $penulis)->count() < count($penulis)) {
            return;
        }
        app(ArticleSeeder::class)->run();
        app(CommunitySeeder::class)->run();
    }

    public function down(): void
    {
    }
};
