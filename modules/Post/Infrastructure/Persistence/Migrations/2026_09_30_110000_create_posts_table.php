<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Base table of the class-table inheritance: what every post type has. Type-specific fields live in
     * post_videos and post_pictures, which share the post's id.
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->uuid('id')
                ->primary();
            $table->foreignUuid('author_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('type', 10);
            $table->string('text', 280)
                ->nullable();
            $table->timestamps();

            $table->index(['author_id', 'id']);
        });

        DB::statement("ALTER TABLE posts ADD CONSTRAINT posts_type_check CHECK (type IN ('text', 'picture', 'video'))");
        DB::statement(
            "ALTER TABLE posts ADD CONSTRAINT posts_text_post_has_text CHECK (type <> 'text' OR text IS NOT NULL)"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
