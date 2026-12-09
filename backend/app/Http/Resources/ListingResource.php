<?php

namespace App\Http\Resources;

use App\Actions\Listings\ListingViewer;
use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A listing as a charity or recipient sees it (rules.jsx `toListing`, API_CONTRACT.md section 4).
 *
 * During the partners-only window a non-partner gets only the locked stub: no vendor,
 * no location, no description. The pickup code is never part of this shape.
 *
 * `claim` is filled only when a claim is passed in (the B3 detail view); B2 browse
 * never shows claimed listings, so it passes none and gets `claim: null`.
 *
 * @mixin Listing
 */
class ListingResource extends JsonResource
{
    public function __construct(
        Listing $listing,
        private readonly ListingViewer $viewer,
        private readonly ?Claim $claim = null,
    ) {
        parent::__construct($listing);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if ($this->viewer->isLocked($this->resource)) {
            return [
                'listing_id' => $this->id,
                'food_name' => $this->food_name,
                'quantity' => $this->quantity,
                'pickup_end' => $this->pickup_end,
                'created_at' => $this->created_at,
                'priority_ends_at' => $this->priority_ends_at,
                'distance_km' => null,
                'is_expiring_soon' => $this->isExpiringSoon(),
                'is_locked' => true,
                'is_partner' => false,
                'is_followed' => false,
                'vendor' => null,
                'claim' => null,
            ];
        }

        $vendor = $this->vendor;

        return [
            'listing_id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'food_name' => $this->food_name,
            'food_description' => $this->food_description,
            'notes' => $this->notes,
            'quantity' => $this->quantity,
            'listing_photo_url' => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null,
            'pickup_start' => $this->pickup_start,
            'pickup_end' => $this->pickup_end,
            'priority_ends_at' => $this->priority_ends_at,
            'listing_status' => $this->effectiveStatus()->value,
            'created_at' => $this->created_at,
            'distance_km' => $this->viewer->distanceKmTo($vendor?->latitude, $vendor?->longitude),
            'is_expiring_soon' => $this->isExpiringSoon(),
            'is_locked' => false,
            'is_partner' => $this->viewer->isPartnerOf($this->vendor_id),
            'is_followed' => $this->viewer->follows($this->vendor_id),
            'vendor' => $vendor ? [
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->vendor_name,
                'phone' => $vendor->contact_number,
                'address' => $vendor->address,
                'description' => $vendor->description,
                'lat' => $vendor->latitude,
                'lng' => $vendor->longitude,
            ] : null,
            'claim' => $this->claimShape(),
        ];
    }

    /**
     * Who holds the listing. Never the pickup code: only the vendor's views show it.
     *
     * @return array{claim_id: int, user_id: int, full_name: ?string, status: string, claimed_at: mixed, picked_up_at: mixed, accepted: bool, is_mine: bool, is_auto: bool}|null
     */
    private function claimShape(): ?array
    {
        if (! $this->claim) {
            return null;
        }

        return [
            'claim_id' => $this->claim->id,
            'user_id' => $this->claim->user_id,
            'full_name' => $this->claim->user?->full_name,
            'status' => $this->claim->status->value,
            'claimed_at' => $this->claim->claimed_at,
            'picked_up_at' => $this->claim->picked_up_at,
            'accepted' => $this->claim->accepted_at !== null
                || in_array($this->claim->status, [ClaimStatus::Accepted, ClaimStatus::PickedUp], true),
            'is_mine' => (int) $this->claim->user_id === $this->viewer->user->id,
            'is_auto' => (bool) $this->claim->is_auto,
        ];
    }

    /**
     * A priority listing whose window has passed is already open to everyone,
     * even if the scheduler has not flipped its status yet. Likewise a live listing whose
     * pickup window has ended is reported as expired.
     */
    private function effectiveStatus(): ListingStatus
    {
        $isLive = in_array($this->listing_status, [ListingStatus::Priority, ListingStatus::Public, ListingStatus::Claimed], true);

        if ($isLive && $this->pickup_end->isPast()) {
            return ListingStatus::Expired;
        }

        if ($this->listing_status === ListingStatus::Priority && ! $this->priority_ends_at?->isFuture()) {
            return ListingStatus::Public;
        }

        return $this->listing_status;
    }

    private function isExpiringSoon(): bool
    {
        return $this->pickup_end->isFuture()
            && $this->pickup_end->lessThan(now()->addMinutes((int) config('pegay.listings.expiring_soon_minutes')));
    }
}
