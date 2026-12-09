<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * B11: counts a missed pickup (a claim that became `no_show` in B10) against the claimer
 * and restricts them from claiming. The thresholds match the frontend (`rules.jsx`
 * `restrictionFor`, help page "Penalties"):
 *
 * - 1st strike: restricted until the listing's pickup_end + 24 hours
 * - 2nd strike: pickup_end + 48 hours
 * - 3rd strike: permanently (`no_show_count >= pegay.claims.max_strikes`, see User::isRestricted)
 *
 * Strikes do not wear off with time; a vendor's excuse (ExcuseNoShow) removes one.
 * Call it inside the transaction that marks the claim `no_show`.
 */
class ApplyNoShowStrike
{
    public function handle(Claim $claim, Listing $listing): User
    {
        $user = User::whereKey($claim->user_id)->lockForUpdate()->firstOrFail();

        $strikes = $user->no_show_count + 1;
        $until = $this->restrictedUntil($strikes, $listing->pickup_end);

        $user->forceFill([
            'no_show_count' => $strikes,
            // Never shorten a restriction that is already running longer.
            'restricted_until' => $until && $user->restricted_until?->greaterThan($until) ? $user->restricted_until : $until,
        ])->save();

        return $user;
    }

    /**
     * Rebuilds the restriction from the strikes that are left, after an excuse.
     * Counts from the latest remaining no-show, the same way the strike was given.
     */
    public function recompute(User $user): User
    {
        $latestPickupEnd = null;

        if ($user->no_show_count > 0) {
            $latestPickupEnd = Claim::query()
                ->where('claims.user_id', $user->id)
                ->where('claims.status', ClaimStatus::NoShow)
                ->join('listings', 'listings.id', '=', 'claims.listing_id')
                ->max('listings.pickup_end');
        }

        $user->forceFill([
            'restricted_until' => $latestPickupEnd
                ? $this->restrictedUntil($user->no_show_count, Carbon::parse($latestPickupEnd))
                : null,
        ])->save();

        return $user;
    }

    /**
     * pickup_end + strikes × 24h, or null when there are no strikes, or when the strikes
     * reach the maximum (then the count itself keeps the user restricted for good).
     */
    private function restrictedUntil(int $strikes, Carbon $pickupEnd): ?Carbon
    {
        if ($strikes < 1 || $strikes >= (int) config('pegay.claims.max_strikes', 3)) {
            return null;
        }

        return $pickupEnd->copy()->addHours($strikes * (int) config('pegay.claims.restriction_hours_per_strike', 24));
    }
}
