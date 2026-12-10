<?php

namespace App\Actions\Follows;

use App\Actions\Listings\ListingViewer;
use App\Enums\ListingStatus;
use App\Models\Follow;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * The Saved page (`follows.jsx` `getFollows`): the vendors the user follows, newest first,
 * each with the food the user could claim from them right now.
 *
 * "Could claim" uses the same rules as Available Now (B2): priority or public, pickup window
 * still open, vendor account active, never claimed by this user, and not locked to them by
 * a partners-only window. Three queries in all, whatever the number of follows.
 */
class ListFollows
{
    /**
     * @return list<array{follow_id: int, vendor: array<string, mixed>, listings: list<array{listing_id: int, food_name: string, pickup_end: mixed}>}>
     */
    public function handle(User $user): array
    {
        $follows = $user->follows()->with('vendor')->latest()->latest('id')->get();
        $viewer = ListingViewer::for($user);

        $listingsByVendor = Listing::query()
            ->whereIn('vendor_id', $follows->pluck('vendor_id')->all() ?: [0])
            ->whereIn('listing_status', ListingStatus::claimable())
            ->where('pickup_end', '>', now())
            ->whereHas('vendor.user', fn (Builder $vendorUser) => $vendorUser->where('is_active', true))
            ->whereDoesntHave('claims', fn (Builder $claim) => $claim->where('user_id', $user->id))
            ->orderBy('pickup_end')
            ->get()
            ->reject(fn (Listing $listing): bool => $viewer->isLocked($listing))
            ->groupBy('vendor_id');

        return $follows
            ->filter(fn (Follow $follow): bool => $follow->vendor !== null)
            ->map(fn (Follow $follow): array => [
                'follow_id' => $follow->id,
                'vendor' => [
                    'vendor_id' => $follow->vendor->id,
                    'vendor_name' => $follow->vendor->vendor_name,
                    'address' => $follow->vendor->address,
                    'description' => $follow->vendor->description,
                    'phone' => $follow->vendor->contact_number,
                ],
                'listings' => ($listingsByVendor->get($follow->vendor_id) ?? collect())
                    ->map(fn (Listing $listing): array => [
                        'listing_id' => $listing->id,
                        'food_name' => $listing->food_name,
                        'pickup_end' => $listing->pickup_end,
                    ])->values()->all(),
            ])
            ->values()
            ->all();
    }
}
