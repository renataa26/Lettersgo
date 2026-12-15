<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Fitur progres bacaan sudah dihapus: buang kolomnya dari tabel reads. */
    public function up(): void
    {
        if (Schema::hasColumn('reads', 'progress')) {
            Schema::table('reads', function (Blueprint $t) {
                $t->dropColumn('progress');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('reads', 'progress')) {
            Schema::table('reads', function (Blueprint $t) {
                $t->unsignedTinyInteger('progress')->default(0);
            });
        }
    }
};
