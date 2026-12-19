<?php

use App\Http\Controllers\Web\AdminController;
use App\Http\Controllers\Web\AlbumController;
use App\Http\Controllers\Web\AdminDashboardController;
use App\Http\Controllers\Web\NowPlayingController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\LibraryController;
use App\Http\Controllers\Web\PlaylistController;
use App\Http\Controllers\Web\LobbyController;
use App\Http\Controllers\Web\PlaylistDetailsController;
use App\Http\Controllers\Web\SongDurationController;
use App\Http\Controllers\Web\SongPayloadController;
use App\Http\Controllers\Web\TwoFactorController;
use App\Http\Controllers\Web\QueueAdvanceController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/two-factor', [TwoFactorController::class, 'challengeForm'])->name('two-factor.challenge');
    Route::post('/two-factor', [TwoFactorController::class, 'challenge'])->middleware('throttle:10,1')->name('two-factor.verify');
});

Route::middleware(['auth', EnsureUserIsActive::class, 'throttle:240,1'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/songs/{song}', [LibraryController::class, 'show'])->name('songs.show');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account', [AuthController::class, 'account'])->name('account');
    Route::put('/account', [AuthController::class, 'updateAccount'])->name('account.update');
    Route::post('/account/avatar', [AuthController::class, 'updateAvatar'])->middleware('throttle:10,1')->name('account.avatar');
    Route::delete('/account/avatar', [AuthController::class, 'removeAvatar'])->name('account.avatar.remove');
    Route::post('/account/two-factor', [TwoFactorController::class, 'enable'])->middleware('throttle:6,1')->name('two-factor.enable');
    Route::post('/account/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
    Route::post('/account/two-factor/recovery-codes', [TwoFactorController::class, 'regenerate'])->middleware('throttle:6,1')->name('two-factor.recovery');
    Route::post('/account/two-factor/disable', [TwoFactorController::class, 'disable'])->middleware('throttle:6,1')->name('two-factor.disable');

    Route::post('/songs/{song}/play', [LibraryController::class, 'play'])->middleware('throttle:60,1')->name('songs.play');
    Route::post('/now-playing/ping', NowPlayingController::class)->name('nowplaying.ping');
    Route::post('/songs/{song}/favorites', [LibraryController::class, 'favorite'])->name('songs.favorite');
    Route::delete('/songs/{song}/favorites', [LibraryController::class, 'unfavorite'])->name('songs.unfavorite');
    Route::post('/songs/{song}/queue', [LibraryController::class, 'addToQueue'])->name('songs.queue');
    Route::get('/queue', [HomeController::class, 'queue'])->name('queue');
    Route::get('/songs/{song}/data', SongPayloadController::class)->name('songs.data');
    Route::post('/songs/{song}/duration', SongDurationController::class)->name('songs.duration');
    Route::delete('/queue/{item}', [LibraryController::class, 'removeFromQueue'])->name('queue.remove');
    Route::post('/queue/next', QueueAdvanceController::class)->name('queue.next');

    Route::post('/playlists', [PlaylistController::class, 'store'])->name('playlists.store');
    Route::put('/playlists/{playlist}', [PlaylistController::class, 'update'])->name('playlists.update');
    Route::post('/playlists/{playlist}/details', PlaylistDetailsController::class)->name('playlists.details');

    Route::post('/lobbies', [LobbyController::class, 'store'])->name('lobbies.store');
    Route::post('/lobbies/join', [LobbyController::class, 'join'])->middleware('throttle:10,1')->name('lobbies.join');
    Route::delete('/lobbies/{lobby}', [LobbyController::class, 'destroy'])->name('lobbies.destroy');
    Route::delete('/lobbies/{lobby}/leave', [LobbyController::class, 'leave'])->name('lobbies.leave');
    Route::delete('/lobbies/{lobby}/members/{user}', [LobbyController::class, 'kick'])->name('lobbies.kick');
    Route::post('/lobbies/kicked/dismiss', [LobbyController::class, 'dismissKick'])->name('lobbies.kicked.dismiss');
    Route::post('/lobbies/{lobby}/next', [LobbyController::class, 'next'])->name('lobbies.next');
    Route::post('/lobbies/{lobby}/now-playing', [LobbyController::class, 'nowPlaying'])->name('lobbies.nowplaying');
    Route::post('/lobbies/{lobby}/songs/{song}', [LobbyController::class, 'addSong'])->name('lobbies.songs.add');
    Route::delete('/lobbies/{lobby}/queue/{item}', [LobbyController::class, 'removeItem'])->name('lobbies.queue.remove');
    Route::delete('/playlists/{playlist}', [PlaylistController::class, 'destroy'])->name('playlists.destroy');
    Route::post('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'addSong'])->name('playlists.songs.add');
    Route::delete('/playlists/{playlist}/songs/{song}', [PlaylistController::class, 'removeSong'])->name('playlists.songs.remove');

    Route::prefix('admin')->name('admin.')->middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/songs', [AdminController::class, 'storeSong'])->name('songs.store');
        Route::put('/songs/{song}', [AdminController::class, 'updateSong'])->name('songs.update');
        Route::delete('/songs/{song}', [AdminController::class, 'deleteSong'])->name('songs.destroy');
        Route::post('/categories', [AdminController::class, 'storeCategory'])->name('categories.store');
        Route::delete('/categories/{category}', [AdminController::class, 'deleteCategory'])->name('categories.destroy');
        Route::patch('/users/{user}/status', [AdminController::class, 'updateUserStatus'])->name('users.status');
        Route::resource('albums', AlbumController::class)->except('show');
    });
});
