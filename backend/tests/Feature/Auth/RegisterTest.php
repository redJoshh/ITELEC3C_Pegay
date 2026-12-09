<?php

namespace Tests\Feature\Auth;

use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * A4: POST /api/auth/register with ID (and permit) upload.
 */
class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/auth/register';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        foreach ([RoleName::Vendor, RoleName::Charity, RoleName::Recipient, RoleName::Admin] as $role) {
            UserFactory::roleId($role);
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'role' => 'recipient',
            'full_name' => 'Juan Dela Cruz',
            'email' => 'juan@pegay.test',
            'phone_number' => '+63 917 000 0000',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'picture_with_id' => UploadedFile::fake()->create('id.jpg', 200, 'image/jpeg'),
        ], $overrides);
    }

    public function test_a_recipient_registers_as_pending_with_the_id_on_the_private_disk(): void
    {
        $this->post(self::URL, $this->payload(), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('user.role', 'recipient')
            ->assertJsonPath('user.verification_status', 'pending')
            ->assertJsonPath('user.is_verified', false)
            ->assertJsonPath('user.is_active', true);

        $user = User::where('email', 'juan@pegay.test')->firstOrFail();

        $this->assertSame(VerificationStatus::Pending, $user->verification_status);
        Storage::disk('local')->assertExists($user->picture_with_id);
        $this->assertNull($user->vendorProfile);
        $this->assertNull($user->charityProfile);
    }

    public function test_a_vendor_registers_with_a_permit_and_gets_a_vendor_profile(): void
    {
        $this->post(self::URL, $this->payload([
            'role' => 'vendor',
            'vendor_name' => 'Green Leaf Bakery',
            'address' => 'España Blvd, Manila',
            'permit' => UploadedFile::fake()->create('permit.pdf', 300, 'application/pdf'),
        ]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('user.vendor.vendor_name', 'Green Leaf Bakery');

        $profile = User::where('email', 'juan@pegay.test')->firstOrFail()->vendorProfile;

        $this->assertNotNull($profile);
        Storage::disk('local')->assertExists($profile->permit_path);
    }

    public function test_a_charity_registers_with_a_permit_and_gets_a_charity_profile(): void
    {
        $this->post(self::URL, $this->payload([
            'role' => 'charity',
            'charity_name' => 'Bayanihan Care Network',
            'permit' => UploadedFile::fake()->create('permit.png', 300, 'image/png'),
        ]), ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('user.charity.charity_name', 'Bayanihan Care Network');
    }

    public function test_vendors_and_charities_must_upload_a_permit(): void
    {
        $this->post(self::URL, $this->payload(['role' => 'vendor', 'vendor_name' => 'Green Leaf Bakery']), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permit');

        $this->post(self::URL, $this->payload(['role' => 'charity', 'charity_name' => 'Bayanihan']), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('permit');
    }

    public function test_nobody_can_register_as_an_admin(): void
    {
        $this->post(self::URL, $this->payload(['role' => 'admin']), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'juan@pegay.test']);
    }

    public function test_a_sign_up_form_cannot_mark_its_own_account_verified(): void
    {
        $this->post(self::URL, $this->payload([
            'verification_status' => 'verified',
            'no_show_count' => 0,
        ]), ['Accept' => 'application/json'])->assertCreated();

        $this->assertSame(
            VerificationStatus::Pending,
            User::where('email', 'juan@pegay.test')->firstOrFail()->verification_status,
        );
    }

    public function test_the_id_must_be_an_image_or_pdf(): void
    {
        $this->post(self::URL, $this->payload([
            'picture_with_id' => UploadedFile::fake()->create('id.exe', 10, 'application/x-msdownload'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('picture_with_id');
    }

    public function test_the_id_must_be_at_most_five_megabytes(): void
    {
        $this->post(self::URL, $this->payload([
            'picture_with_id' => UploadedFile::fake()->create('id.pdf', 5121, 'application/pdf'),
        ]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('picture_with_id');
    }

    public function test_the_email_must_be_unique_and_the_password_confirmed(): void
    {
        User::factory()->create(['email' => 'juan@pegay.test']);

        $this->post(self::URL, $this->payload(['password_confirmation' => 'something-else']), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }
}
