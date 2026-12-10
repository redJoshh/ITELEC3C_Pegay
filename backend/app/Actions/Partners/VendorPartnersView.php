<?php

namespace App\Actions\Partners;

use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\VerificationStatus;
use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * B7: the partner slice of the vendor dashboard (`vendor.jsx` `getVendor`), the fields
 * `VendorPartners.jsx` reads: `partners` (approved, in priority order), `requests` (pending)
 * and `other_charities` (verified, active charities with no pending or approved link).
 *
 * Used by GET /vendor/partners, Dev A's vendor dashboard (A9) and vendor settings (A11).
 * Four queries in all, whatever the number of partners.
 */
class VendorPartnersView
{
    /**
     * @return array{partners: list<array<string, mixed>>, requests: list<array<string, mixed>>, other_charities: list<array<string, mixed>>}
     */
    public function handle(VendorProfile $vendor): array
    {
        $links = $vendor->charityLinks()
            ->whereIn('status', [LinkStatus::Pending->value, LinkStatus::Approved->value])
            ->with('charity.user')
            ->get();

        $approved = $links->where('status', LinkStatus::Approved)->sortBy('priority_order')->values();
        $pending = $links->where('status', LinkStatus::Pending)->sortBy('created_at')->values();
        $given = $this->pickupsByUser($vendor, $approved->map(fn (VendorCharityLink $link) => $link->charity?->user_id)->filter()->all());

        return [
            'partners' => $approved->map(function (VendorCharityLink $link) use ($given): array {
                $charity = $link->charity;
                $stats = $given[$charity->user_id] ?? null;

                return [
                    'charity_id' => $charity->id,
                    'charity_name' => $charity->charity_name,
                    'organization_type' => $charity->organization_type,
                    'service_area' => $charity->service_area,
                    'registration_number' => $charity->registration_number,
                    'is_verified' => (bool) $charity->user?->isVerified(),
                    'contact_name' => $charity->user?->full_name,
                    'contact_role' => $charity->contact_role,
                    'phone_number' => $charity->user?->phone_number,
                    'priority_order' => $link->priority_order,
                    'pick_up_mode' => $link->pick_up_mode->value,
                    'days' => $link->pickup_days ?? [],
                    'standing_pickup_start' => CharityPartnersView::clock($link->standing_pickup_start),
                    'standing_pickup_end' => CharityPartnersView::clock($link->standing_pickup_end),
                    'donations' => (int) ($stats->donations ?? 0),
                    'servings' => (int) ($stats->servings ?? 0),
                    'last_pickup' => isset($stats->last_pickup) ? Carbon::parse($stats->last_pickup) : null,
                ];
            })->all(),
            'requests' => $pending->map(fn (VendorCharityLink $link): array => [
                'charity_id' => $link->charity->id,
                'charity_name' => $link->charity->charity_name,
                'organization_type' => $link->charity->organization_type,
                'service_area' => $link->charity->service_area,
                'registration_number' => $link->charity->registration_number,
            ])->all(),
            'other_charities' => CharityProfile::query()
                ->whereNotIn('id', $links->pluck('charity_id')->all())
                ->whereHas('user', fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->where('verification_status', VerificationStatus::Verified->value))
                ->orderBy('charity_name')
                ->get(['id', 'charity_name', 'service_area'])
                ->map(fn (CharityProfile $charity): array => [
                    'charity_id' => $charity->id,
                    'charity_name' => $charity->charity_name,
                    'service_area' => $charity->service_area,
                ])->all(),
        ];
    }

    /**
     * Food each partner collected from this vendor: pickups, servings and the latest pickup.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, object{donations: int, servings: int, last_pickup: ?string}>
     */
    private function pickupsByUser(VendorProfile $vendor, array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return DB::table('claims')
            ->join('listings', 'listings.id', '=', 'claims.listing_id')
            ->where('listings.vendor_id', $vendor->id)
            ->where('claims.status', ClaimStatus::PickedUp->value)
            ->whereIn('claims.user_id', $userIds)
            ->groupBy('claims.user_id')
            ->selectRaw('claims.user_id, count(*) as donations, sum(listings.quantity) as servings, max(claims.picked_up_at) as last_pickup')
            ->get()
            ->keyBy('user_id')
            ->all();
    }
}
