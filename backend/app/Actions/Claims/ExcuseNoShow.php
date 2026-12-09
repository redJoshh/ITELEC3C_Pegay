<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B11: the vendor excuses a missed pickup ("Excuse" in Claim History), so it is not
 * a strike against the claimer, e.g. the charity called ahead.
 *
 * Excusable: a claim on this vendor's listing that is `no_show`, or still `pending`/
 * `accepted` after pickup_end (missed, but the B10 scheduler has not swept it yet).
 * The claim becomes `expired` (nobody's fault). If it had been a strike, the strike is
 * taken back and the restriction rebuilt from the strikes left.
 */
class ExcuseNoShow
{
    public function __construct(private readonly ApplyNoShowStrike $strikes) {}

    public function handle(VendorProfile $vendor, Claim $claim): Claim
    {
        return DB::transaction(function () use ($vendor, $claim): Claim {
            $listing = Listing::whereKey($claim->listing_id)->lockForUpdate()->first();
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->first();

            if (! $listing || ! $claim || (int) $listing->vendor_id !== $vendor->id || ! $this->isMissed($claim, $listing)) {
                $this->deny(404, 'This is not a missed pickup.');
            }

            $wasStrike = $claim->status === ClaimStatus::NoShow;

            $claim->forceFill(['status' => ClaimStatus::Expired])->save();

            if ($wasStrike) {
                $user = User::whereKey($claim->user_id)->lockForUpdate()->first();

                if ($user) {
                    $user->forceFill(['no_show_count' => max(0, $user->no_show_count - 1)]);
                    $this->strikes->recompute($user);
                }
            }

            // An unswept missed pickup still holds the listing: close it now.
            $isStillHeld = $listing->claims()->whereIn('status', ClaimStatus::open())->exists();

            if ($listing->listing_status === ListingStatus::Claimed && ! $isStillHeld) {
                $listing->forceFill(['listing_status' => ListingStatus::Expired])->save();
            }

            return $claim->setRelation('listing', $listing);
        });
    }

    private function isMissed(Claim $claim, Listing $listing): bool
    {
        return $claim->status === ClaimStatus::NoShow
            || (in_array($claim->status, ClaimStatus::open(), true) && $listing->pickup_end->isPast());
    }

    private function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
