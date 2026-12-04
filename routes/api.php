<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\FeedController;
use App\Http\Middleware\RequireApiToken;
Route::get('/health', fn () => response()->json(['status' => 'ok']));
Route::middleware(RequireApiToken::class)->group(function () {
    Route::get('/products', [InventoryController::class, 'index']);
    Route::post('/products', [InventoryController::class, 'store']);
    Route::post('/orders', [InventoryController::class, 'order']);
    Route::get('/feeds/{format}', FeedController::class);
});
Route::post('/webhooks/orders', [InventoryController::class, 'webhook']);
