<?php

use Illuminate\Support\Facades\Route;

if (file_exists(__DIR__.'/auth.php')) {
    require __DIR__.'/auth.php';
}

Route::redirect('/', '/login')->name('home');

require __DIR__.'/owner.php';
require __DIR__.'/renter.php';
