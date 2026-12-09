<?php

/*
| Owner: Dev B. Vendor-charity links and pickup settings (B7, B8).
*/

use App\Http\Controllers\Api\PartnerController;
use App\Http\Controllers\Api\VendorPartnerController;
use App\Http\Middleware\EtagForPolling;
use Illuminate\Support\Facades\Route;

// B7: the charity's side. Asking for a new partner needs a verified account; viewing and
// unlinking do not (letting go, like cancelling a claim).
Route::middleware(['auth:sanctum', 'role:charity'])->group(function () {
    Route::get('partners', [PartnerController::class, 'index'])->middleware(EtagForPolling::class)->name('partners.index');
    // B8: standing or manual pickup per linked vendor (the Charity Settings linked-vendors tab).
    Route::get('partners/pickup-settings', [PartnerController::class, 'pickupSettings'])->middleware(EtagForPolling::class)->name('partners.pickup-settings');
    Route::put('partners/pickup-settings', [PartnerController::class, 'updatePickupSettings'])->name('partners.pickup-settings.update');
    Route::post('partners/{vendor}', [PartnerController::class, 'store'])
        ->whereNumber('vendor')->middleware('verified')->name('partners.store');
    Route::delete('partners/{vendor}', [PartnerController::class, 'destroy'])
        ->whereNumber('vendor')->name('partners.destroy');
});

// B7: the vendor's side. Adding partners needs a verified vendor; declining, unlinking and
// reordering do not.
Route::middleware(['auth:sanctum', 'role:vendor'])->prefix('vendor')->name('vendor.')->group(function () {
    Route::get('partners', [VendorPartnerController::class, 'index'])->middleware(EtagForPolling::class)->name('partners.index');
    Route::post('partners/{charity}', [VendorPartnerController::class, 'store'])
        ->whereNumber('charity')->middleware('verified')->name('partners.store');
    Route::post('partners/{charity}/approve', [VendorPartnerController::class, 'approve'])
        ->whereNumber('charity')->middleware('verified')->name('partners.approve');
    Route::post('partners/{charity}/decline', [VendorPartnerController::class, 'decline'])
        ->whereNumber('charity')->name('partners.decline');
    Route::delete('partners/{charity}', [VendorPartnerController::class, 'destroy'])
        ->whereNumber('charity')->name('partners.destroy');
    Route::post('partners/{charity}/move-up', [VendorPartnerController::class, 'moveUp'])
        ->whereNumber('charity')->name('partners.move-up');
});
