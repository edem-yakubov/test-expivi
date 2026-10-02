<?php

use Illuminate\Support\Facades\Route;
use Modules\Comment\Infrastructure\Http\CommentController;

// Served under /api/v1 with the "api" middleware group (see ModuleServiceProvider)

Route::middleware('auth:sanctum')
    ->group(function (): void {
        Route::get('posts/{post}/comments', [CommentController::class, 'index'])
            ->whereUuid('post')
            ->name('posts.comments.index');
        Route::post('posts/{post}/comments', [CommentController::class, 'store'])
            ->whereUuid('post')
            ->name('posts.comments.store');
        Route::delete('comments/{comment}', [CommentController::class, 'destroy'])
            ->whereUuid('comment')
            ->name('comments.destroy');
        Route::get('users/{user}/comments', [CommentController::class, 'byUser'])
            ->whereUuid('user')
            ->name('users.comments');
    });
