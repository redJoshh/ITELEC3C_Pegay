<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B5: the vendor taps "Picked up" after handing the food over in person.
 *
 * No code is needed here: the vendor is the one who knows it. This is also the way out
 * when the claimer has used up their code attempts. Only an accepted claim can be
 * confirmed; it is allowed even just after pickup_end, because the food really changed hands.
 */
class ConfirmPickup
{
    public function __construct(private readonly CompletePickup $completePickup) {}

    public function handle(VendorProfile $vendor, Claim $claim): Claim
    {
        return DB::transaction(function () use ($vendor, $claim): Claim {
            $listing = Listing::whereKey($claim->listing_id)->lockForUpdate()->first();
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->first();

            if (! $listing || ! $claim || (int) $listing->vendor_id !== $vendor->id) {
                $this->deny(404, 'This request is no longer waiting.');
            }

            if ($claim->status === ClaimStatus::PickedUp) {
                $this->deny(422, 'This pickup is already done.');
            }

            if ($claim->status === ClaimStatus::Pending) {
                $this->deny(422, 'Accept the claim first.');
            }

            if ($claim->status !== ClaimStatus::Accepted) {
                $this->deny(404, 'This request is no longer waiting.');
            }

            return $this->completePickup->handle($listing, $claim);
        });
    }

    private function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
