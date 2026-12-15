<?php

use Database\Seeders\ArticleSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Menghapus akun demo dari database yang sudah ada, supaya tidak ada lagi akun yang bisa dipakai masuk
 * lewat kata sandi bawaan. Artikel penulis contoh tetap ada (dan dilengkapi sampai 15 artikel).
 * - akun demo/gratis dan akun contoh lama (clara, raka, dewi) dihapus; data terkait ikut terhapus (cascade)
 * - akun penulis contoh (nadia, rakamahendra, alya, dimas) tetap ada sebagai penulis, tetapi kata sandinya
 *   diganti acak sehingga tidak bisa dipakai masuk
 */
return new class () extends Migration {
    public function up(): void
    {
        DB::table('users')->whereIn('email', [
            'demo@lettersgo.test',
            'gratis@lettersgo.test',
            'clara@lettersgo.test',
            'raka@lettersgo.test',
            'dewi@lettersgo.test',
        ])->delete();

        $penulis = ['nadia@lettersgo.test', 'raka.mahendra@lettersgo.test', 'alya@lettersgo.test', 'dimas@lettersgo.test'];
        foreach ($penulis as $email) {
            DB::table('users')->where('email', $email)->update(['password' => Hash::make(Str::random(40))]);
        }

        // Lengkapi artikel contoh (idempotent, tidak menggandakan artikel yang sudah ada).
        if (DB::table('users')->whereIn('email', $penulis)->count() === count($penulis)) {
            app(ArticleSeeder::class)->run();
        }
    }

    public function down(): void
    {
    }
};
