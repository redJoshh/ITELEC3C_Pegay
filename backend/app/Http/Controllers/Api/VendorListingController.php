<?php

namespace App\Http\Controllers\Api;

use App\Actions\Claims\AutoClaimListing;
use App\Actions\Listings\CancelListings;
use App\Actions\Listings\PostListing;
use App\Http\Controllers\Api\Concerns\RespondsWithVendorDashboard;
use App\Http\Controllers\Controller;
use App\Http\Requests\CancelListingsRequest;
use App\Http\Requests\StoreListingRequest;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class VendorListingController extends Controller
{
    use RespondsWithVendorDashboard;

    /**
     * B1: a verified vendor posts surplus food. Answers 201 with the vendor dashboard.
     */
    public function store(StoreListingRequest $request, PostListing $postListing, AutoClaimListing $autoClaimListing): JsonResponse
    {
        $vendor = $request->user()->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors can post listings.'], 403);
        }

        $listing = $postListing->handle($vendor, $request->validated(), $request->file('photo'));

        $this->autoClaimForStandingPartner($listing, $autoClaimListing);

        return $this->vendorDashboard($request, $vendor, 201);
    }

    /**
     * B1: a vendor cancels some of their active or for-pickup listings. Answers with the vendor dashboard.
     */
    public function cancel(CancelListingsRequest $request, CancelListings $cancelListings): JsonResponse
    {
        $vendor = $request->user()->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors can cancel listings.'], 403);
        }

        $cancelListings->handle($vendor, array_map('intval', $request->validated('listing_ids')));

        return $this->vendorDashboard($request, $vendor);
    }

    /**
     * B9: give the new listing to the first partner whose standing pickup matches.
     * The listing is already posted, so a failure here is logged and the every-minute
     * sweep (pegay:auto-claim-standing) tries again; it never fails the post.
     */
    private function autoClaimForStandingPartner(Listing $listing, AutoClaimListing $autoClaimListing): void
    {
        try {
            if ($autoClaimListing->handle($listing)) {
                $listing->refresh();
            }
        } catch (Throwable $exception) {
            Log::warning('B9 auto-claim on post failed', ['listing_id' => $listing->id, 'error' => $exception->getMessage()]);
        }
    }
}
