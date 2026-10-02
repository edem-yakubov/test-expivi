<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Denormalised like counter, so listing posts never counts rows. It is only ever changed in the same transaction
     * as the like row it counts.
     */
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->integer('likes_count')
                ->default(0)
                ->after('text');
        });

        DB::statement('ALTER TABLE posts ADD CONSTRAINT posts_likes_count_not_negative CHECK (likes_count >= 0)');
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn('likes_count');
        });
    }
};
