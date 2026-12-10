<?php

use Illuminate\Support\Facades\Route;

Route::get('/admin/{any?}', function () {
    return view('admin');
})->where('any', '.*');

// Frontend
Route::get('/{any?}', function () {
    return view('frontend');
})->where('any', '.*');
