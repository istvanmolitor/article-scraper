<?php

use App\Http\Controllers\Scraper\ArticleController;
use App\Http\Controllers\Scraper\DomainController;
use App\Http\Controllers\Scraper\FaceController;
use App\Http\Controllers\Scraper\LinkController;
use App\Http\Controllers\Scraper\PersonController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('domains', DomainController::class);
    Route::resource('links', LinkController::class)->only(['index', 'show', 'destroy']);
    Route::post('links/{link}/download', [LinkController::class, 'download'])->name('links.download');
    Route::resource('articles', ArticleController::class)->only(['index', 'show']);
    Route::resource('people', PersonController::class)->only(['index', 'show']);
    Route::resource('faces', FaceController::class)->only(['index']);
    Route::get('faces/{face}/image', [FaceController::class, 'image'])->name('faces.image');
});
