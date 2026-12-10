<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MasterController;
use App\Http\Controllers\Admin\ImageController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductAttributeController;

use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('master')->group(function () {
        Route::post('/list', [MasterController::class, 'index']);
        Route::post('/save', [MasterController::class, 'save']);
        Route::post('/remove', [MasterController::class, 'destroy']);
    });
    Route::post('/all-master', [MasterController::class, 'get_all_master']);
    Route::post('/image/upload', [ImageController::class, 'upload']);
    Route::post('/image/delete', [ImageController::class, 'delete']);
    Route::post('/product/save', [ProductController::class, 'save']);
    Route::post('/product/index', [ProductController::class, 'index']);
    Route::post('/product/view', [ProductController::class, 'view']);
    Route::post('/product/attribute', [ProductController::class, 'productAttribute']);
    Route::post('/product/variant/remove', [ProductController::class, 'removeVariant']);
    Route::post('/product-attribite/save', [ProductAttributeController::class, 'save']);
    Route::post('/product-attribite/index', [ProductAttributeController::class, 'index']);
    Route::post('/product-attribite/destroy', [ProductAttributeController::class, 'destroy']);
    Route::post('/product/import', [ProductController::class, 'import']);

    Route::post('/remove', [ProductController::class, 'destroy']);
});
