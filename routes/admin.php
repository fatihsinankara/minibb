<?php

use App\Http\Controllers\Admin\AdController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\UserController;
use App\Models\Ad;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::prefix('yonetim')->name('admin.')->middleware(['auth', 'can:staff,'.User::class])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::middleware('can:manage,'.Category::class)->group(function () {
        Route::get('/kategoriler', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/kategoriler/yeni', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/kategoriler', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/kategoriler/{category}/duzenle', [CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('/kategoriler/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategoriler/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::middleware('can:manage,'.Ad::class)->group(function () {
        Route::get('/reklamlar', [AdController::class, 'index'])->name('ads.index');
        Route::get('/reklamlar/yeni', [AdController::class, 'create'])->name('ads.create');
        Route::post('/reklamlar', [AdController::class, 'store'])->name('ads.store');
        Route::get('/reklamlar/{ad}/duzenle', [AdController::class, 'edit'])->whereNumber('ad')->name('ads.edit');
        Route::put('/reklamlar/{ad}', [AdController::class, 'update'])->whereNumber('ad')->name('ads.update');
        Route::delete('/reklamlar/{ad}', [AdController::class, 'destroy'])->whereNumber('ad')->name('ads.destroy');
    });

    Route::get('/uyeler', [UserController::class, 'index'])->name('users.index');
    Route::get('/uyeler/{user}/duzenle', [UserController::class, 'edit'])->name('users.edit');
    Route::post('/uyeler/{user}/yasak', [UserController::class, 'ban'])->name('users.ban');
    Route::delete('/uyeler/{user}/yasak', [UserController::class, 'unban'])->name('users.unban');
    Route::put('/uyeler/{user}/rol', [UserController::class, 'role'])->name('users.role');
    Route::delete('/uyeler/{user}/avatar', [UserController::class, 'removeAvatar'])->name('users.avatar.destroy');

    Route::get('/bildirimler', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/bildirimler/{report}/coz', [ReportController::class, 'resolve'])->whereNumber('report')->name('reports.resolve');

    Route::controller(ModerationController::class)->group(function () {
        Route::post('/konu/{discussion}/sabitle', 'pin')->whereNumber('discussion')->withTrashed()->name('discussions.pin');
        Route::delete('/konu/{discussion}/sabitle', 'unpin')->whereNumber('discussion')->withTrashed()->name('discussions.unpin');
        Route::post('/konu/{discussion}/kilit', 'lock')->whereNumber('discussion')->withTrashed()->name('discussions.lock');
        Route::delete('/konu/{discussion}/kilit', 'unlock')->whereNumber('discussion')->withTrashed()->name('discussions.unlock');
        Route::put('/konu/{discussion}/tasi', 'move')->whereNumber('discussion')->withTrashed()->name('discussions.move');
        Route::post('/konu/{discussion}/geri-al', 'restore')->whereNumber('discussion')->withTrashed()->name('discussions.restore');
        Route::post('/yorum/{comment}/geri-al', 'restoreComment')->whereNumber('comment')->withTrashed()->name('comments.restore');
    });
});
