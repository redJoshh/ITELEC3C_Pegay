<?php

use App\Http\Controllers\Api\Admin\UserAccountController;
use App\Http\Controllers\Api\Admin\UserVerificationController;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev A. Admin verification queues, account activation, dashboard (A5-A7).
*/

Route::middleware(['auth:sanctum', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    // A5: verification queues.
    Route::get('users', [UserVerificationController::class, 'index'])->name('users.index');
    Route::post('users/{user}/approve', [UserVerificationController::class, 'approve'])
        ->whereNumber('user')->name('users.approve');
    Route::post('users/{user}/reject', [UserVerificationController::class, 'reject'])
        ->whereNumber('user')->name('users.reject');
    Route::get('users/{user}/documents/{type}', [UserVerificationController::class, 'document'])
        ->whereNumber('user')->whereIn('type', ['id', 'permit'])->name('users.documents.show');

    // A6: activate and deactivate accounts.
    Route::post('users/{user}/deactivate', [UserAccountController::class, 'deactivate'])
        ->whereNumber('user')->name('users.deactivate');
    Route::post('users/{user}/activate', [UserAccountController::class, 'activate'])
        ->whereNumber('user')->name('users.activate');
});
