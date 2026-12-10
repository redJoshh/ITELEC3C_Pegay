<?php

use App\Http\Controllers\Api\ClaimController;
use App\Http\Controllers\Api\FollowController;
use App\Http\Controllers\Api\VendorClaimController;
use App\Http\Middleware\EtagForPolling;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev B. Claiming, pickup code, cancel and My Claims (B4-B6, B11), and saved vendors.
*/

// B4: claiming needs a verified, active charity or recipient account.
Route::middleware(['auth:sanctum', 'role:charity,recipient', 'verified'])->group(function () {
    Route::post('listings/{listing}/claim', [ClaimController::class, 'store'])->whereNumber('listing')->name('claims.store');
});

// B5: the claimer finishes a pickup they already hold, so verification is not rechecked
// (like decline). The action itself blocks after 5 wrong codes; the throttle slows guessing across listings.
Route::middleware(['auth:sanctum', 'role:charity,recipient', 'throttle:10,1'])->group(function () {
    Route::post('listings/{listing}/verify-code', [ClaimController::class, 'verifyCode'])->whereNumber('listing')->name('claims.verify-code');
});

// B6: cancel a held claim and list My pickups. Like decline and verify-code, this only lets go of
// or reads what the user already holds, so verification is not rechecked.
Route::middleware(['auth:sanctum', 'role:charity,recipient'])->group(function () {
    Route::post('listings/{listing}/cancel', [ClaimController::class, 'cancel'])->whereNumber('listing')->name('claims.cancel');
    Route::get('my-claims', [ClaimController::class, 'index'])->middleware(EtagForPolling::class)->name('claims.index');
});

// Saved vendors (follows.jsx): the Saved page polls GET /follows every 15 s. Saving a vendor
// reserves nothing, so verification is not required.
Route::middleware(['auth:sanctum', 'role:charity,recipient'])->group(function () {
    Route::get('follows', [FollowController::class, 'index'])->middleware(EtagForPolling::class)->name('follows.index');
    Route::post('vendors/{vendor}/follow', [FollowController::class, 'toggle'])->whereNumber('vendor')->name('follows.toggle');
});

Route::middleware(['auth:sanctum', 'role:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('claims/{claim}/accept', [VendorClaimController::class, 'accept'])
        ->whereNumber('claim')->middleware('verified')->name('claims.accept');

    // Like cancelling a listing, any vendor may turn a claim away, even one whose verification was revoked.
    Route::post('claims/{claim}/decline', [VendorClaimController::class, 'decline'])
        ->whereNumber('claim')->name('claims.decline');

    // B5: the vendor confirms the handover in person; no code needed.
    Route::post('claims/{claim}/confirm-pickup', [VendorClaimController::class, 'confirmPickup'])
        ->whereNumber('claim')->name('claims.confirm-pickup');

    // B11: excuse a missed pickup so it is not a strike. Like decline, verification is not rechecked.
    Route::post('claims/{claim}/excuse', [VendorClaimController::class, 'excuse'])
        ->whereNumber('claim')->name('claims.excuse');
});
