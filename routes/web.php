<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BorrowingRecordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAccountReady;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
});

// auth.session menamatkan sesi peranti lain apabila password ditukar.
Route::middleware(['auth', 'auth.session', EnsureAccountReady::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::controller(BorrowingRecordController::class)->prefix('requests')->name('requests.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');

        Route::whereNumber('record')->group(function () {
            Route::get('/{record}', 'show')->name('show');
            Route::get('/{record}/edit', 'edit')->name('edit');
            Route::put('/{record}', 'update')->name('update');
            Route::get('/{record}/delete', 'confirmDelete')->name('delete');
            Route::delete('/{record}', 'destroy')->name('destroy');
            Route::post('/{record}/cancel', 'cancel')->name('cancel');
            // Admin sahaja
            Route::get('/{record}/review', 'review')->name('review');
            Route::post('/{record}/process', 'process')->name('process');
            Route::post('/{record}/collect', 'collect')->name('collect');
            Route::post('/{record}/return', 'returned')->name('return');
        });
    });

    Route::get('/equipment/{equipment}/availability', [EquipmentController::class, 'availability'])->whereNumber('equipment')->name('equipment.availability');
    Route::resource('equipment', EquipmentController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->whereNumber('equipment');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::get('/notifications/{notification}', [NotificationController::class, 'open'])->whereUuid('notification')->name('notifications.open');

    Route::middleware('can:manage,'.User::class)->group(function () {
        Route::resource('users', UserController::class)->except('show')->whereNumber('user');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->whereNumber('user')->name('users.reset-password');
    });
});
