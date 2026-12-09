<?php

use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\VendorListingController;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev B. Posting, browsing and listing detail (B1-B3, B12).
*/

Route::middleware(['auth:sanctum', 'role:charity,recipient', 'verified'])->group(function () {
    Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
});

Route::middleware(['auth:sanctum', 'role:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('listings', [VendorListingController::class, 'store'])->middleware('verified')->name('listings.store');

    // Any vendor may pull their own food, even one whose verification was revoked.
    Route::post('listings/cancel', [VendorListingController::class, 'cancel'])->name('listings.cancel');
});
