<?php

use Illuminate\Support\Facades\Route;
use Modules\Like\Infrastructure\Http\LikeController;

// Served under /api/v1 with the "api" middleware group (see ModuleServiceProvider)

Route::middleware('auth:sanctum')
    ->group(function (): void {
        Route::put('posts/{post}/like', [LikeController::class, 'like'])
            ->whereUuid('post')
            ->name('posts.like');
        Route::delete('posts/{post}/like', [LikeController::class, 'unlike'])
            ->whereUuid('post')
            ->name('posts.unlike');
    });
