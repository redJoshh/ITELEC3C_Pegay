<?php

use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\VendorListingController;
use App\Http\Middleware\EtagForPolling;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev B. Posting, browsing and listing detail (B1-B3, B12).
*/

Route::middleware(['auth:sanctum', 'role:charity,recipient', 'verified'])->group(function () {
    Route::get('listings', [ListingController::class, 'index'])->middleware(EtagForPolling::class)->name('listings.index');
});

// Viewing is not claiming: unverified charities and recipients may open a listing
// (and their past claims). Claiming (B4) still requires a verified account.
Route::middleware(['auth:sanctum', 'role:charity,recipient'])->group(function () {
    Route::get('listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->middleware(EtagForPolling::class)->name('listings.show');
});

Route::middleware(['auth:sanctum', 'role:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('listings', [VendorListingController::class, 'store'])->middleware('verified')->name('listings.store');

    // Any vendor may pull their own food, even one whose verification was revoked.
    Route::post('listings/cancel', [VendorListingController::class, 'cancel'])->name('listings.cancel');
});
