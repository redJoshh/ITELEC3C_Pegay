<?php

namespace Database\Factories;

use App\Enums\LinkStatus;
use App\Enums\PickUpMode;
use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default: a pending partnership request with manual pickup.
 *
 * @extends Factory<VendorCharityLink>
 */
class VendorCharityLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => VendorProfile::factory(),
            'charity_id' => CharityProfile::factory(),
            'status' => LinkStatus::Pending,
            'priority_order' => null,
            'approved_at' => null,
            'pick_up_mode' => PickUpMode::Manual,
            'pickup_days' => null,
            'standing_pickup_start' => null,
            'standing_pickup_end' => null,
        ];
    }

    public function approved(int $priorityOrder = 1): static
    {
        return $this->state(fn (): array => [
            'status' => LinkStatus::Approved,
            'priority_order' => $priorityOrder,
            'approved_at' => now(),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (): array => ['status' => LinkStatus::Declined]);
    }

    /**
     * @param  list<string>  $days
     */
    public function standing(array $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], string $start = '17:30', string $end = '18:00'): static
    {
        return $this->state(fn (): array => [
            'pick_up_mode' => PickUpMode::Standing,
            'pickup_days' => $days,
            'standing_pickup_start' => $start,
            'standing_pickup_end' => $end,
        ]);
    }
}
