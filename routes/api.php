<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryController;
Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::get('/products', [InventoryController::class, 'index']);
Route::post('/products', [InventoryController::class, 'store']);
Route::post('/orders', [InventoryController::class, 'order']);
Route::post('/webhooks/orders', [InventoryController::class, 'webhook']);
