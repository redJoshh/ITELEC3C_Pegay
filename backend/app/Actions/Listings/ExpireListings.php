<?php

namespace App\Actions\Listings;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;

/**
 * B10: marks listings whose pickup window has ended as `expired` ("Nobody came")
 * (command pegay:expire-listings, every minute).
 *
 * - `priority` / `public` listings nobody claimed expire at `pickup_end`.
 * - `claimed` listings expire here only once no claim holds them any more. Held ones are
 *   closed by ExpireClaimHolds (which waits out the no-show grace for accepted claims).
 *
 * Like OpenListingsToPublic this only tidies the stored status: every action and resource
 * already treats a listing past `pickup_end` as closed.
 */
class ExpireListings
{
    /**
     * @return int how many listings were expired
     */
    public function handle(): int
    {
        $now = now();

        $unclaimed = Listing::query()
            ->whereIn('listing_status', ListingStatus::claimable())
            ->where('pickup_end', '<=', $now)
            ->update(['listing_status' => ListingStatus::Expired]);

        $noLongerHeld = Listing::query()
            ->where('listing_status', ListingStatus::Claimed)
            ->where('pickup_end', '<=', $now)
            ->whereDoesntHave('claims', fn (Builder $claim) => $claim->whereIn('status', ClaimStatus::open()))
            ->update(['listing_status' => ListingStatus::Expired]);

        return $unclaimed + $noLongerHeld;
    }
}
