<?php

use Database\Seeders\ProfilContohSeeder;
use Illuminate\Database\Migrations\Migration;

/** Mengganti foto profil/sampul contoh versi sebelumnya dengan foto asli bebas hak cipta (CC0): foto profil dan sampul berbeda, warnanya senada. */
return new class () extends Migration {
    public function up(): void
    {
        app(ProfilContohSeeder::class)->run();
    }

    public function down(): void
    {
    }
};
