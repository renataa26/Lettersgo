<?php

use Database\Seeders\ProfilContohSeeder;
use Illuminate\Database\Migrations\Migration;

/** Memberi foto profil dan sampul pada penulis contoh (hanya yang belum punya). */
return new class () extends Migration {
    public function up(): void
    {
        app(ProfilContohSeeder::class)->run();
    }

    public function down(): void
    {
    }
};
