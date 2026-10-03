<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Like and comment counts moved to the Redis cache (D15.1); the likes and comments rows are the truth. Dropping
     * the columns drops their CHECK constraints too.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['likes_count', 'comments_count']);
        });
    }

    /**
     * Restores the columns with their constraints and counts them from the rows again.
     */
    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->integer('likes_count')
                ->default(0);
            $table->integer('comments_count')
                ->default(0);
        });

        DB::statement('ALTER TABLE posts ADD CONSTRAINT posts_likes_count_not_negative CHECK (likes_count >= 0)');
        DB::statement('ALTER TABLE posts ADD CONSTRAINT posts_comments_count_not_negative CHECK (comments_count >= 0)');
        DB::statement(<<<'SQL'
            UPDATE posts SET
                likes_count = (SELECT COUNT(*) FROM likes WHERE likes.post_id = posts.id),
                comments_count = (SELECT COUNT(*) FROM comments WHERE comments.post_id = posts.id)
            SQL);
    }
};
