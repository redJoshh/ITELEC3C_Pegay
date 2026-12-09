<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Models\CharityProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CharityProfile>
 */
class CharityProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => fn (): int => User::factory()->state(['role_id' => UserFactory::roleId(RoleName::Charity)])->create()->id,
            'charity_name' => fake()->company().' Foundation',
            'registration_number' => fake()->numerify('NGO-#####'),
            'organization_type' => fake()->randomElement(['Registered nonprofit', 'Community organization']),
            'service_area' => 'Sampaloc, Manila',
            'contact_role' => fake()->randomElement(['Operations Lead', 'Volunteer Lead']),
            'permit_path' => 'verifications/permits/'.fake()->uuid().'.jpg',
        ];
    }
}
