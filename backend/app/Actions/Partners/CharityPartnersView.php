<?php

namespace App\Actions\Partners;

use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Enums\VerificationStatus;
use App\Models\CharityProfile;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Builder;

/**
 * B7: the charity's Partners page (`charity.jsx` `getPartners`).
 *
 * `links` holds the pending and approved links (declined ones are hidden, so that vendor shows
 * under `other_vendors` again and can be asked once more). `other_vendors` lists verified,
 * active vendors the charity has no pending or approved link with.
 *
 * Four queries in all, whatever the number of links, so polling every 30 seconds stays cheap.
 */
class CharityPartnersView
{
    /**
     * @return array<string, mixed>
     */
    public function handle(User $user, CharityProfile $charity): array
    {
        $links = $this->links($charity);
        $vendorIds = array_column($links, 'vendor_id');

        return [
            'charity_name' => $charity->charity_name,
            'organization_type' => $charity->organization_type,
            'service_area' => $charity->service_area,
            'is_verified' => $user->isVerified(),
            'full_name' => $user->full_name,
            'links' => $links,
            'other_vendors' => VendorProfile::query()
                ->whereNotIn('id', $vendorIds)
                ->whereHas('user', fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->where('verification_status', VerificationStatus::Verified->value))
                ->orderBy('vendor_name')
                ->get(['id', 'vendor_name'])
                ->map(fn (VendorProfile $vendor): array => ['vendor_id' => $vendor->id, 'vendor_name' => $vendor->vendor_name])
                ->all(),
        ];
    }

    /**
     * The charity's links in the Partners shape: approved first, then pending, by vendor name.
     * With `$approvedOnly` it is the linked-vendors tab of Charity Settings (B8).
     *
     * @return list<array{vendor_id: int, vendor_name: ?string, address: ?string, priority_order: ?int, pending: bool, food_ready: int, pick_up_mode: string, days: list<string>, standing_pickup_start: ?string, standing_pickup_end: ?string}>
     */
    public function links(CharityProfile $charity, bool $approvedOnly = false): array
    {
        $statuses = $approvedOnly
            ? [LinkStatus::Approved->value]
            : [LinkStatus::Pending->value, LinkStatus::Approved->value];

        $links = $charity->vendorLinks()
            ->whereIn('status', $statuses)
            ->with('vendor:id,vendor_name,address')
            ->get()
            ->sortBy(fn (VendorCharityLink $link): string => ($link->status === LinkStatus::Pending ? '1' : '0').$link->vendor?->vendor_name)
            ->values();

        $foodReady = $this->foodReadyCounts($links->pluck('vendor_id')->all());

        return $links->map(fn (VendorCharityLink $link): array => [
            'vendor_id' => $link->vendor_id,
            'vendor_name' => $link->vendor?->vendor_name,
            'address' => $link->vendor?->address,
            'priority_order' => $link->priority_order,
            'pending' => $link->status === LinkStatus::Pending,
            'food_ready' => (int) ($foodReady[$link->vendor_id] ?? 0),
            'pick_up_mode' => $link->pick_up_mode->value,
            'days' => $link->pickup_days ?? [],
            'standing_pickup_start' => self::clock($link->standing_pickup_start),
            'standing_pickup_end' => self::clock($link->standing_pickup_end),
        ])->all();
    }

    /**
     * Live listings per vendor (still claimable, pickup window not over): one grouped query.
     *
     * @param  list<int>  $vendorIds
     * @return array<int, int>
     */
    private function foodReadyCounts(array $vendorIds): array
    {
        if ($vendorIds === []) {
            return [];
        }

        return Listing::query()
            ->whereIn('vendor_id', $vendorIds)
            ->whereIn('listing_status', array_map(fn (ListingStatus $status): string => $status->value, ListingStatus::claimable()))
            ->where('pickup_end', '>', now())
            ->groupBy('vendor_id')
            ->selectRaw('vendor_id, count(*) as total')
            ->pluck('total', 'vendor_id')
            ->all();
    }

    /**
     * `19:00:00` (MySQL time) becomes `19:00`, the format the frontend sends and shows.
     */
    public static function clock(?string $time): ?string
    {
        return $time === null ? null : substr($time, 0, 5);
    }
}
