<?php

use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\DraftController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ThankController;
use Illuminate\Support\Facades\Route;

Route::get('/ara', SearchController::class)->middleware('throttle:30,1,search')->name('search');
Route::get('/liderler', LeaderboardController::class)->name('leaderboard');

Route::middleware('auth')->group(function () {
    Route::middleware('throttle:60,1,thanks')->group(function () {
        Route::post('/konu/{discussion}/tesekkur', [ThankController::class, 'storeDiscussion'])->whereNumber('discussion')->name('discussions.thanks.store');
        Route::delete('/konu/{discussion}/tesekkur', [ThankController::class, 'destroyDiscussion'])->whereNumber('discussion')->name('discussions.thanks.destroy');
        Route::post('/yorum/{comment}/tesekkur', [ThankController::class, 'storeComment'])->whereNumber('comment')->name('comments.thanks.store');
        Route::delete('/yorum/{comment}/tesekkur', [ThankController::class, 'destroyComment'])->whereNumber('comment')->name('comments.thanks.destroy');
    });

    Route::middleware('throttle:60,1,bookmarks')->group(function () {
        Route::post('/konu/{discussion}/yer-imi', [BookmarkController::class, 'store'])->whereNumber('discussion')->name('bookmarks.store');
        Route::delete('/konu/{discussion}/yer-imi', [BookmarkController::class, 'destroy'])->whereNumber('discussion')->name('bookmarks.destroy');
    });
    Route::get('/yer-imleri', [BookmarkController::class, 'index'])->name('bookmarks.index');

    Route::get('/bildirimler', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/bildirimler/{id}', [NotificationController::class, 'show'])->whereUuid('id')->name('notifications.show');
    Route::post('/bildirimler/okundu', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    Route::get('/taslaklar', [DraftController::class, 'index'])->name('drafts.index');
    Route::middleware('throttle:60,1,drafts')->group(function () {
        Route::post('/taslaklar', [DraftController::class, 'store'])->name('drafts.store');
        Route::put('/taslaklar/{draft}', [DraftController::class, 'update'])->whereNumber('draft')->name('drafts.update');
        Route::delete('/taslaklar/{draft}', [DraftController::class, 'destroy'])->whereNumber('draft')->name('drafts.destroy');
    });

    Route::post('/konu/{discussion}/bildir', [ReportController::class, 'discussion'])->whereNumber('discussion')->name('discussions.reports.store');
    Route::post('/yorum/{comment}/bildir', [ReportController::class, 'comment'])->whereNumber('comment')->name('comments.reports.store');
});
