<?php

namespace App\Http\Resources;

use App\Enums\ListingStatus;
use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * A listing as its vendor sees it (vendor.jsx `build`). `status` is the vendor
 * screens' derived status from API_CONTRACT.md section 3.
 *
 * @mixin Listing
 */
class VendorListingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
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
            'opened_to_public_at' => $this->opened_to_public_at,
            'listing_status' => $this->listing_status->value,
            'status' => self::vendorStatus($this->listing_status),
            'claim' => null,
            'created_at' => $this->created_at,
        ];
    }

    public static function vendorStatus(ListingStatus $status): string
    {
        return match ($status) {
            ListingStatus::Priority, ListingStatus::Public => 'active',
            ListingStatus::Claimed => 'for_pickup',
            ListingStatus::PickedUp => 'claimed',
            ListingStatus::Expired => 'expired',
            ListingStatus::Cancelled => 'cancelled',
        };
    }
}
