<?php

use App\Http\Controllers\Api\HomeController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\OrderController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
// Public authentication APIs
Route::prefix('auth')->group(function () {

    Route::post('/signup', [AuthController::class, 'signup'])
        ->middleware('throttle:5,1');

    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])
        ->middleware('throttle:5,1');

    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])
        ->middleware('throttle:3,1');

    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1');
});
Route::prefix('cart')->group(function () {

    Route::post('/', [CartController::class, 'index']);

    Route::post('/add', [CartController::class, 'add']);


    Route::post('/remove', [CartController::class, 'remove']);

    Route::post('/clear', [CartController::class, 'clear']);
});
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
});
Route::post('/home', [HomeController::class, 'index']);
Route::post('/product/filter', [ProductController::class, 'getProductsByFilter']);
Route::post('/product/variant', [ProductController::class, 'getProductVariantsByFilter']);
Route::post('/product/detail', [ProductController::class, 'getProductDetails']);
Route::post('/similar-product', [ProductController::class, 'getSimilarProducts']);
