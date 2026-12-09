<?php

use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\VendorClaimController;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev B. Claiming, pickup code, cancel and My Claims (B4-B6, B11).
*/

// B4: claiming needs a verified, active charity or recipient account.
Route::middleware(['auth:sanctum', 'role:charity,recipient', 'verified'])->group(function () {
    Route::post('listings/{listing}/claim', [ClaimController::class, 'store'])->whereNumber('listing')->name('claims.store');
});

Route::middleware(['auth:sanctum', 'role:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('claims/{claim}/accept', [VendorClaimController::class, 'accept'])
        ->whereNumber('claim')->middleware('verified')->name('claims.accept');

    // Like cancelling a listing, any vendor may turn a claim away, even one whose verification was revoked.
    Route::post('claims/{claim}/decline', [VendorClaimController::class, 'decline'])
        ->whereNumber('claim')->name('claims.decline');
});
