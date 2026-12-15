<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Satu baris per AU milik satu akun; seluruh isi AU disimpan sebagai JSON di kolom "data".
    public function up(): void
    {
        Schema::create('aus', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id');
            $table->string('id', 64);
            $table->string('title', 255);
            $table->longText('data');
            $table->unsignedBigInteger('updated_at');
            $table->primary(['user_id', 'id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aus');
    }
};
