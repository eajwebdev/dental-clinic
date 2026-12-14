<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => 'Coming soon')->name('home');
Route::get('admin', fn () => 'Coming soon')->middleware('auth')->name('admin.dashboard');

require __DIR__.'/auth.php';
