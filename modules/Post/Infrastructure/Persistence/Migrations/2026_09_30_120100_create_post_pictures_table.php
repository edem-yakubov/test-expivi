<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Picture-only fields: the uploaded image. The row disappears with its post; the image itself is removed by a
     * queued job afterwards, and can't be deleted while a post still uses it.
     */
    public function up(): void
    {
        Schema::create('post_pictures', function (Blueprint $table): void {
            $table->foreignUuid('post_id')
                ->primary()
                ->constrained('posts')
                ->cascadeOnDelete();
            $table->foreignUuid('image_id')
                ->constrained('images')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_pictures');
    }
};
