<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comments disappear with their post or their author. The indexes serve "a post's comments, oldest first" and "a
     * user's comments, newest first", both keyset-paginated on the time-ordered id.
     */
    public function up(): void
    {
        Schema::create('comments', function (Blueprint $table): void {
            $table->uuid('id')
                ->primary();
            $table->foreignUuid('post_id')
                ->constrained('posts')
                ->cascadeOnDelete();
            $table->foreignUuid('author_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('text', 500);
            $table->timestamps();

            $table->index(['post_id', 'id']);
            $table->index(['author_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
    }
};
