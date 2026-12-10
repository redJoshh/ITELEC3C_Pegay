<?php

namespace App\Actions\Listings;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a vendor's own listings that are still active or waiting for pickup (B1).
 *
 * Listings of other vendors, closed listings and listings whose pickup window has
 * passed are skipped without an error. Open claims on cancelled listings are cancelled too.
 */
class CancelListings
{
    /**
     * @param  list<int>  $listingIds
     * @return Collection<int, Listing> the listings that were cancelled
     */
    public function handle(VendorProfile $vendor, array $listingIds): Collection
    {
        return DB::transaction(function () use ($vendor, $listingIds): Collection {
            $listings = $vendor->listings()
                ->whereKey($listingIds)
                ->whereIn('listing_status', [ListingStatus::Priority, ListingStatus::Public , ListingStatus::Claimed])
                ->where('pickup_end', '>', now())
                ->lockForUpdate()
                ->get();

            if ($listings->isEmpty()) {
                return $listings;
            }

            $now = now();

            Listing::whereKey($listings->modelKeys())->update([
                'listing_status' => ListingStatus::Cancelled,
                'cancelled_at' => $now,
            ]);

            Claim::whereIn('listing_id', $listings->modelKeys())
                ->whereIn('status', ClaimStatus::open())
                ->update([
                    'status' => ClaimStatus::Cancelled,
                    'cancelled_at' => $now,
                    'hold_expires_at' => null,
                ]);

            return $listings->each->refresh();
        });
    }
}
