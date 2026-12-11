<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\WaClickController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/t/wa', [WaClickController::class, 'store'])
    ->middleware('throttle:30,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class])
    ->name('track.wa');

Route::post('/t/v', [VisitController::class, 'store'])
    ->middleware('throttle:120,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class])
    ->name('track.visit');

// Konversi offline Google Ads (link rahasia, diambil Google Ads tiap hari)
Route::get('/gads/{token}/konversi.csv', \App\Http\Controllers\GoogleAdsFeedController::class)
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->name('gads.feed');

Route::get('/kebijakan-privasi', fn () => view('site.privacy', ['site' => new \App\Support\Site(\App\Models\Setting::all_())]))->name('privacy');
