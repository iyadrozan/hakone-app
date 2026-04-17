<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

if (file_exists(__DIR__.'/auth.php')) {
    require __DIR__.'/auth.php';
}

Route::redirect('/', '/login')->name('home');
Route::post('webhook/midtrans', [WebhookController::class, 'midtrans'])->name('webhook.midtrans');

require __DIR__.'/owner.php';
require __DIR__.'/renter.php';
if (file_exists(__DIR__.'/admin.php')) {
    require __DIR__.'/admin.php';
}
