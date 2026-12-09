<?php

namespace Tests\Feature\Me;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A11: PUT /api/me/charity/organization, /me/charity/contact, /me/vendor/business and /me/vendor/contact.
 */
class OrganizationSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_charity_updates_its_organization(): void
    {
        $charity = User::factory()->charity()->create();
        Sanctum::actingAs($charity);

        $this->putJson('/api/me/charity/organization', [
            'charity_name' => 'Bayanihan Care Network',
            'registration_number' => 'SEC-2020-00123',
            'organization_type' => 'Food bank',
            'service_area' => 'Sampaloc, Manila',
        ])
            ->assertOk()
            ->assertExactJson(['data' => [
                'charity_name' => 'Bayanihan Care Network',
                'registration_number' => 'SEC-2020-00123',
                'organization_type' => 'Food bank',
                'service_area' => 'Sampaloc, Manila',
            ]]);

        $this->assertDatabaseHas('charity_profiles', ['user_id' => $charity->id, 'charity_name' => 'Bayanihan Care Network']);
    }

    public function test_the_organization_needs_a_name_and_a_known_type(): void
    {
        Sanctum::actingAs(User::factory()->charity()->create());

        $this->putJson('/api/me/charity/organization', ['charity_name' => '', 'organization_type' => 'Secret society'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['charity_name', 'organization_type']);
    }

    public function test_a_charity_updates_its_contact_including_the_contact_role(): void
    {
        $charity = User::factory()->charity()->create();
        Sanctum::actingAs($charity);

        $this->putJson('/api/me/charity/contact', [
            'full_name' => 'Lauryan Amigo',
            'contact_role' => 'Operations Lead',
            'email' => 'lauryan@pegay.test',
            'phone_number' => '+63 917 482 1356',
        ])
            ->assertOk()
            ->assertJsonPath('data.email', 'lauryan@pegay.test')
            ->assertJsonPath('data.charity.contact_role', 'Operations Lead');
    }

    public function test_a_vendor_updates_its_business_and_phone_is_saved_as_the_contact_number(): void
    {
        $vendor = User::factory()->vendor()->create();
        Sanctum::actingAs($vendor);

        $this->putJson('/api/me/vendor/business', [
            'vendor_name' => 'Green Leaf Bakery',
            'phone' => '+63 917 555 1001',
            'address' => 'España Blvd, Sampaloc',
            'description' => 'Breads baked daily.',
        ])
            ->assertOk()
            ->assertJsonPath('data.vendor.vendor_name', 'Green Leaf Bakery');

        $this->assertDatabaseHas('vendor_profiles', [
            'user_id' => $vendor->id,
            'vendor_name' => 'Green Leaf Bakery',
            'contact_number' => '+63 917 555 1001',
            'address' => 'España Blvd, Sampaloc',
        ]);
    }

    public function test_a_vendor_updates_its_contact_and_the_email_must_be_free(): void
    {
        $taken = User::factory()->create();
        Sanctum::actingAs(User::factory()->vendor()->create());

        $this->putJson('/api/me/vendor/contact', ['full_name' => 'Ana Reyes', 'email' => $taken->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->putJson('/api/me/vendor/contact', ['full_name' => 'Ana Reyes', 'email' => 'ana@pegay.test', 'phone_number' => null])
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Ana Reyes');
    }

    public function test_each_role_can_only_use_its_own_settings(): void
    {
        Sanctum::actingAs(User::factory()->vendor()->create());
        $this->putJson('/api/me/charity/organization', ['charity_name' => 'X'])->assertForbidden();
        $this->putJson('/api/me/charity/contact', ['full_name' => 'X', 'email' => 'x@pegay.test'])->assertForbidden();

        Sanctum::actingAs(User::factory()->charity()->create());
        $this->putJson('/api/me/vendor/business', ['vendor_name' => 'X'])->assertForbidden();
        $this->putJson('/api/me/vendor/contact', ['full_name' => 'X', 'email' => 'x@pegay.test'])->assertForbidden();

        Sanctum::actingAs(User::factory()->create());
        $this->putJson('/api/me/charity/organization', ['charity_name' => 'X'])->assertForbidden();
        $this->putJson('/api/me/vendor/business', ['vendor_name' => 'X'])->assertForbidden();
    }

    public function test_guests_get_401(): void
    {
        $this->putJson('/api/me/charity/organization', [])->assertUnauthorized();
        $this->putJson('/api/me/vendor/business', [])->assertUnauthorized();
    }
}
