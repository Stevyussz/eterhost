<?php

use Illuminate\Support\Facades\Route;
use Paymenter\Extensions\Others\PterodactylSso\PterodactylSso;

Route::get('/extensions/pterodactyl-sso/login', [PterodactylSso::class, 'login'])
    ->middleware(['web', 'auth', 'throttle:20,1'])
    ->name('extensions.others.pterodactyl-sso.login');
