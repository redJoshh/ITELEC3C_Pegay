<?php

namespace App\Observers;

use App\Actions\Notifications\NotifySubscribers;
use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Notifications\NewClaimOnListing;
use App\Notifications\PickupConfirmed;
use App\Notifications\VendorPickupConfirmed;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * A13: claim alerts. A new claim (B4, or B9's standing auto-claim) goes to the vendor;
 * a completed pickup (B5, by code or by the vendor's button) goes to both sides.
 *
 * Runs after the transaction commits, so a lost claim race (409) sends nothing.
 */
class ClaimObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private NotifySubscribers $notifySubscribers) {}

    public function created(Claim $claim): void
    {
        $claim->loadMissing(['listing.vendor.user', 'user.charityProfile']);

        $this->notifySubscribers->send([$claim->listing?->vendor?->user], new NewClaimOnListing($claim));
    }

    public function updated(Claim $claim): void
    {
        if (! $claim->wasChanged('status') || $claim->status !== ClaimStatus::PickedUp) {
            return;
        }

        $claim->loadMissing(['listing.vendor.user', 'user.charityProfile']);

        $this->notifySubscribers->send([$claim->user], new PickupConfirmed($claim));
        $this->notifySubscribers->send([$claim->listing?->vendor?->user], new VendorPickupConfirmed($claim));
    }
}
