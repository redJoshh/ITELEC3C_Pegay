<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;

/**
 * B5: the final step of a pickup, shared by the claimer's code entry (VerifyPickupCode)
 * and the vendor's "Picked up" button (ConfirmPickup).
 *
 * Call it inside the transaction that holds the listing's and the claim's locks.
 */
class CompletePickup
{
    public function handle(Listing $listing, Claim $claim): Claim
    {
        $claim->forceFill([
            'status' => ClaimStatus::PickedUp,
            'picked_up_at' => now(),
            'hold_expires_at' => null,
        ])->save();

        $listing->forceFill([
            'listing_status' => ListingStatus::PickedUp,
        ])->save();

        return $claim->setRelation('listing', $listing);
    }
}
