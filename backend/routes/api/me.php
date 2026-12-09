<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Me\AccountController;
use App\Http\Controllers\Api\Me\NotificationPreferenceController;
use App\Http\Controllers\Api\Me\OrganizationController;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev A. The signed-in user's own account, profile and settings (A2, A10-A12).
| Pending (unverified) users may edit their own details, so `verified` is not required here.
*/

Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', [AuthController::class, 'me'])->name('me.show');

    // A11: account and notification settings.
    Route::patch('me', [AccountController::class, 'update'])->name('me.update');
    Route::get('me/notifications', [NotificationPreferenceController::class, 'index'])->name('me.notifications.index');
    Route::put('me/notifications', [NotificationPreferenceController::class, 'update'])->name('me.notifications.update');

    Route::middleware('role:charity')->prefix('me/charity')->name('me.charity.')->group(function () {
        Route::put('organization', [OrganizationController::class, 'updateCharity'])->name('organization');
        Route::put('contact', [AccountController::class, 'updateContact'])->name('contact');
    });

    Route::middleware('role:vendor')->prefix('me/vendor')->name('me.vendor.')->group(function () {
        Route::put('business', [OrganizationController::class, 'updateVendor'])->name('business');
        Route::put('contact', [AccountController::class, 'updateContact'])->name('contact');
    });
});
