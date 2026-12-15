<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Menghapus akun demo admin (admin@lettersgo.test) dari database yang sudah ada. */
return new class () extends Migration {
    public function up(): void
    {
        DB::table('users')->where('email', 'admin@lettersgo.test')->delete();
    }

    public function down(): void
    {
    }
};
