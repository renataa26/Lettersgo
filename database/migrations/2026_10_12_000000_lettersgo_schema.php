<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username', 30)->nullable()->unique()->after('name');
            $t->string('bio', 300)->nullable();
            $t->string('avatar')->nullable();
            $t->string('cover')->nullable();
            $t->boolean('is_private')->default(false);
            $t->timestamp('blocked_at')->nullable();
        });
        Schema::create('articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title', 150);
            $t->string('subtitle', 250)->nullable();
            $t->longText('body');
            $t->string('category', 40);
            $t->json('tags')->nullable();
            $t->string('cover')->nullable();
            $t->string('access', 10)->default('public');
            $t->boolean('comments_on')->default(true);
            $t->string('status', 12)->default('draft');
            $t->timestamp('publish_at')->nullable();
            $t->unsignedSmallInteger('reading_time')->default(1);
            $t->unsignedInteger('views_count')->default(0);
            $t->boolean('pinned')->default(false);
            $t->boolean('featured')->default(false);
            $t->boolean('notified')->default(false);
            $t->timestamp('hidden_at')->nullable();
            $t->timestamps();
        });
        foreach (['likes','saves'] as $n) {
            Schema::create($n, function (Blueprint $t) {
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId('article_id')->constrained()->cascadeOnDelete();
                $t->timestamps();
                $t->primary(['user_id','article_id']);
            });
        }
        Schema::create('follows', function (Blueprint $t) {
            $t->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['follower_id','author_id']);
        });
        Schema::create('blocks', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['user_id','blocked_id']);
        });
        Schema::create('collections', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name', 60);
            $t->timestamps();
        });
        Schema::create('collection_article', function (Blueprint $t) {
            $t->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['collection_id','article_id']);
        });
        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('parent_id')->nullable()->index();
            $t->text('body');
            $t->boolean('is_feedback')->default(false);
            $t->timestamp('hidden_at')->nullable();
            $t->timestamps();
        });
        Schema::create('reads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('article_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('progress')->default(0);
            $t->timestamps();
            $t->unique(['user_id','article_id']);
        });
        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 20);
            $t->foreignId('article_id')->nullable()->constrained()->cascadeOnDelete();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('plan', 10)->default('plus');
            $t->unsignedInteger('price');
            $t->timestamp('started_at')->useCurrent();
            $t->timestamp('ends_at')->useCurrent();
            $t->string('status', 10)->default('active');
            $t->timestamps();
        });
        Schema::create('payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $t->unsignedBigInteger('amount');
            $t->string('bank_account', 80);
            $t->string('status', 10)->default('pending');
            $t->timestamps();
        });
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reporter_id')->constrained('users')->cascadeOnDelete();
            $t->morphs('reportable');
            $t->string('reason', 500);
            $t->string('status', 10)->default('open');
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['reports','payouts','subscriptions','activities','reads','comments','collection_article','collections','blocks','follows','saves','likes','articles'] as $x) {
            Schema::dropIfExists($x);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['username','bio','avatar','cover','is_private','blocked_at']);
        });
    }
};
