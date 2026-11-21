<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'systemStatus' => [
            'laravelVersion' => app()->version(),
            'phpVersion' => PHP_VERSION,
            'inertiaVersion' => 'Vue 3 + Inertia',
            'dbConnection' => config('database.default'),
        ],
    ]);
});

Route::get('/login', function () {
    return Inertia::render('Welcome', [
        'systemStatus' => [
            'laravelVersion' => app()->version(),
            'phpVersion' => PHP_VERSION,
            'inertiaVersion' => 'Vue 3 + Inertia',
            'dbConnection' => config('database.default'),
        ],
    ]);
})->name('login');
