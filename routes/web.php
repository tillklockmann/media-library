<?php

declare(strict_types=1);

use App\Http\Controllers\FolderController;
use App\Http\Controllers\ImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FolderController::class, 'root'])->name('home');

Route::get('/folders/{folder}', [FolderController::class, 'show'])->name('folders.show');
Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
Route::patch('/folders/{folder}', [FolderController::class, 'update'])->name('folders.update');
Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');

Route::post('/folders/{folder}/images', [ImageController::class, 'store'])->name('images.store');
Route::get('/images/{image}/status', [ImageController::class, 'status'])->name('images.status');
