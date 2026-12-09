<?php

namespace App\Actions\Listings;

use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\VendorProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Creates a listing and picks its first cascade stage (B1).
 *
 * With at least one approved link to an active charity the listing starts in the
 * partners-only `priority` window; otherwise it goes straight to `public`.
 */
class PostListing
{
    /**
     * @param  array{food_name: string, food_description?: ?string, notes?: ?string, quantity: int|string, pickup_start: string, pickup_end: string, priority_ends_at?: ?string}  $data
     */
    public function handle(VendorProfile $vendor, array $data, ?UploadedFile $photo = null): Listing
    {
        $pickupStart = Carbon::parse($data['pickup_start']);
        $pickupEnd = Carbon::parse($data['pickup_end']);
        $priorityEndsAt = $this->hasActivePartners($vendor)
            ? $this->priorityEndsAt($data['priority_ends_at'] ?? null, $pickupStart, $pickupEnd)
            : null;

        $photoPath = $photo?->store('listings', 'public');

        return DB::transaction(function () use ($vendor, $data, $pickupStart, $pickupEnd, $priorityEndsAt, $photoPath): Listing {
            $listing = $vendor->listings()->make([
                'food_name' => $data['food_name'],
                'food_description' => $data['food_description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'quantity' => (int) $data['quantity'],
                'pickup_start' => $pickupStart,
                'pickup_end' => $pickupEnd,
                'priority_ends_at' => $priorityEndsAt,
            ]);

            $listing->forceFill([
                'photo_path' => $photoPath,
                'listing_status' => $priorityEndsAt ? ListingStatus::Priority : ListingStatus::Public,
                'opened_to_public_at' => $priorityEndsAt ? null : now(),
            ])->save();

            return $listing;
        });
    }

    /**
     * Only approved links to charities whose accounts are still active count.
     */
    private function hasActivePartners(VendorProfile $vendor): bool
    {
        return $vendor->charities()
            ->wherePivot('status', LinkStatus::Approved->value)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->exists();
    }

    /**
     * The vendor's chosen end of the partners-only window, or a default capped at pickup_end.
     * Returns null when the window would already be over, so the listing opens to the public.
     */
    private function priorityEndsAt(?string $requested, Carbon $pickupStart, Carbon $pickupEnd): ?Carbon
    {
        $endsAt = $requested
            ? Carbon::parse($requested)
            : $pickupStart->copy()->addMinutes((int) config('pegay.listings.default_priority_minutes'))->min($pickupEnd);

        return $endsAt->isFuture() ? $endsAt : null;
    }
}
