<?php

use App\Http\Controllers\Owner;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function (): void {
        Route::get('/dashboard', [Owner\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('properties', Owner\PropertyController::class);
        Route::resource('properties.units', Owner\UnitController::class)->except(['show']);
        Route::resource('properties.renters', Owner\RenterController::class)->except(['destroy']);
        Route::post('properties/{property}/renters/{renter}/checkout', [Owner\RenterController::class, 'checkout'])
            ->name('properties.renters.checkout');
        Route::resource('properties.transactions', Owner\TransactionController::class)
            ->only(['index', 'create', 'store']);
    });
