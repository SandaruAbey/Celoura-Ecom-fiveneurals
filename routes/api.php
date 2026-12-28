<?php

use App\Http\Controllers\McpServerController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// In routes/api.php
Route::post('/payment/notify', [WelcomeController::class, 'paymentNotify'])->name('payment.notify');

// Standard Read-Only Model Context Protocol (MCP) JSON-RPC 2.0 endpoint for external LLMs.
Route::post('/mcp', [McpServerController::class, 'handle'])->name('api.mcp');