<?php

namespace App\Observers;

use App\Actions\Notifications\NotifySubscribers;
use App\Models\Listing;
use App\Notifications\NewListingFromPartner;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

/**
 * A13: tells partner charities when one of their linked vendors posts food (B1's PostListing).
 *
 * Runs after the transaction commits, so a rolled-back post never sends anything. The
 * "window ended with no claim" alert is not here: B10 opens listings with a bulk update,
 * which fires no model events, so NotifyPriorityWindows checks the clock instead.
 */
class ListingObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private NotifySubscribers $notifySubscribers) {}

    public function created(Listing $listing): void
    {
        $listing->loadMissing('vendor');

        $this->notifySubscribers->send(
            $this->notifySubscribers->partnerCharitiesOf($listing->vendor_id),
            new NewListingFromPartner($listing),
        );
    }
}
