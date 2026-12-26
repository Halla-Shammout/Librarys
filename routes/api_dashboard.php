<?php

use App\Http\Controllers\Dashboard\AdminLibraryController;
use App\Http\Controllers\Dashboard\AuthController;
use App\Http\Controllers\Dashboard\AuthorController;
use App\Http\Controllers\Dashboard\BookController;
use App\Http\Controllers\Dashboard\BorrowingSettingController;
use App\Http\Controllers\Dashboard\CategoryController;
use App\Http\Controllers\Dashboard\InventoryController;
use App\Http\Controllers\Dashboard\LibraryBranchController;
use App\Http\Controllers\Dashboard\OrderController;
use App\Http\Controllers\Dashboard\PaymentController;
use App\Http\Controllers\Dashboard\ScanController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->post('/logout', [AuthController::class, 'logout']);

Route::middleware([
    'auth:sanctum',
    'role:branch_manager',
    'managed.branch',
])->group(function () {
    Route::get('/authors', [AuthorController::class, 'index']);
    Route::post('/authors', [AuthorController::class, 'store']);
    Route::put('/authors/{author}', [AuthorController::class, 'update']);
    Route::delete('/authors/{author}', [AuthorController::class, 'destroy']);
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::put('/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);
    Route::get('/inventory', [InventoryController::class, 'index']);

    Route::get('/books', [BookController::class, 'index']);
    Route::post('/books', [BookController::class, 'store']);
    Route::get('/books/{book}', [BookController::class, 'show']);
    Route::put('/books/{book}', [BookController::class, 'update']);
    Route::delete('/books/{book}', [BookController::class, 'destroy']);
    Route::post('/books/{book}/copies', [BookController::class, 'addCopies']);

    Route::get('/borrowing-settings', [BorrowingSettingController::class, 'show']);
    Route::put('/borrowing-settings', [BorrowingSettingController::class, 'update']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders/{order}/prepare', [OrderController::class, 'prepare']);
    Route::post('/orders/{order}/approve', [OrderController::class, 'approve']);
    Route::post('/orders/{order}/reject', [OrderController::class, 'reject']);

    Route::post('/scans/pickup', [ScanController::class, 'pickup']);
    Route::post('/scans/return', [ScanController::class, 'returnCopy']);
    Route::post('/copies/{copy}/late-fee/pay', [PaymentController::class, 'confirmLateFee']);
});

Route::middleware([
    'auth:sanctum',
    'role:library_manager',
    'managed.library',
])->group(function () {
    Route::get('/branches', [LibraryBranchController::class, 'index']);
    Route::post('/branches', [LibraryBranchController::class, 'store']);
    Route::patch('/branches/{branch}', [LibraryBranchController::class, 'update']);
    Route::get('/branches/{branch}/inventory', [InventoryController::class, 'forLibrary']);
    Route::post('/branch-managers', [LibraryBranchController::class, 'storeManager']);
});

Route::middleware([
    'auth:sanctum',
    'role:super_admin',
])->prefix('admin')->group(function () {
    Route::get('/libraries', [AdminLibraryController::class, 'index']);
    Route::post('/libraries', [AdminLibraryController::class, 'store']);
    Route::patch('/libraries/{library}', [AdminLibraryController::class, 'update']);
    Route::post('/libraries/{library}/manager', [AdminLibraryController::class, 'storeManager']);
    Route::get('/branches/{branch}/inventory', [InventoryController::class, 'forAdmin']);
});
