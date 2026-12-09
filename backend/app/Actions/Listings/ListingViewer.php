<?php

namespace App\Actions\Listings;

use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;

/**
 * Who is looking at listings, resolved once per request so the claimer view
 * (ListingResource) needs no per-row queries: the vendors this user is an
 * approved partner of, the vendors they follow, and where they are standing.
 */
final class ListingViewer
{
    /**
     * @param  list<int>  $partnerVendorIds
     * @param  list<int>  $followedVendorIds
     */
    public function __construct(
        public readonly User $user,
        public readonly array $partnerVendorIds,
        public readonly array $followedVendorIds,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
    ) {}

    public static function for(User $user, ?float $latitude = null, ?float $longitude = null): self
    {
        $partnerVendorIds = $user->charityProfile
            ? $user->charityProfile->vendorLinks()
                ->where('status', LinkStatus::Approved->value)
                ->pluck('vendor_id')->map(fn ($id): int => (int) $id)->all()
            : [];

        $followedVendorIds = $user->follows()->pluck('vendor_id')->map(fn ($id): int => (int) $id)->all();

        return new self($user, $partnerVendorIds, $followedVendorIds, $latitude, $longitude);
    }

    public function hasLocation(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    public function isPartnerOf(int $vendorId): bool
    {
        return in_array($vendorId, $this->partnerVendorIds, true);
    }

    public function follows(int $vendorId): bool
    {
        return in_array($vendorId, $this->followedVendorIds, true);
    }

    /**
     * True while the listing is in its partners-only window and this viewer is not a partner.
     * Uses the timestamp, not only the status, so a late scheduler tick cannot keep it locked.
     */
    public function isLocked(Listing $listing): bool
    {
        return $listing->listing_status === ListingStatus::Priority
            && $listing->priority_ends_at?->isFuture()
            && ! $this->isPartnerOf($listing->vendor_id);
    }

    /**
     * Great-circle distance from the viewer to a point, in kilometres.
     */
    public function distanceKmTo(?float $latitude, ?float $longitude): ?float
    {
        if (! $this->hasLocation() || $latitude === null || $longitude === null) {
            return null;
        }

        $toRadians = fn (float $degrees): float => $degrees * M_PI / 180;
        $deltaLatitude = $toRadians($latitude - $this->latitude);
        $deltaLongitude = $toRadians($longitude - $this->longitude);

        $haversine = sin($deltaLatitude / 2) ** 2
            + cos($toRadians($this->latitude)) * cos($toRadians($latitude)) * sin($deltaLongitude / 2) ** 2;

        return round(2 * 6371 * asin(min(1, sqrt($haversine))), 2);
    }
}
