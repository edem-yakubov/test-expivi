<?php

use Illuminate\Support\Facades\Route;
use Modules\Post\Infrastructure\Http\PostController;

// Served under /api/v1 with the "api" middleware group (see ModuleServiceProvider)

Route::middleware('auth:sanctum')
    ->group(function (): void {
        Route::get('posts', [PostController::class, 'index'])
            ->name('posts.index');
        Route::get('posts/poll', [PostController::class, 'poll'])
            ->middleware('throttle:poll')
            ->name('posts.poll');
        Route::post('posts', [PostController::class, 'store'])
            ->name('posts.store');
        Route::post('posts/bulk-delete', [PostController::class, 'bulkDestroy'])
            ->name('posts.bulk-destroy');
        Route::get('posts/{post}', [PostController::class, 'show'])
            ->whereUuid('post')
            ->name('posts.show');
        Route::delete('posts/{post}', [PostController::class, 'destroy'])
            ->whereUuid('post')
            ->name('posts.destroy');
        Route::get('users/{user}/posts', [PostController::class, 'byUser'])
            ->whereUuid('user')
            ->name('users.posts');
        Route::get('users/{user}/liked-posts', [PostController::class, 'likedByUser'])
            ->whereUuid('user')
            ->name('users.liked-posts');
    });
