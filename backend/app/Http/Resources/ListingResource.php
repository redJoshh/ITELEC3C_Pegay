<?php

namespace App\Http\Resources;

use App\Actions\Listings\ListingViewer;
use App\Enums\ListingStatus;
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
 * @mixin Listing
 */
class ListingResource extends JsonResource
{
    public function __construct(Listing $listing, private readonly ListingViewer $viewer)
    {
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
            'claim' => null,
        ];
    }

    /**
     * A priority listing whose window has passed is already open to everyone,
     * even if the scheduler has not flipped its status yet.
     */
    private function effectiveStatus(): ListingStatus
    {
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
