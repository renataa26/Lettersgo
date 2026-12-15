<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Mengisi konten contoh: 15 artikel dari beberapa penulis (tanpa akun demo yang bisa dipakai masuk),
 * foto sampul, dan beberapa komunitas.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ArticleSeeder::class);
        $this->call(ProfilContohSeeder::class);
        $this->call(DemoMediaSeeder::class);
        $this->call(CommunitySeeder::class);
        $this->call(KomunitasMediaSeeder::class);
        $this->call(KomunitasPercakapanSeeder::class);
    }
}
