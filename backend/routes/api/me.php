<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Me\AccountController;
use App\Http\Controllers\Api\Me\NotificationPreferenceController;
use App\Http\Controllers\Api\Me\OrganizationController;
use App\Http\Controllers\Api\Me\ProfileSummaryController;
use App\Http\Controllers\Api\Me\SettingsController;
use App\Http\Middleware\EtagForPolling;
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

    // A10: polled every 60 s by Profile.jsx, so unchanged responses are a cheap 304 (B12).
    Route::get('me/profile-summary', ProfileSummaryController::class)
        ->middleware(['role:charity,recipient', EtagForPolling::class])->name('me.profile-summary');

    // A12: admins are deactivated by another admin (A6), never by themselves.
    Route::post('me/deactivate', [AccountController::class, 'deactivate'])
        ->middleware('role:charity,recipient,vendor')->name('me.deactivate');

    Route::get('me/charity-settings', [SettingsController::class, 'charity'])->middleware('role:charity')->name('me.charity-settings');
    Route::get('me/vendor-settings', [SettingsController::class, 'vendor'])->middleware('role:vendor')->name('me.vendor-settings');

    Route::middleware('role:charity')->prefix('me/charity')->name('me.charity.')->group(function () {
        Route::put('organization', [OrganizationController::class, 'updateCharity'])->name('organization');
        Route::put('contact', [AccountController::class, 'updateContact'])->name('contact');
    });

    Route::middleware('role:vendor')->prefix('me/vendor')->name('me.vendor.')->group(function () {
        Route::put('business', [OrganizationController::class, 'updateVendor'])->name('business');
        Route::put('contact', [AccountController::class, 'updateContact'])->name('contact');
    });
});
