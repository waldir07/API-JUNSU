<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SalesController;
use App\Models\Product;

Route::get('/hola', function () {
    return response()->json([
        'mensaje' => 'Hola Waldir, tu API funciona 🎉'
    ]);
});

Route::get('/stocks', [StockController::class, 'index']);
Route::post('/stock/entry', [StockController::class, 'entry']);


Route::get('/locations', [LocationController::class, 'index']);

Route::get('/products', [ProductController::class, 'index']);

Route::post('/stock/transfer', [StockController::class, 'transfer']);

Route::post('/stock/transform', [StockController::class, 'transform']);

Route::post('/sales', [SalesController::class, 'store']);
Route::get('/sales', [SalesController::class, 'index']);

Route::post('/sales/multiple', [SalesController::class, 'storeMultiple']);





