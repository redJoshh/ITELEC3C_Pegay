<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Coordinates fall around Sampaloc, Manila, like the frontend demo data.
 *
 * @extends Factory<VendorProfile>
 */
class VendorProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fn (): int => User::factory()->state(['role_id' => UserFactory::roleId(RoleName::Vendor)])->create()->id,
            'vendor_name' => fake()->company(),
            'address' => fake()->streetAddress().', Sampaloc, Manila',
            'contact_number' => fake()->numerify('+63 9## ### ####'),
            'latitude' => fake()->randomFloat(7, 14.6050, 14.6150),
            'longitude' => fake()->randomFloat(7, 120.9840, 120.9940),
            'description' => fake()->sentence(),
            'permit_path' => 'verifications/permits/'.fake()->uuid().'.jpg',
        ];
    }
}
