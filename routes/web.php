<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\WaClickController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/t/wa', [WaClickController::class, 'store'])
    ->middleware('throttle:30,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class])
    ->name('track.wa');
