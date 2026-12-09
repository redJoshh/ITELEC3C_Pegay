<?php

namespace Database\Factories;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default: a listing in its partners-only priority window, closing in 3 hours.
 *
 * @extends Factory<Listing>
 */
class ListingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => VendorProfile::factory(),
            'food_name' => ucfirst(fake()->words(3, true)),
            'food_description' => fake()->sentence(),
            'notes' => fake()->optional()->sentence(),
            'quantity' => fake()->numberBetween(1, 40),
            'photo_path' => null,
            'pickup_start' => now(),
            'pickup_end' => now()->addHours(3),
            'priority_ends_at' => now()->addMinutes(30),
            'opened_to_public_at' => null,
            'listing_status' => ListingStatus::Priority,
            'cancelled_at' => null,
        ];
    }

    public function priority(): static
    {
        return $this->state(fn (): array => [
            'listing_status' => ListingStatus::Priority,
            'priority_ends_at' => now()->addMinutes(30),
            'opened_to_public_at' => null,
        ]);
    }

    public function public(): static
    {
        return $this->state(fn (): array => [
            'listing_status' => ListingStatus::Public,
            'priority_ends_at' => now()->subMinute(),
            'opened_to_public_at' => now()->subMinute(),
        ]);
    }

    public function claimed(): static
    {
        return $this->public()->state(fn (): array => ['listing_status' => ListingStatus::Claimed]);
    }

    public function pickedUp(): static
    {
        return $this->state(fn (): array => [
            'listing_status' => ListingStatus::PickedUp,
            'pickup_start' => now()->subHours(3),
            'pickup_end' => now()->subHour(),
            'priority_ends_at' => now()->subHours(3),
            'opened_to_public_at' => now()->subHours(3),
        ]);
    }

    /**
     * The pickup window closed and nobody came.
     */
    public function expired(): static
    {
        return $this->state(fn (): array => [
            'listing_status' => ListingStatus::Expired,
            'pickup_start' => now()->subHours(3),
            'pickup_end' => now()->subHour(),
            'priority_ends_at' => now()->subHours(3),
            'opened_to_public_at' => now()->subHours(3),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (): array => [
            'listing_status' => ListingStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
