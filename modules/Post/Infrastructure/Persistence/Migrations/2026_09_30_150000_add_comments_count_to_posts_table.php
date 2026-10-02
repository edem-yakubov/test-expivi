<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Denormalised comment counter, kept exact like likes_count.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->integer('comments_count')
                ->default(0)
                ->after('likes_count');
        });

        DB::statement('ALTER TABLE posts ADD CONSTRAINT posts_comments_count_not_negative CHECK (comments_count >= 0)');
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn('comments_count');
        });
    }
};
