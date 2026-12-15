<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Suka pada komentar (tombol suka di halaman komentar artikel). */
return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('comment_likes')) {
            return;
        }
        Schema::create('comment_likes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'comment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_likes');
    }
};
