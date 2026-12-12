<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\LoanController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public Book Routes (put /books/{book}/cover before /books/{book} to avoid conflict)
Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{book}/cover', [BookController::class, 'showCover']);
Route::get('/books/{book}', [BookController::class, 'show']);

// Protected Routes (Sanctum)
Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::apiResource('books', BookController::class)->except(['index', 'show']);
    Route::apiResource('loans', LoanController::class);
});
