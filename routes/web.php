<?php

use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'goods-receipt');

Route::get('/products', [ProductController::class, 'index']);
Route::post('/products', [ProductController::class, 'store']);
Route::get('/products/{id}', [ProductController::class, 'show'])->where('id', '[0-9]{1,18}');
Route::get('/products/{id}/ledger', [ProductController::class, 'ledger'])->where('id', '[0-9]{1,18}');
Route::put('/products/{id}', [ProductController::class, 'update'])->where('id', '[0-9]{1,18}');
Route::delete('/products/{id}', [ProductController::class, 'destroy'])->where('id', '[0-9]{1,18}');

Route::get('/receipts', [GoodsReceiptController::class, 'index']);
Route::post('/receipts', [GoodsReceiptController::class, 'store']);
Route::post('/receipts/{id}/void', [GoodsReceiptController::class, 'void'])->where('id', '[0-9]{1,18}');
