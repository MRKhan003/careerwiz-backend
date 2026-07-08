<?php

use Illuminate\Support\Facades\Route;

// Public routes that don't require session validation
Route::get('/login', function () {
    return view('welcome');
});

Route::get('/signup', function () {
    return view('welcome');
});

Route::get('/forgot-password', function () {
    return view('welcome');
});

Route::get('/reset-password', function () {
    return view('welcome');
});

// Catch-all route for frontend SPA - only matches non-API routes and excludes auth pages
Route::get('/{any}', function () {
    return view('welcome');
})->where('any', '^(?!api|login|signup|forgot-password|reset-password).*$')->middleware('session.validate');
