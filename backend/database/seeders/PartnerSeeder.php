<?php

namespace Database\Seeders;

use App\Enums\LinkStatus;
use App\Enums\PickUpMode;
use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Database\Seeder;

/**
 * Vendor-charity partnerships from seed.jsx (vendor_charity_links + pick_ups).
 */
class PartnerSeeder extends Seeder
{
    public function run(): void
    {
        $bayanihan = CharityProfile::where('charity_name', 'Bayanihan Care Network')->firstOrFail();
        $helpingHands = CharityProfile::where('charity_name', 'Helping Hands Philippines')->firstOrFail();
        $everyDay = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

        $this->link('Green Leaf Bakery', $bayanihan, LinkStatus::Approved, 1, PickUpMode::Standing, $everyDay, '19:00', '19:30');
        $this->link('Corner Deli Market', $bayanihan, LinkStatus::Approved, 1, PickUpMode::Manual);
        $this->link('Sunrise Grocery', $bayanihan, LinkStatus::Approved, 1, PickUpMode::Standing, $weekdays, '17:30', '18:00');
        $this->link('Green Leaf Bakery', $helpingHands, LinkStatus::Pending, null, PickUpMode::Manual);
    }

    /**
     * @param  list<string>|null  $days
     */
    private function link(
        string $vendorName,
        CharityProfile $charity,
        LinkStatus $status,
        ?int $priorityOrder,
        PickUpMode $mode,
        ?array $days = null,
        ?string $start = null,
        ?string $end = null,
    ): void {
        VendorCharityLink::forceCreate([
            'vendor_id' => VendorProfile::where('vendor_name', $vendorName)->firstOrFail()->id,
            'charity_id' => $charity->id,
            'status' => $status,
            'priority_order' => $priorityOrder,
            'approved_at' => $status === LinkStatus::Approved ? now()->subMonth() : null,
            'pick_up_mode' => $mode,
            'pickup_days' => $days,
            'standing_pickup_start' => $start,
            'standing_pickup_end' => $end,
        ]);
    }
}
