<?php

namespace App\Actions\Listings;

use App\Enums\ListingStatus;
use App\Models\Listing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * B2: the listings a verified charity or recipient can browse in Available Now.
 *
 * Only claimable listings (priority or public, pickup window still open, vendor
 * account active) that this user has never claimed before. Partners-only listings
 * stay in the results; ListingResource shows them locked to non-partners.
 */
class BrowseListings
{
    /**
     * @param  array{sort?: ?string, search?: ?string, per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, Listing>
     */
    public function handle(ListingViewer $viewer, array $filters): LengthAwarePaginator
    {
        $now = now();

        $query = Listing::query()
            ->select('listings.*')
            ->join('vendor_profiles', 'vendor_profiles.id', '=', 'listings.vendor_id')
            ->with('vendor')
            ->whereIn('listings.listing_status', ListingStatus::claimable())
            ->where('listings.pickup_end', '>', $now)
            ->whereHas('vendor.user', fn (Builder $user) => $user->where('is_active', true))
            ->whereDoesntHave('claims', fn (Builder $claim) => $claim->where('user_id', $viewer->user->id));

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $this->search($query, $viewer, $search);
        }

        $sort = $filters['sort'] ?? 'nearest';

        if ($sort === 'nearest' && $viewer->hasLocation()) {
            $this->orderByDistance($query, $viewer);
        } else {
            $query->orderBy('listings.pickup_end');
        }

        return $query->orderBy('listings.id')->paginate((int) ($filters['per_page'] ?? 15));
    }

    /**
     * Food name always matches. Description and vendor name match only on listings
     * this viewer may see unlocked, so a search cannot reveal who posted a locked one.
     *
     * @param  Builder<Listing>  $query
     */
    private function search(Builder $query, ListingViewer $viewer, string $search): void
    {
        $like = '%'.$search.'%';

        $query->where(function (Builder $match) use ($viewer, $like): void {
            $match->where('listings.food_name', 'like', $like)
                ->orWhere(function (Builder $unlocked) use ($viewer, $like): void {
                    $unlocked->where(fn (Builder $visible) => $this->whereUnlocked($visible, $viewer))
                        ->where(fn (Builder $text) => $text
                            ->where('listings.food_description', 'like', $like)
                            ->orWhere('vendor_profiles.vendor_name', 'like', $like));
                });
        });
    }

    /**
     * The SQL twin of ListingViewer::isLocked(), negated.
     *
     * @param  Builder<Listing>  $query
     */
    private function whereUnlocked(Builder $query, ListingViewer $viewer): void
    {
        $query->where('listings.listing_status', '!=', ListingStatus::Priority->value)
            ->orWhereNull('listings.priority_ends_at')
            ->orWhere('listings.priority_ends_at', '<=', now())
            ->orWhereIn('listings.vendor_id', $viewer->partnerVendorIds ?: [0]);
    }

    /**
     * Orders by an equirectangular approximation that needs only arithmetic, so it runs
     * the same on MySQL and on SQLite in tests. Vendors without coordinates come last.
     * The exact distance shown to the user is computed per row in ListingViewer.
     *
     * @param  Builder<Listing>  $query
     */
    private function orderByDistance(Builder $query, ListingViewer $viewer): void
    {
        $latitude = $viewer->latitude;
        $longitude = $viewer->longitude;
        $longitudeScale = cos(deg2rad($latitude));

        $query->orderByRaw('CASE WHEN vendor_profiles.latitude IS NULL OR vendor_profiles.longitude IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw(
                '(vendor_profiles.latitude - ?) * (vendor_profiles.latitude - ?)'
                .' + (vendor_profiles.longitude - ?) * ? * (vendor_profiles.longitude - ?) * ?',
                [$latitude, $latitude, $longitude, $longitudeScale, $longitude, $longitudeScale],
            );
    }
}
