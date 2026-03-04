<?php

use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->group(function () {

    Route::get('low-stock', [ProductController::class, 'lowStock']);

    Route::get('/', [ProductController::class, 'index']);
    Route::post('/', [ProductController::class, 'store']);
    Route::get('{id}', [ProductController::class, 'show']);
    Route::put('{id}', [ProductController::class, 'update']);
    Route::delete('{id}', [ProductController::class, 'destroy']);

    Route::post('{id}/stock', [ProductController::class, 'adjustStock'])
        ->middleware('throttle:stock-adjustment');
});
