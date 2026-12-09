<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B4: the vendor declines an open claim (pending or accepted), for example because
 * the food ran out. The claim becomes `declined` and the listing reopens at the
 * right cascade stage, so someone else can claim it. The declined user cannot
 * claim the same listing again (one claim per user per listing).
 */
class DeclineClaim
{
    public function __construct(private readonly ReopenListing $reopenListing) {}

    public function handle(VendorProfile $vendor, Claim $claim): Claim
    {
        return DB::transaction(function () use ($vendor, $claim): Claim {
            $listing = Listing::whereKey($claim->listing_id)->lockForUpdate()->first();
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->first();

            $isOpen = $claim && in_array($claim->status, ClaimStatus::open(), true);

            if (! $listing || ! $isOpen || (int) $listing->vendor_id !== $vendor->id) {
                $this->deny(404, 'This request is no longer waiting.');
            }

            $claim->forceFill([
                'status' => ClaimStatus::Declined,
                'hold_expires_at' => null,
            ])->save();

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
