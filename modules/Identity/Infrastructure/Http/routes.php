<?php

use Illuminate\Support\Facades\Route;
use Modules\Identity\Infrastructure\Http\AuthController;
use Modules\Identity\Infrastructure\Http\UserController;

// Served under /api/v1 with the "api" middleware group (see ModuleServiceProvider)

Route::prefix('auth')
    ->name('auth.')
    ->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])
            ->middleware('throttle:register')
            ->name('register');
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:login')
            ->name('login');
        Route::post('logout', [AuthController::class, 'logout'])
            ->middleware('auth:sanctum')
            ->name('logout');
    });

Route::middleware('auth:sanctum')
    ->group(function (): void {
        Route::get('me', [UserController::class, 'me'])
            ->name('me.show');
        Route::post('me/avatar', [UserController::class, 'changeAvatar'])
            ->name('me.avatar.change');
        Route::delete('me/avatar', [UserController::class, 'removeAvatar'])
            ->name('me.avatar.remove');
        Route::get('users/{user}', [UserController::class, 'show'])
            ->whereUuid('user')
            ->name('users.show');
    });
