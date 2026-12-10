<?php

namespace App\Actions\Accounts;

use App\Actions\Partners\CharityPartnersView;
use App\Actions\Partners\VendorPartnersView;
use App\Enums\ClaimStatus;
use App\Enums\PickUpMode;
use App\Models\CharityProfile;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A11: the Settings pages, in the shapes of `charity.jsx` `getCharitySettings` and
 * `vendor.jsx` `getVendorSettings`. Partner data comes from Dev B's B7/B8 views.
 */
class SettingsPage
{
    public function __construct(
        private CharityPartnersView $charityPartnersView,
        private VendorPartnersView $vendorPartnersView,
        private NotificationSettings $notificationSettings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forCharity(User $user, CharityProfile $charity): array
    {
        $links = $this->charityPartnersView->links($charity, approvedOnly: true);

        return [
            'organization' => [
                'charity_name' => $charity->charity_name,
                'registration_number' => $charity->registration_number,
                'organization_type' => $charity->organization_type,
                'service_area' => $charity->service_area,
            ],
            'contact' => [
                'full_name' => $user->full_name,
                'contact_role' => $charity->contact_role,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
            ],
            'links' => $links,
            'notifications' => $this->notificationSettings->list($user),
            'stats' => [
                'linked_vendors' => count($links),
                'standing_pickups' => count(array_filter($links, fn (array $link): bool => $link['pick_up_mode'] === PickUpMode::Standing->value)),
                'meals_this_month' => $this->mealsPickedUpThisMonth(fn (Builder $query) => $query->where('claims.user_id', $user->id)),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forVendor(User $user, VendorProfile $vendor): array
    {
        $partners = $this->vendorPartnersView->handle($vendor)['partners'];

        return [
            'business' => [
                'vendor_name' => $vendor->vendor_name,
                'phone' => $vendor->contact_number,
                'address' => $vendor->address,
                'description' => $vendor->description,
            ],
            'contact' => [
                'full_name' => $user->full_name,
                'email' => $user->email,
                'phone_number' => $user->phone_number,
            ],
            'is_verified' => $user->isVerified(),
            'partners' => $partners,
            'notifications' => $this->notificationSettings->list($user),
            'stats' => [
                'linked_charities' => count($partners),
                'standing_pickups' => count(array_filter($partners, fn (array $partner): bool => $partner['pick_up_mode'] === PickUpMode::Standing->value)),
                'meals_this_month' => $this->mealsPickedUpThisMonth(fn (Builder $query) => $query->where('listings.vendor_id', $vendor->id)),
            ],
        ];
    }

    /**
     * Servings (listing quantities) picked up since the start of this month, in one query.
     *
     * @param  callable(Builder): mixed  $scope
     */
    private function mealsPickedUpThisMonth(callable $scope): int
    {
        $query = DB::table('claims')
            ->join('listings', 'listings.id', '=', 'claims.listing_id')
            ->where('claims.status', ClaimStatus::PickedUp->value)
            ->where('claims.picked_up_at', '>=', now()->startOfMonth());

        $scope($query);

        return (int) $query->sum('listings.quantity');
    }
}
