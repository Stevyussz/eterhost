<?php

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Paymenter\Extensions\Gateways\MidtransCoreQris\MidtransCoreQris;

Route::post('/extensions/midtrans-core-qris/webhook', [MidtransCoreQris::class, 'webhook'])
    ->withoutMiddleware([PreventRequestForgery::class])
    ->name('extensions.gateways.midtrans-core-qris.webhook');

Route::get('/extensions/midtrans-core-qris/status/{invoice}', [MidtransCoreQris::class, 'status'])
    ->where('invoice', '.*')
    ->middleware(['web', 'auth', 'can:view,invoice'])
    ->name('extensions.gateways.midtrans-core-qris.status');
