<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fitur Komunitas, profil minat pembaca (untuk rekomendasi), dan kolom tambahan notifikasi.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('communities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->string('name', 80);
            $t->string('slug', 100)->unique();
            $t->text('description');
            $t->string('cover')->nullable();
            $t->string('category', 40)->index();
            $t->text('rules')->nullable();
            $t->unsignedInteger('members_count')->default(0);
            $t->unsignedInteger('posts_count')->default(0);
            $t->timestamp('last_activity_at')->nullable();
            $t->timestamps();
        });

        Schema::create('community_members', function (Blueprint $t) {
            $t->foreignId('community_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 12)->default('member'); // owner | moderator | member
            $t->timestamps();
            $t->primary(['community_id', 'user_id']);
        });

        Schema::create('community_posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('community_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->unsignedBigInteger('article_id')->nullable();
            $t->unsignedInteger('likes_count')->default(0);
            $t->unsignedInteger('comments_count')->default(0);
            $t->timestamps();
            $t->index(['community_id', 'id']);
        });

        Schema::create('community_post_likes', function (Blueprint $t) {
            $t->foreignId('community_post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['community_post_id', 'user_id']);
        });

        Schema::create('community_post_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('community_post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->timestamps();
        });

        // Skor minat pembaca per topik (kategori / tag). Diperbarui setiap pembaca berinteraksi.
        Schema::create('user_interests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 10); // category | tag
            $t->string('topic', 60);
            $t->double('score')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'kind', 'topic']);
        });

        // Notifikasi komunitas: tautan ke komunitas dan postingan terkait.
        Schema::table('activities', function (Blueprint $t) {
            $t->unsignedBigInteger('community_id')->nullable();
            $t->unsignedBigInteger('ref_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $t) {
            $t->dropColumn(['community_id', 'ref_id']);
        });
        Schema::dropIfExists('user_interests');
        Schema::dropIfExists('community_post_comments');
        Schema::dropIfExists('community_post_likes');
        Schema::dropIfExists('community_posts');
        Schema::dropIfExists('community_members');
        Schema::dropIfExists('communities');
    }
};
