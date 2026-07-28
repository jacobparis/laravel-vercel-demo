<?php

use App\Http\Controllers\AssetController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AssetController::class, 'index'])->name('home');
Route::post('/assets', [AssetController::class, 'store'])->name('assets.store');
Route::get('/assets/{assetId}', [AssetController::class, 'show'])->name('assets.show');
Route::get('/assets/{assetId}/status', [AssetController::class, 'status'])->name('assets.status');
