<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The Vue SPA owns every non-API URL in production — public_html/.htaccess
| only forwards /api, /sanctum and /up to Laravel, so nothing here is hit
| by a browser. Route::redirect() is used instead of a closure so that
| `php artisan route:cache` can serialize this file.
|
*/

Route::view('/', 'welcome');
