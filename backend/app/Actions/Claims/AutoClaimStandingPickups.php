<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Enums\PickUpMode;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * B9: the every-minute sweep (command pegay:auto-claim-standing).
 *
 * The first try happens when the vendor posts. This sweep retries every live, unclaimed
 * listing whose vendor has at least one standing partner. That catches cases the first
 * try missed, for example a charity that was at its holding limit has since picked up,
 * a standing pickup was saved after the listing was posted, or a claim was cancelled
 * and the listing went back on offer.
 */
class AutoClaimStandingPickups
{
    public function __construct(private readonly AutoClaimListing $autoClaimListing) {}

    /**
     * @return int how many listings were auto-claimed
     */
    public function handle(): int
    {
        $claimed = 0;

        Listing::query()
            ->whereIn('listing_status', ListingStatus::claimable())
            ->where('pickup_end', '>', now())
            ->whereHas('vendor.user', fn (Builder $user) => $user->where('is_active', true))
            ->whereDoesntHave('claims', fn (Builder $claim) => $claim->whereIn('status', ClaimStatus::open()))
            ->whereHas('vendor.charityLinks', fn (Builder $link) => $link
                ->where('status', LinkStatus::Approved->value)
                ->where('pick_up_mode', PickUpMode::Standing->value))
            ->with('vendor.user')
            ->chunkById(100, function ($listings) use (&$claimed): void {
                foreach ($listings as $listing) {
                    try {
                        if ($this->autoClaimListing->handle($listing)) {
                            $claimed++;
                        }
                    } catch (Throwable $exception) {
                        // One bad listing must not stop the rest of the sweep.
                        Log::warning('B9 auto-claim failed', ['listing_id' => $listing->id, 'error' => $exception->getMessage()]);
                    }
                }
            });

        return $claimed;
    }
}
