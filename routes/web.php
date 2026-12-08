<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\SocialAccountController;
use Illuminate\Support\Facades\Route;

// No registration or password-reset routes exist on purpose.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store']);
});

// Platforms fetch images here with a signed, expiring link.
Route::get('/media/public/{media}', [MediaController::class, 'public'])
    ->middleware('signed')->name('media.public');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::view('/', 'dashboard')->name('dashboard');

    Route::resource('brands', BrandController::class)->except('show');
    Route::get('/brands/{brand}/logo', [BrandController::class, 'logo'])->name('brands.logo');

    Route::get('/accounts', [SocialAccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts/connect/{brand}/{platform}', [SocialAccountController::class, 'connect'])->name('accounts.connect');
    Route::get('/oauth/{provider}/callback', [SocialAccountController::class, 'callback'])
        ->whereIn('provider', ['meta', 'threads', 'pinterest'])->name('oauth.callback');
    Route::get('/accounts/select', [SocialAccountController::class, 'select'])->name('accounts.select');
    Route::post('/accounts/select', [SocialAccountController::class, 'store'])->name('accounts.store');
    Route::post('/accounts/{account}/check', [SocialAccountController::class, 'check'])->name('accounts.check');
    Route::post('/accounts/{account}/disconnect', [SocialAccountController::class, 'disconnect'])->name('accounts.disconnect');
    Route::get('/accounts/{account}/boards', [SocialAccountController::class, 'boards'])->name('accounts.boards');
    Route::post('/accounts/{account}/boards', [SocialAccountController::class, 'saveBoard'])->name('accounts.boards.save');

    Route::get('/posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::get('/posts/{post}/edit', [PostController::class, 'edit'])->name('posts.edit');
    Route::post('/posts/{post}/submit', [PostController::class, 'submit'])->name('posts.submit');
    Route::post('/posts/{post}/decide', [PostController::class, 'decide'])->name('posts.decide');
    Route::post('/posts/{post}/schedule', [PostController::class, 'schedule'])->name('posts.schedule');
    Route::post('/posts/{post}/publish', [PostController::class, 'publish'])->name('posts.publish');
    Route::post('/posts/{post}/cancel', [PostController::class, 'cancel'])->name('posts.cancel');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::get('/approvals', [PostController::class, 'approvals'])->name('approvals');

    Route::get('/media/{media}', [MediaController::class, 'show'])->name('media.show');
    Route::get('/calendar', CalendarController::class)->name('calendar');
    Route::get('/history', [HistoryController::class, 'index'])->name('history');
    Route::post('/history/{target}/retry', [HistoryController::class, 'retry'])->name('history.retry');
    Route::post('/history/{target}/reconcile', [HistoryController::class, 'reconcile'])->name('history.reconcile');
});
