<?php

namespace App\Actions\Listings;

use App\Enums\ListingStatus;
use App\Models\Listing;
use Illuminate\Support\Facades\DB;

/**
 * B10: moves listings whose partners-only window has ended from `priority` to `public`,
 * so anyone can claim them (command pegay:open-to-public, every minute).
 *
 * This only tidies the stored status. ClaimListing, ListingViewer and ListingResource
 * already compare `priority_ends_at` with the clock, so a late tick never keeps a
 * listing locked. `opened_to_public_at` is set to when the window really ended, not to
 * when this tick ran, so the B3 stage tracker shows the right time.
 *
 * One UPDATE with the status in its WHERE clause: a listing claimed a moment earlier is
 * `claimed` by then and is left alone.
 */
class OpenListingsToPublic
{
    /**
     * @return int how many listings were opened
     */
    public function handle(): int
    {
        $now = now();

        return Listing::query()
            ->where('listing_status', ListingStatus::Priority)
            ->whereNotNull('priority_ends_at')
            ->where('priority_ends_at', '<=', $now)
            ->where('pickup_end', '>', $now)
            ->update([
                'listing_status' => ListingStatus::Public,
                'opened_to_public_at' => DB::raw('COALESCE(opened_to_public_at, priority_ends_at)'),
            ]);
    }
}
