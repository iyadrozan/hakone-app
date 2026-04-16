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
    });
