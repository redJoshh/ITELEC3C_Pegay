<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\User;

/**
 * B11: the `restriction` object on the user (/me, login), the shape `rules.jsx`
 * `restrictionFor` builds for `RestrictedAccount.jsx`, or null when the user may claim.
 *
 * `until` is null for a permanent restriction (max strikes reached).
 * `claim` is the latest missed pickup, so the page can show who to call.
 */
final class RestrictionView
{
    /**
     * @return array{reason: string, until: mixed, strikes: int, max_strikes: int, claim: array{vendor_name: ?string, phone: ?string, food_name: ?string, claimed_at: mixed}|null}|null
     */
    public static function for(User $user): ?array
    {
        if (! $user->isRestricted()) {
            return null;
        }

        $latest = Claim::query()
            ->where('claims.user_id', $user->id)
            ->where('claims.status', ClaimStatus::NoShow)
            ->join('listings', 'listings.id', '=', 'claims.listing_id')
            ->orderByDesc('listings.pickup_end')
            ->select('claims.*')
            ->with('listing.vendor.user:id,phone_number')
            ->first();

        $vendor = $latest?->listing?->vendor;

        return [
            'reason' => 'no_code',
            'until' => $user->isPermanentlyRestricted() ? null : $user->restricted_until,
            'strikes' => $user->no_show_count,
            'max_strikes' => (int) config('pegay.claims.max_strikes', 3),
            'claim' => $latest ? [
                'vendor_name' => $vendor?->vendor_name,
                // The business number, as listings show it (ListingResource); the account's phone as a fallback.
                'phone' => $vendor?->contact_number ?? $vendor?->user?->phone_number,
                'food_name' => $latest->listing?->food_name,
                'claimed_at' => $latest->claimed_at,
            ] : null,
        ];
    }
}
