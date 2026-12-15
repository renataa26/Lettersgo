<?php

use Database\Seeders\KomunitasMediaSeeder;
use Database\Seeders\KomunitasPercakapanSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom foto profil komunitas, lalu mengisi sampul, foto profil, dan percakapan
 * contoh untuk komunitas bawaan. Komunitas buatanmu sendiri tidak diubah.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('communities', 'avatar')) {
            Schema::table('communities', function (Blueprint $t) {
                $t->string('avatar')->nullable()->after('cover');
            });
        }
        app(KomunitasMediaSeeder::class)->run();
        app(KomunitasPercakapanSeeder::class)->run();
    }

    public function down(): void
    {
    }
};
