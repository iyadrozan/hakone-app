<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/owner-requests', [Admin\OwnerRequestController::class, 'index'])->name('owner-requests.index');
        Route::post('/owner-requests/{ownerRequest}/contact', [Admin\OwnerRequestController::class, 'contact'])->name('owner-requests.contact');
        Route::post('/owner-requests/{ownerRequest}/approve', [Admin\OwnerRequestController::class, 'approve'])->name('owner-requests.approve');
        Route::post('/owner-requests/{ownerRequest}/reject', [Admin\OwnerRequestController::class, 'reject'])->name('owner-requests.reject');

        Route::resource('users', Admin\UserController::class)->except(['show']);
    });
