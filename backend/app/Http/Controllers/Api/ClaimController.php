<?php

namespace App\Http\Controllers\Api;

use App\Actions\Claims\ClaimListing;
use App\Actions\Claims\VerifyPickupCode;
use App\Actions\Listings\ListingViewer;
use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClaimController extends Controller
{
    /**
     * B4: a verified charity or recipient claims a listing.
     * Returns the listing from the claimer's view; the pickup code is never included.
     */
    public function store(Request $request, Listing $listing, ClaimListing $claimListing): JsonResponse
    {
        $claim = $claimListing->handle($request->user(), $listing);

        $listing = $claim->listing->loadMissing('vendor');
        $claim->load('user:id,full_name');

        return (new ListingResource($listing, ListingViewer::for($request->user()), $claim))
            ->additional(['server_time' => now()])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * B5: the claimer submits the 4-digit code the vendor told them.
     * Returns the listing from the claimer's view; the pickup code is never included.
     */
    public function verifyCode(Request $request, Listing $listing, VerifyPickupCode $verifyPickupCode): JsonResponse
    {
        $validated = $request->validate([
            'pickup_code' => ['required', 'digits:4'],
        ]);

        $claim = $verifyPickupCode->handle($request->user(), $listing, (string) $validated['pickup_code']);

        $listing = $claim->listing->loadMissing('vendor');
        $claim->load('user:id,full_name');

        return (new ListingResource($listing, ListingViewer::for($request->user()), $claim))
            ->additional(['server_time' => now()])
            ->response();
    }
}
