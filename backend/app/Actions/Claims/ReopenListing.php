<?php

namespace App\Actions\Claims;

use App\Enums\ListingStatus;
use App\Models\Listing;

/**
 * Puts a listing that lost its claim back into the cascade (B4 decline, B6 cancel).
 *
 * It returns to the partners-only `priority` stage while that window is still running,
 * otherwise to `public`. Call it inside the transaction that holds the listing's lock.
 */
class ReopenListing
{
    public function handle(Listing $listing): Listing
    {
        $isPriorityWindowOpen = $listing->priority_ends_at?->isFuture() ?? false;

        $listing->forceFill([
            'listing_status' => $isPriorityWindowOpen ? ListingStatus::Priority : ListingStatus::Public,
            'opened_to_public_at' => $isPriorityWindowOpen ? null : ($listing->opened_to_public_at ?? now()),
        ])->save();

        return $listing;
    }
}
