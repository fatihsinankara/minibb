<?php

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\MessageController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/mesajlar', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('/mesajlar/yeni', [ConversationController::class, 'create'])->name('conversations.create');
    Route::post('/mesajlar', [ConversationController::class, 'store'])->name('conversations.store');
    Route::get('/mesajlar/{conversation}', [ConversationController::class, 'show'])->whereNumber('conversation')->name('conversations.show');
    Route::post('/mesajlar/{conversation}', [MessageController::class, 'store'])->whereNumber('conversation')->name('messages.store');
    Route::delete('/mesajlar/{conversation}', [ConversationController::class, 'destroy'])->whereNumber('conversation')->name('conversations.destroy');
});
