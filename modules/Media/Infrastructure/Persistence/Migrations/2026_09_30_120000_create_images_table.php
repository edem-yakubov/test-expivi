<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per uploaded image: who owns it, what it is for and how far thumbnail processing got. The file and its
     * thumbnails are tracked by Spatie Media Library in the media table.
     */
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table): void {
            $table->uuid('id')
                ->primary();
            $table->string('owner_type', 20);
            $table->uuid('owner_id');
            $table->string('purpose', 20);
            $table->string('status', 10);
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->timestamps();

            $table->index(['owner_type', 'owner_id']);
            $table->index('status');
        });

        DB::statement(
            "ALTER TABLE images ADD CONSTRAINT images_status_check CHECK (status IN ('pending', 'ready', 'failed'))"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
