<?php

namespace Database\Factories;

use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\CharityProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Default: a verified, active recipient. Roles are created on demand, so tests
 * do not need to run RoleSeeder first.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'role_id' => fn (): int => self::roleId(RoleName::Recipient),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'phone_number' => fake()->numerify('+63 9## ### ####'),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'verification_status' => VerificationStatus::Verified,
            'is_active' => true,
            'no_show_count' => 0,
            'restricted_until' => null,
        ];
    }

    public static function roleId(RoleName $role): int
    {
        return Role::firstOrCreate(['role_name' => $role->value])->id;
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId(RoleName::Admin)]);
    }

    public function recipient(): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId(RoleName::Recipient)]);
    }

    /**
     * A vendor user together with its vendor profile.
     */
    public function vendor(): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId(RoleName::Vendor)])
            ->afterCreating(function (User $user): void {
                if ($user->vendorProfile()->doesntExist()) {
                    VendorProfile::factory()->for($user)->create();
                }
            });
    }

    /**
     * A charity user together with its charity profile.
     */
    public function charity(): static
    {
        return $this->state(fn (): array => ['role_id' => self::roleId(RoleName::Charity)])
            ->afterCreating(function (User $user): void {
                if ($user->charityProfile()->doesntExist()) {
                    CharityProfile::factory()->for($user)->create();
                }
            });
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['verification_status' => VerificationStatus::Pending]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => ['verification_status' => VerificationStatus::Rejected]);
    }

    public function deactivated(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /**
     * Restricted after repeated no-shows (B11).
     */
    public function restricted(int $days = 1): static
    {
        return $this->state(fn (): array => [
            'no_show_count' => 1,
            'restricted_until' => now()->addDays($days),
        ]);
    }

    public function unverifiedEmail(): static
    {
        return $this->state(fn (): array => ['email_verified_at' => null]);
    }
}
