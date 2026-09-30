<?php

use Illuminate\Support\Facades\Route;
use Modules\Post\Infrastructure\Http\PostController;

// Served under /api/v1 with the "api" middleware group (see ModuleServiceProvider)

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('posts/{post}', [PostController::class, 'show'])->whereUuid('post')->name('posts.show');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->whereUuid('post')->name('posts.destroy');
});
