<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API de la boutique — préfixe automatique /api
|--------------------------------------------------------------------------
| Routes publiques : lecture du catalogue + login
| Routes protégées (auth:sanctum) : écriture + données clients/commandes
*/

Route::post('/login', [AuthController::class, 'login']);

// --- Catalogue en lecture seule (accessible sans token) ---
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{category}', [CategoryController::class, 'show']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/{product}', [ProductController::class, 'show']);
Route::get('/stats', [StatsController::class, 'index']);

// --- Protégé par token ---
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/categories', [CategoryController::class, 'store']);

    Route::post('/products', [ProductController::class, 'store']);
    Route::match(['put', 'patch'], '/products/{product}', [ProductController::class, 'update']);
    Route::delete('/products/{product}', [ProductController::class, 'destroy']);

    Route::apiResource('customers', CustomerController::class)->only(['index', 'show', 'store']);

    Route::apiResource('orders', OrderController::class)->only(['index', 'show', 'store', 'destroy']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);
});
