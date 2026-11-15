<?php
use App\Http\Controllers\{AuthController, BorrowingRecordController};
use Illuminate\Support\Facades\Route;
Route::middleware('guest')->group(function () {
    Route::get('/',[AuthController::class,'create'])->name('login');
    Route::post('/login',[AuthController::class,'store'])->middleware('throttle:6,1')->name('login.store');
});
Route::middleware('auth')->group(function () {
    Route::post('/logout',[AuthController::class,'destroy'])->name('logout');
    Route::get('/dashboard',[BorrowingRecordController::class,'index'])->name('dashboard');
    Route::post('/requests',[BorrowingRecordController::class,'store'])->name('requests.store');
    Route::get('/requests/{record}/edit',[BorrowingRecordController::class,'edit'])->whereNumber('record')->name('requests.edit');
    Route::put('/requests/{record}',[BorrowingRecordController::class,'update'])->whereNumber('record')->name('requests.update');
    Route::get('/requests/{record}/delete',[BorrowingRecordController::class,'confirmDelete'])->whereNumber('record')->name('requests.delete');
    Route::delete('/requests/{record}',[BorrowingRecordController::class,'destroy'])->whereNumber('record')->name('requests.destroy');
    Route::get('/requests/{record}/review',[BorrowingRecordController::class,'review'])->whereNumber('record')->name('requests.review');
    Route::post('/requests/{record}/process',[BorrowingRecordController::class,'process'])->whereNumber('record')->name('requests.process');
});
