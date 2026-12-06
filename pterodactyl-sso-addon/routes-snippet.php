<?php

/*
|--------------------------------------------------------------------------
| Add this route inside /var/www/pterodactyl/routes/auth.php
| (inside the existing 'auth' prefix group or directly at bottom of file)
|--------------------------------------------------------------------------
*/

use Illuminate\Support\Facades\Route;
use Pterodactyl\Http\Controllers\Auth\EterHostSsoController;

Route::get('/auth/eterhost-sso', [EterHostSsoController::class, 'handle'])
    ->middleware(['web', 'throttle:30,1'])
    ->name('auth.eterhost-sso');
