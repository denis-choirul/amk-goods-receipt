<?php

use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'goods-receipt');

Route::get('/products', [ProductController::class, 'index']);
Route::get('/receipts', [GoodsReceiptController::class, 'index']);
Route::post('/receipts', [GoodsReceiptController::class, 'store']);
Route::post('/receipts/{id}/void', [GoodsReceiptController::class, 'void'])->where('id', '[0-9]{1,18}');
