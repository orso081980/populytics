<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Product routes (public) - plural for listing, singular for individual
Route::get('/products', [ProductController::class, 'index']); // List all
Route::get('/products/{page}', [ProductController::class, 'index'])->where('page', '[1-9][0-9]*'); // Pagination
Route::get('/product/{id}', [ProductController::class, 'show'])->where('id', '[0-9]+'); // Single product

// Protected routes - using session-based auth (httpOnly cookies)
Route::middleware(['web', 'auth'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    
    // Cart routes
    Route::get('/cart', [CartController::class, 'index']);
    Route::put('/cart', [CartController::class, 'update']);
    Route::post('/cart/sync', [CartController::class, 'sync']);
    Route::delete('/cart', [CartController::class, 'destroy']);
    
    // Order routes - use order_id (string) not database id
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{page}', [OrderController::class, 'index'])->where('page', '[1-9][0-9]*');
    Route::get('/order/{orderId}', [OrderController::class, 'show']);
    
    // Admin routes
    Route::middleware('admin')->prefix('admin')->group(function () {
        // Orders management
        Route::get('/orders', [AdminOrderController::class, 'index']);
        Route::get('/orders/{page}', [AdminOrderController::class, 'index'])->where('page', '[1-9][0-9]*');
        Route::get('/order/{orderId}', [AdminOrderController::class, 'show']); // Supports both numeric ID and order_id string
        Route::put('/order/{orderId}', [AdminOrderController::class, 'update']);
        Route::delete('/order/{orderId}', [AdminOrderController::class, 'destroy']);
        
        // Products management
        Route::get('/products', [AdminProductController::class, 'index']);
        Route::get('/products/{page}', [AdminProductController::class, 'index'])->where('page', '[1-9][0-9]*');
        Route::post('/products', [AdminProductController::class, 'store']);
        Route::get('/product/{id}', [AdminProductController::class, 'show'])->where('id', '[0-9]+');
        Route::put('/product/{id}', [AdminProductController::class, 'update'])->where('id', '[0-9]+');
        Route::delete('/product/{id}', [AdminProductController::class, 'destroy'])->where('id', '[0-9]+');
        
        // Users management
        Route::get('/users', [AdminUserController::class, 'index']);
        Route::get('/users/{page}', [AdminUserController::class, 'index'])->where('page', '[1-9][0-9]*');
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::get('/user/{id}', [AdminUserController::class, 'show'])->where('id', '[0-9]+');
        Route::put('/user/{id}', [AdminUserController::class, 'update'])->where('id', '[0-9]+');
        Route::delete('/user/{id}', [AdminUserController::class, 'destroy'])->where('id', '[0-9]+');
    });
});
