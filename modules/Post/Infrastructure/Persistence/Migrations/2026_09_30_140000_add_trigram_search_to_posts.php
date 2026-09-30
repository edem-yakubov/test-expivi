<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fuzzy search on post text: pg_trgm splits text into three-letter groups, so "helo" still matches "hello".
     * The GIN index serves both ILIKE '%…%' (substring) and the word-similarity operator <% (typos).
     */
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE INDEX posts_text_trgm_idx ON posts USING gin (text gin_trgm_ops)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS posts_text_trgm_idx');
    }
};
