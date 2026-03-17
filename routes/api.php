<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
// Import Controller
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Route untuk Kategori
Route::apiResource('/categories', CategoryController::class);

// Route untuk Produk
Route::apiResource('/products', ProductController::class);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});