<?php

use App\Http\Controllers\App\AuthController;
use App\Http\Controllers\App\BookController;
use App\Http\Controllers\App\BranchController;
use App\Http\Controllers\App\CategoryController;
use App\Http\Controllers\App\FavoriteController;
use App\Http\Controllers\App\LibraryController;
use App\Http\Controllers\App\NotificationController;
use App\Http\Controllers\App\OrderBarcodeController;
use App\Http\Controllers\App\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('/verify-registration', [AuthController::class, 'verifyRegistration'])->middleware('throttle:5,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
});

Route::get('/libraries', [LibraryController::class, 'index']);
Route::get('/libraries/{library}', [LibraryController::class, 'show']);
Route::get('/libraries/{library}/branches', [BranchController::class, 'index']);
Route::get('/libraries/{library}/branches/nearest', [BranchController::class, 'nearest']);
Route::get('/libraries/{library}/branches/{branch}', [BranchController::class, 'show']);
Route::get('/libraries/{library}/books', [BookController::class, 'index']);
Route::get('/libraries/{library}/books/{book}', [BookController::class, 'show']);
Route::get('/libraries/{library}/categories', [CategoryController::class, 'index']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/orders/{order}/barcodes', [OrderBarcodeController::class, 'show']);
});

Route::middleware(['auth:sanctum', 'role:borrower'])->group(function () {
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
});

Route::middleware(['auth:sanctum', 'role:borrower'])->prefix('favorites')->group(function () {
    Route::get('/', [FavoriteController::class, 'index']);
    Route::post('/{book}', [FavoriteController::class, 'store']);
    Route::delete('/{book}', [FavoriteController::class, 'destroy']);
});
