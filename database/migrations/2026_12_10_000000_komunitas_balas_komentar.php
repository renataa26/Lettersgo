<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Balasan komentar di komunitas: komentar boleh punya induk (parent_id).
 * Menghapus komentar induk ikut menghapus balasannya.
 */
return new class () extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('community_post_comments', 'parent_id')) {
            Schema::table('community_post_comments', function (Blueprint $t) {
                $t->foreignId('parent_id')->nullable()->after('user_id')
                    ->constrained('community_post_comments')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('community_post_comments', 'parent_id')) {
            Schema::table('community_post_comments', function (Blueprint $t) {
                $t->dropConstrainedForeignId('parent_id');
            });
        }
    }
};
