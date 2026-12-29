<?php

use App\Http\Controllers\AvatarController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('/ayarlar', 'account.edit')->name('account.edit');
    Route::post('/ayarlar/avatar', [AvatarController::class, 'update'])->middleware('throttle:10,1')->name('account.avatar.update');
    Route::delete('/ayarlar/avatar', [AvatarController::class, 'destroy'])->name('account.avatar.destroy');
});
