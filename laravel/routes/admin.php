<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ShopController;
use App\Http\Controllers\Admin\ShopTypeController;
use App\Http\Controllers\Admin\FeatureController;

// ✅ Admin routes with proper prefix and middleware
Route::prefix('api/admin')
    ->middleware(['auth:sanctum', 'admin'])
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Users
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::delete('/users/{id}', [UserController::class, 'destroy']);

        // ✅ User Shop Assignment endpoints
        Route::post('/users/{id}/assign-shop', [UserController::class, 'assignShop']);
        Route::delete('/users/{id}/remove-shop/{shopId}', [UserController::class, 'removeShop']);
        Route::post('/users/{id}/toggle-shop/{shopId}', [UserController::class, 'toggleShop']);

        // ✅ NEW: Roles endpoint
        Route::get('/roles', [UserController::class, 'roles']);

        // Shops
        Route::get('/shops', [ShopController::class, 'index']);
        Route::post('/shops', [ShopController::class, 'store']);
        Route::get('/shops/{id}', [ShopController::class, 'show']);
        Route::put('/shops/{id}', [ShopController::class, 'update']);
        Route::delete('/shops/{id}', [ShopController::class, 'destroy']);
        Route::post('/shops/{id}/toggle-status', [ShopController::class, 'toggleStatus']);
        
        // Logo routes
        Route::post('/shops/{id}/logo', [ShopController::class, 'uploadLogo']);
        Route::delete('/shops/{id}/logo', [ShopController::class, 'removeLogo']);

        // Shop Types
        Route::get('/shop-types', [ShopTypeController::class, 'index']);
        Route::post('/shop-types', [ShopTypeController::class, 'store']);
        Route::get('/shop-types/{id}', [ShopTypeController::class, 'show']);
        Route::put('/shop-types/{id}', [ShopTypeController::class, 'update']);
        Route::delete('/shop-types/{id}', [ShopTypeController::class, 'destroy']);

        // Features
        Route::get('/features', [FeatureController::class, 'index']);
        Route::post('/features', [FeatureController::class, 'store']);
        Route::get('/features/{id}', [FeatureController::class, 'show']);
        Route::put('/features/{id}', [FeatureController::class, 'update']);
        Route::delete('/features/{id}', [FeatureController::class, 'destroy']);
    });