<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kolom untuk moderasi otomatis, penarikan otomatis, dan catatan audit. */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $t) {
            $t->timestamp('auto_hidden_until')->nullable();   // sembunyi sementara karena laporan
            $t->string('auto_reason', 200)->nullable();       // alasan penyembunyian otomatis
            $t->unsignedSmallInteger('mod_score')->default(0); // skor risiko 0-100 hasil pemindaian
        });
        Schema::table('comments', function (Blueprint $t) {
            $t->timestamp('auto_hidden_until')->nullable();
            $t->string('auto_reason', 200)->nullable();
        });
        Schema::table('payouts', function (Blueprint $t) {
            $t->string('reference', 60)->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->string('failure_reason', 200)->nullable();
        });
        Schema::create('moderation_logs', function (Blueprint $t) {
            $t->id();
            $t->string('subject_type', 40);
            $t->unsignedBigInteger('subject_id');
            $t->string('action', 20);       // hide | flag | restore | feature
            $t->string('reason', 255)->nullable();
            $t->unsignedSmallInteger('score')->default(0);
            $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_logs');
        Schema::table('payouts', fn (Blueprint $t) => $t->dropColumn(['reference', 'processed_at', 'failure_reason']));
        Schema::table('comments', fn (Blueprint $t) => $t->dropColumn(['auto_hidden_until', 'auto_reason']));
        Schema::table('articles', fn (Blueprint $t) => $t->dropColumn(['auto_hidden_until', 'auto_reason', 'mod_score']));
    }
};
