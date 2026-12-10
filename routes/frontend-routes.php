<?php

use Illuminate\Support\Facades\Route;

/*
| JL Industry public frontend at http://127.0.0.1:8000
|
| Add this catch-all LAST in routes/web.php, after all existing admin,
| authentication, and other specific web routes. This lets Laravel continue
| matching /admin and other existing routes before serving the frontend.
*/

Route::view('/{any?}', 'frontend')->where('any', '.*');
