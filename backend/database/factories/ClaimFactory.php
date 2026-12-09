<?php

namespace Database\Factories;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default: a fresh claim waiting for the vendor to accept it. The factory does
 * not change the listing; pair it with a matching ListingFactory state.
 *
 * @extends Factory<Claim>
 */
class ClaimFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'listing_id' => Listing::factory()->claimed(),
            'user_id' => User::factory(),
            'status' => ClaimStatus::Pending,
            'pickup_code' => fake()->numerify('####'),
            'code_attempts' => 0,
            'is_auto' => false,
            'claimed_at' => now(),
            'hold_expires_at' => now()->addMinutes(30),
            'accepted_at' => null,
            'picked_up_at' => null,
            'cancelled_at' => null,
        ];
    }

    public function accepted(): static
    {
        return $this->state(fn (): array => [
            'status' => ClaimStatus::Accepted,
            'accepted_at' => now(),
        ]);
    }

    public function pickedUp(): static
    {
        return $this->state(fn (): array => [
            'listing_id' => Listing::factory()->pickedUp(),
            'status' => ClaimStatus::PickedUp,
            'claimed_at' => now()->subHours(2),
            'accepted_at' => now()->subHours(2),
            'picked_up_at' => now()->subHour(),
            'hold_expires_at' => null,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'listing_id' => Listing::factory()->public(),
            'status' => ClaimStatus::Cancelled,
            'cancelled_at' => now(),
            'hold_expires_at' => null,
        ]);
    }

    public function noShow(): static
    {
        return $this->state(fn (): array => [
            'listing_id' => Listing::factory()->expired(),
            'status' => ClaimStatus::NoShow,
            'claimed_at' => now()->subHours(3),
            'accepted_at' => now()->subHours(3),
            'hold_expires_at' => null,
        ]);
    }

    /**
     * Created automatically by a standing pickup arrangement (B9).
     */
    public function auto(): static
    {
        return $this->state(fn (): array => ['is_auto' => true]);
    }
}
