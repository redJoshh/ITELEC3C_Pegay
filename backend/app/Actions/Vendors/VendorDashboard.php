<?php

namespace App\Actions\Vendors;

use App\Actions\Partners\VendorPartnersView;
use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Enums\RoleName;
use App\Http\Resources\VendorClaimResource;
use App\Http\Resources\VendorListingResource;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * A8 + A9: everything the vendor screens show (`vendor.jsx` `getVendor`): the vendor's own
 * listings with their tab status (A8), the claim history with pickup codes, the partner
 * slice, followers, meals redirected and the stat cards (A9).
 *
 * The frontend re-fetches this after every vendor action (post, cancel, accept, decline,
 * confirm pickup, excuse, partner changes), so Dev B's endpoints keep their small responses.
 *
 * A fixed number of queries whatever the data size: listings, claims (with claimers),
 * approved partner ids, followers, plus the four of VendorPartnersView.
 */
class VendorDashboard
{
    public function __construct(private VendorPartnersView $vendorPartnersView) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(Request $request, User $user, VendorProfile $vendor): array
    {
        /** @var Collection<int, Listing> $listings */
        $listings = $vendor->listings()->latest('created_at')->latest('id')->get();
        $listingsById = $listings->keyBy('id');

        /** @var Collection<int, Claim> $claims */
        $claims = Claim::query()
            ->whereIn('listing_id', $listings->modelKeys())
            ->with(['user.role', 'user.charityProfile'])
            ->latest('claimed_at')
            ->latest('id')
            ->get()
            ->each(fn (Claim $claim) => $claim->setRelation('listing', $listingsById->get($claim->listing_id)));

        $partnerCharityIds = $vendor->charityLinks()
            ->where('status', LinkStatus::Approved->value)
            ->pluck('charity_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $claimRows = $claims->mapWithKeys(fn (Claim $claim): array => [
            $claim->id => (new VendorClaimResource(
                $claim,
                in_array((int) $claim->user?->charityProfile?->id, $partnerCharityIds, true),
            ))->resolve($request),
        ]);

        $currentClaimIds = $this->currentClaimIdsByListing($claims);

        $listingRows = $listings->map(function (Listing $listing) use ($request, $claimRows, $currentClaimIds): array {
            $row = (new VendorListingResource($listing))->resolve($request);
            $row['status'] = $this->vendorStatus($listing);
            $claimId = $currentClaimIds[$listing->id] ?? null;
            $row['claim'] = $claimId !== null ? $claimRows[$claimId] : null;

            return $row;
        })->values()->all();

        $pickedUp = $claimRows->where('state', 'picked_up');
        $byCharity = $pickedUp->where('role', RoleName::Charity->value);

        return [
            'vendor' => [
                'vendor_id' => $vendor->id,
                'user_id' => $user->id,
                'vendor_name' => $vendor->vendor_name,
                'phone' => $vendor->contact_number,
                'address' => $vendor->address,
                'description' => $vendor->description,
                'lat' => $vendor->latitude !== null ? (float) $vendor->latitude : null,
                'lng' => $vendor->longitude !== null ? (float) $vendor->longitude : null,
                'is_verified' => $user->isVerified(),
                'is_active' => (bool) $user->is_active,
            ],
            'listings' => $listingRows,
            'claims' => $claimRows->values()->all(),
            ...$this->vendorPartnersView->handle($vendor),
            'followers' => $vendor->followers()->count(),
            'meals' => [
                'charity' => (int) $byCharity->sum('quantity'),
                'others' => (int) $pickedUp->where('role', '!=', RoleName::Charity->value)->sum('quantity'),
            ],
            'stats' => [
                'active' => count(array_filter($listingRows, fn (array $row): bool => $row['status'] === 'active')),
                'redirected' => count(array_filter($listingRows, fn (array $row): bool => $row['status'] === 'claimed')),
                'by_charity' => $byCharity->count(),
                'pending' => count(array_filter($listingRows, fn (array $row): bool => $row['status'] === 'for_pickup')),
            ],
        ];
    }

    /**
     * The vendor tab status (VendorListingResource::vendorStatus), except that a listing still
     * on offer after its pickup window ended shows as `expired` even before the scheduler (B10)
     * stores it, the same "the clock wins" rule as Dev B's claimer screens.
     */
    private function vendorStatus(Listing $listing): string
    {
        $isStillOnOffer = in_array($listing->listing_status, ListingStatus::claimable(), true);

        if ($isStillOnOffer && $listing->pickup_end->isPast()) {
            return 'expired';
        }

        return VendorListingResource::vendorStatus($listing->listing_status);
    }

    /**
     * Per listing, the claim that holds it or completed it: the newest pending, accepted or
     * picked-up claim. Cancelled, declined, expired and no-show claims stay in the history only.
     *
     * @param  Collection<int, Claim>  $claims  newest first
     * @return array<int, int> listing id => claim id
     */
    private function currentClaimIdsByListing(Collection $claims): array
    {
        $current = [];
        $holdingStatuses = [...ClaimStatus::open(), ClaimStatus::PickedUp];

        foreach ($claims as $claim) {
            if (! isset($current[$claim->listing_id]) && in_array($claim->status, $holdingStatuses, true)) {
                $current[$claim->listing_id] = $claim->id;
            }
        }

        return $current;
    }
}
