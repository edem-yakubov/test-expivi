<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Video-only fields. The primary key is the post's id, and the row disappears with its post.
     */
    public function up(): void
    {
        Schema::create('post_videos', function (Blueprint $table): void {
            $table->foreignUuid('post_id')
                ->primary()
                ->constrained('posts')
                ->cascadeOnDelete();
            $table->string('url', 2048);
            $table->string('provider', 20)
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_videos');
    }
};
