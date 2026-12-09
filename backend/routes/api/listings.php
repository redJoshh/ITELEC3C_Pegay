<?php

use App\Http\Controllers\Api\VendorListingController;
use Illuminate\Support\Facades\Route;

/*
| Owner: Dev B. Posting, browsing and listing detail (B1-B3, B12).
*/

Route::middleware(['auth:sanctum', 'role:vendor', 'verified'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::post('listings', [VendorListingController::class, 'store'])->name('listings.store');
});
