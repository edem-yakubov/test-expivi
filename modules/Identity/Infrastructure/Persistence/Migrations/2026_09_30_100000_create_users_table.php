<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->uuid('id')
                ->primary();
            $table->string('name', 50);
            $table->string('username', 30);
            $table->string('email', 254)
                ->unique();
            $table->string('password');
            $table->string('bio', 160)
                ->nullable();
            $table->timestamps();
        });

        // Usernames are shown as typed but unique regardless of case
        DB::statement('CREATE UNIQUE INDEX users_username_lower_unique ON users (lower(username))');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
