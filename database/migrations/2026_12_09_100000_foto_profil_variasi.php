<?php

use Database\Seeders\ProfilContohSeeder;
use Illuminate\Database\Migrations\Migration;

/** Mengganti foto profil/sampul contoh lama dengan versi yang lebih bervariasi (foto profil dan sampul berbeda, warna senada). */
return new class () extends Migration {
    public function up(): void
    {
        app(ProfilContohSeeder::class)->run();
    }

    public function down(): void
    {
    }
};
