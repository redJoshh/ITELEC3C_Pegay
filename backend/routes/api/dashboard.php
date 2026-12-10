<?php

use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\VendorDashboardController;
use App\Http\Middleware\EtagForPolling;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev A. The admin dashboard (A7) and the vendor dashboard (A8, A9).
*/

Route::middleware(['auth:sanctum', 'role:admin'])->group(function () {
    Route::get('admin/dashboard', AdminDashboardController::class)->name('admin.dashboard');
});

// A8 + A9: polled every 15 s by the vendor screens and re-fetched after every vendor action,
// so unchanged responses are a cheap 304 (B12).
Route::middleware(['auth:sanctum', 'role:vendor'])->group(function () {
    Route::get('vendor/dashboard', VendorDashboardController::class)
        ->middleware(EtagForPolling::class)->name('vendor.dashboard');
});
