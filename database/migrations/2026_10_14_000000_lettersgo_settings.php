<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->json('settings')->nullable();
            $t->json('social_links')->nullable();
            $t->timestamp('deactivated_at')->nullable();
        });
        Schema::table('collections', function (Blueprint $t) {
            $t->boolean('is_public')->default(false);
        });
        Schema::table('comments', function (Blueprint $t) {
            $t->boolean('held')->default(false);
        });
        Schema::table('activities', function (Blueprint $t) {
            $t->string('message')->nullable();
        });
        Schema::create('mutes', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('muted_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['user_id','muted_id']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('method', 10);
            $t->unsignedInteger('amount');
            $t->string('sender', 80);
            $t->string('proof');
            $t->string('status', 10)->default('pending');
            $t->string('note')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->unsignedBigInteger('subscription_id')->nullable();
            $t->timestamps();
        });
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type', 20);
            $t->string('title', 120);
            $t->text('message');
            $t->string('attachment')->nullable();
            $t->string('status', 10)->default('baru');
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('feedback');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('mutes');
        Schema::table('activities', function (Blueprint $t) {
            $t->dropColumn('message');
        });
        Schema::table('comments', function (Blueprint $t) {
            $t->dropColumn('held');
        });
        Schema::table('collections', function (Blueprint $t) {
            $t->dropColumn('is_public');
        });
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['settings','social_links','deactivated_at']);
        });
    }
};
