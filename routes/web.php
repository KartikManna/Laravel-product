<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('products.dashboard', [
        'defaultAppKey' => (string) config('services.api.app_key', ''),
    ]);
})->name('home');

Route::get('/products-dashboard', function () {
    return view('products.dashboard', [
        'defaultAppKey' => (string) config('services.api.app_key', ''),
    ]);
})->name('products.dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
