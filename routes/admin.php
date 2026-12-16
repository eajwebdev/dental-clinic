<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SalesController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // Staff and admins
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('calendar', CalendarController::class)->name('calendar');
    Route::get('daily-schedule', [BookingController::class, 'daily'])->name('daily');

    Route::get('service-options', [BookingController::class, 'services'])->name('service-options');

    Route::controller(BookingController::class)->prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('export', 'export')->name('export');
        Route::get('{booking}', 'show')->name('show');
        Route::get('{booking}/slip', 'slip')->name('slip');
        Route::patch('{booking}/status', 'status')->name('status');
        Route::patch('{booking}/reschedule', 'reschedule')->name('reschedule');
        Route::patch('{booking}/notes', 'notes')->name('notes');
    });

    Route::post('bookings/{booking}/payments', [PaymentController::class, 'store'])->name('payments.store');

    Route::resource('patients', PatientController::class)->only(['index', 'show', 'update']);

    Route::get('clock', [AttendanceController::class, 'clock'])->name('clock');
    Route::post('clock', [AttendanceController::class, 'punch'])->middleware('throttle:30,1')->name('clock.punch');

    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('inventory/{item}/stock', [InventoryController::class, 'stock'])->name('inventory.stock');

    // Admins only
    Route::middleware('can:manage-clinic')->group(function () {
        Route::get('sales', SalesController::class)->name('sales');
        Route::patch('payments/{payment}/void', [PaymentController::class, 'void'])->name('payments.void');
        Route::get('schedule', [ScheduleController::class, 'index'])->name('schedule');
        Route::put('schedule/weekly', [ScheduleController::class, 'saveWeek'])->name('schedule.weekly');
        Route::post('schedule/dates', [ScheduleController::class, 'saveDates'])->name('schedule.dates');
        Route::delete('schedule/dates', [ScheduleController::class, 'resetDates'])->name('schedule.reset');
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('activity', ActivityController::class)->name('activity');

        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::patch('attendance/{log}/void', [AttendanceController::class, 'void'])->name('attendance.void');
        Route::get('attendance/{log}/photo', [AttendanceController::class, 'photo'])->name('attendance.photo');
        Route::resource('employees', EmployeeController::class)->only(['index', 'store', 'update']);
        Route::put('employees/{employee}/face', [EmployeeController::class, 'enroll'])->name('employees.face');
        Route::delete('employees/{employee}/face', [EmployeeController::class, 'forget'])->name('employees.forget');
        Route::get('employees/{employee}/photo', [EmployeeController::class, 'photo'])->name('employees.photo');
        Route::resource('expenses', ExpenseController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('expenses/{expense}/receipt', [ExpenseController::class, 'receipt'])->name('expenses.receipt');
        Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
        Route::put('inventory/{item}', [InventoryController::class, 'update'])->name('inventory.update');
        Route::resource('doctors', DoctorController::class)->only(['index', 'store', 'update']);
        Route::resource('services', ServiceController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('gallery', GalleryController::class)->only(['index', 'store', 'destroy'])->parameters(['gallery' => 'image']);
        Route::resource('users', UserController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});
