<?php

namespace App\Actions\Admin;

use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Enums\RoleName;
use App\Models\VendorProfile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A7: system-wide numbers for the admin Dashboard (`admin/Dashboard.jsx`).
 *
 * Every figure is one aggregate query (five in all), so the cost does not grow with the data:
 * - active listings: claimable (`priority`/`public`) and still inside their pickup window;
 * - total redirected: listings that were picked up;
 * - claimed by charities: pickups made by charity accounts;
 * - pending pickups: pending or accepted claims whose pickup window is still open.
 */
class AdminDashboard
{
    public const DAYS_OF_HISTORY = 30;

    public const TOP_VENDOR_COUNT = 5;

    /**
     * @return array{
     *     stats: array{active_listings: int, total_redirected: int, claimed_by_charities: int, pending_pickups: int},
     *     listings_over_time: list<array{date: string, count: int}>,
     *     outcomes: array{picked_up: int, expired: int, cancelled: int},
     *     top_vendors: list<array{vendor_id: int, vendor_name: string, meals: int, donations: int, charities: int}>
     * }
     */
    public function handle(): array
    {
        $listings = $this->listingCounts();
        $claims = $this->claimCounts();

        return [
            'stats' => [
                'active_listings' => $listings['active'],
                'total_redirected' => $listings['picked_up'],
                'claimed_by_charities' => $claims['charity_pickups'],
                'pending_pickups' => $claims['pending_pickups'],
            ],
            'listings_over_time' => $this->listingsOverTime(),
            'outcomes' => [
                'picked_up' => $listings['picked_up'],
                'expired' => $listings['expired'],
                'cancelled' => $listings['cancelled'],
            ],
            'top_vendors' => $this->topVendors(),
        ];
    }

    /**
     * @return array{active: int, picked_up: int, expired: int, cancelled: int}
     */
    private function listingCounts(): array
    {
        $row = DB::table('listings')
            ->selectRaw(
                'SUM(CASE WHEN listing_status IN (?, ?) AND pickup_end > ? THEN 1 ELSE 0 END) as active',
                [ListingStatus::Priority->value, ListingStatus::Public->value, now()],
            )
            ->selectRaw('SUM(CASE WHEN listing_status = ? THEN 1 ELSE 0 END) as picked_up', [ListingStatus::PickedUp->value])
            ->selectRaw('SUM(CASE WHEN listing_status = ? THEN 1 ELSE 0 END) as expired', [ListingStatus::Expired->value])
            ->selectRaw('SUM(CASE WHEN listing_status = ? THEN 1 ELSE 0 END) as cancelled', [ListingStatus::Cancelled->value])
            ->first();

        return [
            'active' => (int) ($row->active ?? 0),
            'picked_up' => (int) ($row->picked_up ?? 0),
            'expired' => (int) ($row->expired ?? 0),
            'cancelled' => (int) ($row->cancelled ?? 0),
        ];
    }

    /**
     * @return array{charity_pickups: int, pending_pickups: int}
     */
    private function claimCounts(): array
    {
        $row = DB::table('claims')
            ->join('listings', 'listings.id', '=', 'claims.listing_id')
            ->join('users', 'users.id', '=', 'claims.user_id')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->selectRaw(
                'SUM(CASE WHEN claims.status = ? AND roles.role_name = ? THEN 1 ELSE 0 END) as charity_pickups',
                [ClaimStatus::PickedUp->value, RoleName::Charity->value],
            )
            ->selectRaw(
                'SUM(CASE WHEN claims.status IN (?, ?) AND listings.pickup_end > ? THEN 1 ELSE 0 END) as pending_pickups',
                [ClaimStatus::Pending->value, ClaimStatus::Accepted->value, now()],
            )
            ->first();

        return [
            'charity_pickups' => (int) ($row->charity_pickups ?? 0),
            'pending_pickups' => (int) ($row->pending_pickups ?? 0),
        ];
    }

    /**
     * Listings posted per day for the last 30 days, oldest first, with empty days as 0.
     *
     * @return list<array{date: string, count: int}>
     */
    private function listingsOverTime(): array
    {
        $firstDay = now()->startOfDay()->subDays(self::DAYS_OF_HISTORY - 1);

        $counts = DB::table('listings')
            ->where('created_at', '>=', $firstDay)
            ->groupByRaw('DATE(created_at)')
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->pluck('total', 'day');

        return collect(range(0, self::DAYS_OF_HISTORY - 1))
            ->map(function (int $offset) use ($firstDay, $counts): array {
                $date = Carbon::parse($firstDay)->addDays($offset)->toDateString();

                return ['date' => $date, 'count' => (int) ($counts[$date] ?? 0)];
            })
            ->all();
    }

    /**
     * The vendors with the most pickups, with the meals they redirected and their approved partners.
     *
     * @return list<array{vendor_id: int, vendor_name: string, meals: int, donations: int, charities: int}>
     */
    private function topVendors(): array
    {
        $pickups = DB::table('claims')
            ->join('listings', 'listings.id', '=', 'claims.listing_id')
            ->where('claims.status', ClaimStatus::PickedUp->value)
            ->groupBy('listings.vendor_id')
            ->selectRaw('listings.vendor_id, COUNT(*) as donations, SUM(listings.quantity) as meals')
            ->orderByDesc('donations')
            ->orderByDesc('meals')
            ->orderBy('listings.vendor_id')
            ->limit(self::TOP_VENDOR_COUNT)
            ->get();

        $vendors = VendorProfile::query()
            ->whereKey($pickups->pluck('vendor_id')->all())
            ->withCount(['charityLinks as charities' => fn ($query) => $query->where('status', LinkStatus::Approved->value)])
            ->get(['id', 'vendor_name'])
            ->keyBy('id');

        return $pickups
            ->map(fn (object $row): array => [
                'vendor_id' => (int) $row->vendor_id,
                'vendor_name' => (string) $vendors->get($row->vendor_id)?->vendor_name,
                'meals' => (int) $row->meals,
                'donations' => (int) $row->donations,
                'charities' => (int) ($vendors->get($row->vendor_id)?->charities ?? 0),
            ])
            ->values()
            ->all();
    }
}
