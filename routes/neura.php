<?php

use App\Http\Controllers\Neura\BridgeController;
use App\Http\Middleware\NeuraShopToken;
use Illuminate\Support\Facades\Route;

Route::get('/health', [BridgeController::class, 'health']);

Route::middleware(NeuraShopToken::class)->group(function () {
    Route::get('/products', [BridgeController::class, 'products']);
    Route::get('/products/{id}', [BridgeController::class, 'product']);
    Route::get('/categories', [BridgeController::class, 'categories']);
    Route::get('/inventory', [BridgeController::class, 'inventory']);
    Route::get('/orders', [BridgeController::class, 'orders']);
    Route::get('/orders/{id}', [BridgeController::class, 'order']);
    Route::get('/customers/{id}', [BridgeController::class, 'customer']);
    Route::get('/policies', [BridgeController::class, 'policies']);
});
