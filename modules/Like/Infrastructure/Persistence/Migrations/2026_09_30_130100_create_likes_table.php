<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per user and liked post. The unique index is what makes "a user likes a post only once" hold under
     * concurrent requests. Likes disappear with their post or user.
     */
    public function up(): void
    {
        Schema::create('likes', function (Blueprint $table): void {
            $table->uuid('id')
                ->primary();
            $table->foreignUuid('post_id')
                ->constrained('posts')
                ->cascadeOnDelete();
            $table->foreignUuid('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamp('created_at');

            $table->unique(['post_id', 'user_id']);
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('likes');
    }
};
