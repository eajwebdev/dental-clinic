<?php

use App\Http\Controllers\Public\AvailabilityController;
use App\Http\Controllers\Public\BookingController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ManageBookingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('sitemap.xml', [HomeController::class, 'sitemap'])->name('sitemap');
Route::get('availability', AvailabilityController::class)->middleware('throttle:120,1')->name('availability');
Route::post('bookings', [BookingController::class, 'store'])->middleware('throttle:30,1')->name('bookings.store');

Route::middleware(['signed', 'throttle:60,1'])->group(function () {
    Route::get('booking/{booking:cancel_token}', [ManageBookingController::class, 'show'])->name('booking.manage');
    Route::post('booking/{booking:cancel_token}/cancel', [ManageBookingController::class, 'cancel'])->name('booking.cancel');
    Route::get('booking/{booking:cancel_token}/calendar', [ManageBookingController::class, 'calendar'])->name('booking.calendar');
});

Route::get('admin', fn () => 'Coming soon')->middleware('auth')->name('admin.dashboard');

require __DIR__.'/auth.php';
