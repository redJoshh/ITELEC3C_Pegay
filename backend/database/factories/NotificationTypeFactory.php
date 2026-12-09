<?php

namespace Database\Factories;

use App\Models\NotificationType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationType>
 */
class NotificationTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(3),
            'name' => ucfirst(fake()->words(4, true)),
            'role' => null,
        ];
    }

    public function forVendors(): static
    {
        return $this->state(fn (): array => ['role' => 'vendor']);
    }
}
