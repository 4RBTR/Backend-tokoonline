<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\UserController;

// Auth Routes
Route::post('auth/register', [AuthController::class, 'register']);
Route::post('auth/login', [AuthController::class, 'login']);

// Protected Routes
Route::middleware('auth:api')->group(function () {
    Route::get('logout', [AuthController::class, 'logout']);

    // Admin Routes
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('getuser', [AdminController::class, 'getUser']);
        Route::get('getbarang', [AdminController::class, 'getBarang']);
        Route::post('insertbarang', [AdminController::class, 'insertBarang']);
        Route::post('updatebarang/{id}', [AdminController::class, 'updateBarang']);
    });

    // User Routes
    Route::prefix('user')->middleware('role:user,admin')->group(function () {
        Route::post('transaksi', [UserController::class, 'transaksi']);
        Route::get('history_trans', [UserController::class, 'historyTrans']);
        Route::get('getbarang', [UserController::class, 'getBarang']);
    });
});
