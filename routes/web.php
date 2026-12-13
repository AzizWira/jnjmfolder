<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogOptionController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\UploadBatchController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [ArchiveController::class, 'index'])->name('home');
Route::get('/gallery', fn (Request $request) => app(ArchiveController::class)->index($request, 'gallery'))->name('gallery');
Route::get('/my-folder', fn (Request $request) => app(ArchiveController::class)->index($request, 'folder'))->name('folder');
Route::get('/more', fn (Request $request) => app(ArchiveController::class)->index($request, 'more'))->name('more');
Route::get('/items/{item}', [ArchiveController::class, 'detail']);
Route::get('/login', [AuthController::class, 'login'])->name('login')->middleware('guest');
Route::post('/auth/email', [AuthController::class, 'sendLink'])->middleware(['guest', 'throttle:3,1'])->name('auth.email');
Route::get('/auth/email/{token}', [AuthController::class, 'confirm'])->name('auth.confirm')->where('token', '[A-Za-z0-9]{64}');
Route::post('/auth/email/{token}', [AuthController::class, 'consume'])->middleware('throttle:10,1')->name('auth.consume')->where('token', '[A-Za-z0-9]{64}');
Route::get('/auth/google', [AuthController::class, 'google'])->name('auth.google')->middleware('throttle:15,1');
Route::get('/auth/google/callback', [AuthController::class, 'callback']);
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::patch('/items/{item}/state', [ArchiveController::class, 'updateState'])->middleware('throttle:120,1');
    Route::post('/my-folder/reset', [ArchiveController::class, 'reset'])->name('folder.reset');
});
Route::prefix('owner')->middleware(['auth', 'owner'])->group(function () {
    Route::get('/', [OwnerController::class, 'index'])->name('owner');
    Route::get('/items', [OwnerController::class, 'items'])->name('owner.items');
    Route::get('/music', [OwnerController::class, 'musicPage'])->name('owner.music.index');
    Route::get('/members', [OwnerController::class, 'users'])->name('owner.users');
    Route::get('/eras', [OwnerController::class, 'eras'])->name('owner.eras');
    Route::get('/options', [CatalogOptionController::class, 'index'])->name('owner.options');
    Route::post('/options', [CatalogOptionController::class, 'save'])->name('owner.options.store');
    Route::put('/options/{option}', [CatalogOptionController::class, 'save'])->name('owner.options.update');
    Route::delete('/options/{option}', [CatalogOptionController::class, 'destroy'])->name('owner.options.destroy');
    Route::get('/items/create', [UploadBatchController::class, 'create'])->name('owner.create');
    Route::get('/drafts', [UploadBatchController::class, 'index'])->name('owner.drafts');
    Route::get('/drafts/{batch}', [UploadBatchController::class, 'edit'])->whereUuid('batch')->name('owner.drafts.edit');
    Route::delete('/drafts/{batch}', [UploadBatchController::class, 'destroy'])->whereUuid('batch')->name('owner.drafts.destroy');
    Route::post('/drafts/{batch}/rows/{row}', [UploadBatchController::class, 'saveRow'])->whereUuid('batch')->whereUuid('row');
    Route::delete('/drafts/{batch}/rows/{row}', [UploadBatchController::class, 'removeRow'])->whereUuid('batch')->whereUuid('row');
    Route::post('/drafts/{batch}/publish', [UploadBatchController::class, 'publish'])->whereUuid('batch');
    Route::post('/uploads/{batch}/prepare', [UploadBatchController::class, 'prepareUpload'])->whereUuid('batch');
    Route::delete('/uploads/{batch}', [UploadBatchController::class, 'cancelUpload'])->whereUuid('batch');
    Route::post('/items', [OwnerController::class, 'save'])->name('owner.store');
    Route::get('/items/{item}/edit', [OwnerController::class, 'edit'])->name('owner.edit');
    Route::put('/items/{item}', [OwnerController::class, 'save'])->name('owner.update');
    Route::delete('/items/{item}', [OwnerController::class, 'archive'])->name('owner.archive');
    Route::post('/items/{id}/restore', [OwnerController::class, 'restore'])->name('owner.restore');
    Route::delete('/items/{id}/permanent', [OwnerController::class, 'destroy'])->whereNumber('id')->name('owner.destroy');
    Route::post('/eras', [OwnerController::class, 'era'])->name('owner.era');
    Route::post('/music', [OwnerController::class, 'music'])->name('owner.music');
});
