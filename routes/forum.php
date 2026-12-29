<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DiscussionController::class, 'index'])->name('discussions.index');
Route::get('/kategoriler', [CategoryController::class, 'index'])->name('categories.index');
Route::get('/kategori/{category}', [CategoryController::class, 'show'])->name('categories.show');

Route::middleware('auth')->group(function () {
    Route::get('/konu/yeni', [DiscussionController::class, 'create'])->name('discussions.create');
    Route::post('/konu', [DiscussionController::class, 'store'])->name('discussions.store');
    Route::get('/konu/{discussion}/duzenle', [DiscussionController::class, 'edit'])->whereNumber('discussion')->name('discussions.edit');
    Route::put('/konu/{discussion}', [DiscussionController::class, 'update'])->whereNumber('discussion')->name('discussions.update');
    Route::delete('/konu/{discussion}', [DiscussionController::class, 'destroy'])->whereNumber('discussion')->name('discussions.destroy');

    Route::post('/konu/{discussion}/yorum', [CommentController::class, 'store'])->whereNumber('discussion')->name('comments.store');
    Route::get('/yorum/{comment}/duzenle', [CommentController::class, 'edit'])->whereNumber('comment')->name('comments.edit');
    Route::put('/yorum/{comment}', [CommentController::class, 'update'])->whereNumber('comment')->name('comments.update');
    Route::delete('/yorum/{comment}', [CommentController::class, 'destroy'])->whereNumber('comment')->name('comments.destroy');

    Route::post('/onizleme', PreviewController::class)->name('markdown.preview');
    Route::post('/okundu', [DiscussionController::class, 'readAll'])->name('discussions.read-all');
});

Route::get('/konu/{discussion}/{slug?}', [DiscussionController::class, 'show'])
    ->whereNumber('discussion')->withTrashed()->name('discussions.show');
Route::get('/yorum/{comment}', [CommentController::class, 'show'])
    ->whereNumber('comment')->withTrashed()->name('comments.show');

Route::get('/uye/{user}', [UserController::class, 'show'])->name('users.show');
Route::get('/uye/{user}/konular', [UserController::class, 'discussions'])->name('users.discussions');
Route::get('/uye/{user}/yorumlar', [UserController::class, 'comments'])->name('users.comments');
