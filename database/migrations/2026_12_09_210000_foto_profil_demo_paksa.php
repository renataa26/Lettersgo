<?php

use Database\Seeders\ProfilContohSeeder;
use Illuminate\Database\Migrations\Migration;

/** Menjalankan ulang pemasangan foto profil/sampul user demo; kini juga menggantikan foto contoh bawaan artikel (foto-N/cover-N). */
return new class () extends Migration {
    public function up(): void
    {
        app(ProfilContohSeeder::class)->run();
    }

    public function down(): void
    {
    }
};
