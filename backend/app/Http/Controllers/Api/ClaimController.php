<?php

namespace App\Http\Controllers\Api;

use App\Actions\Claims\CancelClaim;
use App\Actions\Claims\ClaimListing;
use App\Actions\Claims\ListMyClaims;
use App\Actions\Claims\VerifyPickupCode;
use App\Actions\Listings\ListingViewer;
use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Models\Claim;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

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

    /**
     * B6: the claimer cancels a claim they still hold. The listing reopens at the right stage.
     * Returns the reopened listing from the claimer's view; nobody holds it now, so `claim` is null.
     */
    public function cancel(Request $request, Listing $listing, CancelClaim $cancelClaim): JsonResponse
    {
        $claim = $cancelClaim->handle($request->user(), $listing);

        $listing = $claim->listing->loadMissing('vendor');

        return (new ListingResource($listing, ListingViewer::for($request->user())))
            ->additional(['server_time' => now()])
            ->response();
    }

    /**
     * B6: My pickups. `waiting` and `picked_up` are the two groups (API_CONTRACT.md);
     * `data` is both lists together (waiting first), because the frontend's http() helper
     * unwraps `data` and MyClaims.jsx splits one array by phase itself.
     */
    public function index(Request $request, ListMyClaims $listMyClaims): JsonResponse
    {
        $viewer = ListingViewer::for($request->user());
        $groups = $listMyClaims->handle($request->user());

        $toListings = fn (Collection $claims): array => $claims
            ->map(fn (Claim $claim): array => (new ListingResource($claim->listing, $viewer, $claim))->resolve($request))
            ->all();

        $waiting = $toListings($groups['waiting']);
        $pickedUp = $toListings($groups['picked_up']);

        return response()->json([
            'data' => [...$waiting, ...$pickedUp],
            'waiting' => $waiting,
            'picked_up' => $pickedUp,
            'server_time' => now(),
        ]);
    }
}
