<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B6: the claimer gives up a claim they still hold (pending or accepted), so the food
 * goes back to others.
 *
 * The claim becomes `cancelled` (with `cancelled_at`) and the listing reopens at the
 * right cascade stage through ReopenListing: `priority` while the partners-only window
 * is still running, otherwise `public`. The claimer cannot claim the same listing again
 * (one claim per user per listing, enforced by ClaimListing and the unique index).
 *
 * Cancelling is refused once the food was picked up or the pickup window has closed.
 * It needs no verification: like decline, it only lets go of something already held,
 * so even a user whose verification was revoked can free the food.
 */
class CancelClaim
{
    public function __construct(private readonly ReopenListing $reopenListing) {}

    public function handle(User $user, Listing $listing): Claim
    {
        return DB::transaction(function () use ($user, $listing): Claim {
            // Same lock order as the other claim actions: listing, then claim.
            $listing = Listing::whereKey($listing->id)->lockForUpdate()->first();

            $claim = $listing?->claims()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $listing || ! $claim) {
                $this->deny(404, 'You have no claim on this listing.');
            }

            if ($claim->status === ClaimStatus::PickedUp) {
                $this->deny(422, 'This pickup is already done.');
            }

            if (! in_array($claim->status, ClaimStatus::open(), true)) {
                $this->deny(404, 'You have no claim on this listing.');
            }

            if ($listing->pickup_end->isPast()) {
                $this->deny(422, 'The pickup window has closed, so this claim can no longer be cancelled.');
            }

            $claim->forceFill([
                'status' => ClaimStatus::Cancelled,
                'cancelled_at' => now(),
                'hold_expires_at' => null,
            ])->save();

            // Only reopen a listing this claim was holding; never touch a cancelled or expired one.
            if ($listing->listing_status === ListingStatus::Claimed) {
                $this->reopenListing->handle($listing);
            }

            return $claim->setRelation('listing', $listing);
        });
    }

    private function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
