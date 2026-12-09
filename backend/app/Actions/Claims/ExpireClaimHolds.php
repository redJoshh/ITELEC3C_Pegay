<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * B10: ends claims whose hold ran out without a pickup (command pegay:expire-holds, every minute).
 *
 * - A `pending` claim (the vendor never answered) becomes `expired` as soon as
 *   `hold_expires_at` passes. It is not the claimer's fault.
 * - An `accepted` claim (the vendor said yes, nobody came) becomes `no_show`, but only
 *   `pegay.claims.no_show_grace_minutes` after `hold_expires_at`, so the vendor can still
 *   confirm a late handover (B5 ConfirmPickup works after pickup_end).
 *
 * The listing is then closed: `expired` once its pickup window has ended, otherwise
 * (a hold shorter than the window) it goes back into the cascade through ReopenListing.
 *
 * Each listing is handled in its own transaction with the listing and its claims locked,
 * the same locks B4/B5 take, so a pickup confirmed at the same moment either finishes
 * first (and the claim is no longer open here) or waits and then finds the claim closed.
 *
 * B11 will count `no_show` claims against the claimer (`no_show_count`).
 */
class ExpireClaimHolds
{
    public function __construct(
        private readonly ReopenListing $reopenListing,
        private readonly ApplyNoShowStrike $applyNoShowStrike,
    ) {}

    /**
     * @return array{expired: int, no_show: int}
     */
    public function handle(): array
    {
        $now = now();
        $noShowCutoff = $now->copy()->subMinutes((int) config('pegay.claims.no_show_grace_minutes', 30));
        $counts = ['expired' => 0, 'no_show' => 0];

        $listingIds = Claim::query()
            ->where(fn (Builder $query) => $this->whereHoldRanOut($query, $now, $noShowCutoff))
            ->distinct()
            ->pluck('listing_id');

        foreach ($listingIds as $listingId) {
            DB::transaction(function () use ($listingId, $now, $noShowCutoff, &$counts): void {
                $listing = Listing::whereKey($listingId)->lockForUpdate()->first();

                if (! $listing) {
                    return;
                }

                // Rechecked under the lock: a pickup may have been confirmed since the query above.
                $claims = Claim::query()
                    ->where('listing_id', $listingId)
                    ->where(fn (Builder $query) => $this->whereHoldRanOut($query, $now, $noShowCutoff))
                    ->lockForUpdate()
                    ->get();

                if ($claims->isEmpty()) {
                    return;
                }

                foreach ($claims as $claim) {
                    $isNoShow = $claim->status === ClaimStatus::Accepted;

                    $claim->forceFill(['status' => $isNoShow ? ClaimStatus::NoShow : ClaimStatus::Expired])->save();

                    if ($isNoShow) {
                        $this->applyNoShowStrike->handle($claim, $listing);
                    }

                    $counts[$isNoShow ? 'no_show' : 'expired']++;
                }

                $this->closeListing($listing);
            });
        }

        return $counts;
    }

    /**
     * Pending claims past their hold, and accepted claims past their hold plus the grace.
     *
     * @param  Builder<Claim>  $query
     */
    private function whereHoldRanOut(Builder $query, Carbon $now, Carbon $noShowCutoff): void
    {
        $query
            ->where(fn (Builder $pending) => $pending
                ->where('status', ClaimStatus::Pending)
                ->where('hold_expires_at', '<=', $now))
            ->orWhere(fn (Builder $accepted) => $accepted
                ->where('status', ClaimStatus::Accepted)
                ->where('hold_expires_at', '<=', $noShowCutoff));
    }

    /**
     * Once nobody holds the listing: `expired` after its pickup window, otherwise back on offer.
     */
    private function closeListing(Listing $listing): void
    {
        $isStillHeld = $listing->claims()->whereIn('status', ClaimStatus::open())->exists();

        if ($isStillHeld || $listing->listing_status !== ListingStatus::Claimed) {
            return;
        }

        if ($listing->pickup_end->isPast()) {
            $listing->forceFill(['listing_status' => ListingStatus::Expired])->save();

            return;
        }

        $this->reopenListing->handle($listing);
    }
}
