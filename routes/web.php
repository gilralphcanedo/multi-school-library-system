<?php

use App\Http\Controllers\ReservationController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('dashboard', '/reservations')->name('dashboard');
    Route::inertia('organizations', 'organizations')->name('organizations');

    Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
    Route::post('reservations', [ReservationController::class, 'store'])->name('reservations.store');
    Route::patch('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::patch('reservations/{reservation}/approve', [ReservationController::class, 'approve'])->name('reservations.approve');
    Route::patch('reservations/{reservation}/allocate', [ReservationController::class, 'allocate'])->name('reservations.allocate');
    Route::patch('reservations/{reservation}/reject', [ReservationController::class, 'reject'])->name('reservations.reject');
    Route::patch('reservations/{reservation}/fulfill', [ReservationController::class, 'fulfill'])->name('reservations.fulfill');
    Route::patch('reservations/{reservation}/expire', [ReservationController::class, 'expire'])->name('reservations.expire');
    Route::patch('reservations/{reservation}/return-copy', [ReservationController::class, 'returnCopy'])->name('reservations.return-copy');
});

require __DIR__.'/settings.php';
