<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B4: the vendor accepts a pending claim, so the food is held for that claimer.
 * Only after this can the claimer submit the pickup code (B5).
 */
class AcceptClaim
{
    public function handle(VendorProfile $vendor, Claim $claim): Claim
    {
        return DB::transaction(function () use ($vendor, $claim): Claim {
            $listing = Listing::whereKey($claim->listing_id)->lockForUpdate()->first();
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->first();

            if (! $listing || ! $claim || (int) $listing->vendor_id !== $vendor->id || $claim->status !== ClaimStatus::Pending) {
                $this->deny(404, 'This request is no longer waiting.');
            }

            if ($listing->pickup_end->isPast()) {
                $this->deny(422, 'The pickup window has closed, so this claim can no longer be accepted.');
            }

            $claim->forceFill([
                'status' => ClaimStatus::Accepted,
                'accepted_at' => now(),
            ])->save();

            return $claim->setRelation('listing', $listing);
        });
    }

    private function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
