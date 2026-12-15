<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AdminSongController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\PlaylistController;
use App\Http\Controllers\Api\QueueController;
use App\Http\Controllers\Api\SongController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

// API switched off (the default): no /api routes exist, so every /api address is "not found".
if (! config('features.api')) {
    return;
}

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('/register', 'register')->middleware('throttle:5,1');
    Route::post('/login', 'login')->middleware('throttle:login');
    Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {
        Route::get('/me', 'me');
        Route::patch('/profile', 'updateProfile');
        Route::delete('/logout', 'logout');
    });
});



Route::middleware(['auth:sanctum', EnsureUserIsActive::class, 'throttle:120,1'])->group(function () {
    Route::get('/categories', [SongController::class, 'categories']);
    Route::get('/songs', [SongController::class, 'index']);
    Route::get('/songs/{song}', [SongController::class, 'show']);
    Route::get('/songs/{song}/playback', [SongController::class, 'playback']);
    Route::get('/songs/{song}/lyrics', [SongController::class, 'lyrics']);

    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites/{song}', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{song}', [FavoriteController::class, 'destroy']);

    Route::apiResource('playlists', PlaylistController::class)->except(['create'])->names('api.playlists');
    Route::post('/playlists/{playlist}/songs', [PlaylistController::class, 'addSong']);
    Route::delete('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'removeSong']);

    Route::get('/queue', [QueueController::class, 'index']);
    Route::post('/queue', [QueueController::class, 'store']);
    Route::put('/queue', [QueueController::class, 'reorder']);
    Route::delete('/queue', [QueueController::class, 'clear']);
    Route::delete('/queue/{item}', [QueueController::class, 'destroy']);

    Route::get('/activities/recent', [ActivityController::class, 'index']);
    Route::post('/activities', [ActivityController::class, 'store']);
    Route::get('/recommendations', [ActivityController::class, 'recommendations']);

    Route::prefix('admin')->middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::apiResource('songs', AdminSongController::class)->except(['show', 'create'])->names('api.admin.songs');
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    });
});
