<?php

namespace App\Http\Resources;

use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\RoleName;
use App\Models\Claim;
use App\Models\VendorCharityLink;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A claim as the listing's vendor sees it (vendor.jsx `toClaim`, API_CONTRACT.md section 4).
 *
 * This is the only claim shape that includes `pickup_code`: the vendor tells it to the
 * claimer at the counter. Never return this resource from a claimer's endpoint.
 *
 * Expects `listing` and `user.role` / `user.charityProfile` to be loaded. Pass
 * `$isPartner` when building many at once (A9) to skip the per-row link lookup.
 *
 * @mixin Claim
 */
class VendorClaimResource extends JsonResource
{
    public function __construct(Claim $claim, private readonly ?bool $isPartner = null)
    {
        parent::__construct($claim);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $claimer = $this->user;
        $charity = $claimer?->charityProfile;
        $listing = $this->listing;

        return [
            'claim_id' => $this->id,
            'user_id' => $this->user_id,
            'listing_id' => $this->listing_id,
            'food_name' => $listing?->food_name,
            'quantity' => $listing?->quantity,
            'pickup_end' => $listing?->pickup_end,
            'claimer' => $charity?->charity_name ?? $claimer?->full_name,
            'full_name' => $charity?->charity_name ?? $claimer?->full_name,
            'area' => $charity?->service_area,
            'is_verified' => (bool) $claimer?->isVerified(),
            'picked_up_at' => $this->picked_up_at,
            'phone_number' => $claimer?->phone_number,
            'role' => $claimer?->role?->role_name,
            'priority' => $this->priorityLevel(),
            'state' => $this->state(),
            'status' => $this->status->value,
            'accepted' => in_array($this->status, [ClaimStatus::Accepted, ClaimStatus::PickedUp], true),
            'pickup_code' => $this->pickup_code,
            'hold_expires_at' => $this->hold_expires_at,
            'claimed_at' => $this->claimed_at,
            'is_auto' => (bool) $this->is_auto,
        ];
    }

    /**
     * `high` for an approved partner charity, `med` for any other charity, `low` for a recipient.
     */
    private function priorityLevel(): string
    {
        if (! $this->user?->hasRole(RoleName::Charity)) {
            return 'low';
        }

        $isPartner = $this->isPartner ?? VendorCharityLink::query()
            ->where('vendor_id', $this->listing?->vendor_id)
            ->where('charity_id', $this->user->charityProfile?->id)
            ->where('status', LinkStatus::Approved->value)
            ->exists();

        return $isPartner ? 'high' : 'med';
    }

    /**
     * The vendor screens' `state`: waiting, picked_up, no_show or cancelled.
     */
    private function state(): string
    {
        return match ($this->status) {
            ClaimStatus::Pending, ClaimStatus::Accepted => 'waiting',
            ClaimStatus::PickedUp => 'picked_up',
            ClaimStatus::NoShow => 'no_show',
            ClaimStatus::Cancelled, ClaimStatus::Declined, ClaimStatus::Expired => 'cancelled',
        };
    }
}
