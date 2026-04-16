<?php

use App\Http\Controllers\Renter\DashboardController;
use App\Http\Controllers\Renter\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'renter'])
    ->prefix('renter')
    ->name('renter.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/{id}', [PaymentController::class, 'show'])->name('payments.show');
    });
