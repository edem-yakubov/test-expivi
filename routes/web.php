<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'docs' => route('docs'),
]));

// API documentation: Swagger UI over the contract-tested OpenAPI document
Route::view('/docs', 'docs')
    ->name('docs');
Route::get('/docs/openapi.yaml', fn () => response()->file(base_path('docs/openapi.yaml'), [
    'Content-Type' => 'application/yaml',
]))
    ->name('docs.openapi');
