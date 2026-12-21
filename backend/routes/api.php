<?php

use App\Http\Controllers\Api\ActivityController;
use App\Http\Controllers\Api\AdminSongController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\LobbyController;
use App\Http\Controllers\Api\PlaylistController;
use App\Http\Controllers\Api\QueueController;
use App\Http\Controllers\Api\SongController;
use App\Http\Controllers\Api\TwoFactorController;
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



// Public catalog: guests can browse. Playing, lyrics, favorites and queues still need a login.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/categories', [SongController::class, 'categories']);
    Route::get('/songs', [SongController::class, 'index']);
});

Route::middleware(['auth:sanctum', EnsureUserIsActive::class, 'throttle:120,1'])->group(function () {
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

    Route::post('/two-factor', [TwoFactorController::class, 'enable'])->middleware('throttle:6,1,tfa');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1,tfa');
    Route::post('/two-factor/recovery-codes', [TwoFactorController::class, 'regenerate'])->middleware('throttle:6,1,tfa');
    Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->middleware('throttle:6,1,tfa');
    Route::get('/lobby', [LobbyController::class, 'show']);
    Route::post('/lobby', [LobbyController::class, 'store'])->middleware('throttle:10,1,lobby');
    Route::delete('/lobby', [LobbyController::class, 'destroy']);
    Route::post('/lobby/join', [LobbyController::class, 'join'])->middleware('throttle:10,1,lobby');
    Route::delete('/lobby/leave', [LobbyController::class, 'leave']);
    Route::post('/lobby/songs', [LobbyController::class, 'addSong']);
    Route::delete('/lobby/queue/{item}', [LobbyController::class, 'removeItem']);
    Route::delete('/lobby/members/{member}', [LobbyController::class, 'kick']);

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
