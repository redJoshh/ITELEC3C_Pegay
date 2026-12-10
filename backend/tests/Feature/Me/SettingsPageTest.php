<?php

namespace Tests\Feature\Me;

use App\Models\Claim;
use App\Models\Listing;
use App\Models\NotificationType;
use App\Models\User;
use App\Models\VendorCharityLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A11: GET /api/me/charity-settings and /api/me/vendor-settings.
 */
class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
    }

    public function test_a_charity_gets_its_whole_settings_page(): void
    {
        $charity = User::factory()->charity()->create(['full_name' => 'Lauryan Amigo']);
        $charity->charityProfile->update(['charity_name' => 'Bayanihan Care Network', 'contact_role' => 'Operations Lead']);

        $standingVendor = User::factory()->vendor()->create();
        $manualVendor = User::factory()->vendor()->create();
        $pendingVendor = User::factory()->vendor()->create();
        VendorCharityLink::factory()->for($standingVendor->vendorProfile, 'vendor')->for($charity->charityProfile, 'charity')->approved(1)->standing()->create();
        VendorCharityLink::factory()->for($manualVendor->vendorProfile, 'vendor')->for($charity->charityProfile, 'charity')->approved(1)->create();
        VendorCharityLink::factory()->for($pendingVendor->vendorProfile, 'vendor')->for($charity->charityProfile, 'charity')->create();

        $this->pickedUpClaim($charity, $standingVendor, quantity: 12, pickedUpAt: now()->subDay());
        $this->pickedUpClaim($charity, $standingVendor, quantity: 50, pickedUpAt: now()->subMonth());

        NotificationType::factory()->create();
        NotificationType::factory()->forVendors()->create();
        Sanctum::actingAs($charity);

        $this->getJson('/api/me/charity-settings')
            ->assertOk()
            ->assertJsonPath('organization.charity_name', 'Bayanihan Care Network')
            ->assertJsonPath('contact.full_name', 'Lauryan Amigo')
            ->assertJsonPath('contact.contact_role', 'Operations Lead')
            ->assertJsonCount(2, 'links')
            ->assertJsonCount(1, 'notifications')
            ->assertJsonPath('stats.linked_vendors', 2)
            ->assertJsonPath('stats.standing_pickups', 1)
            ->assertJsonPath('stats.meals_this_month', 12);
    }

    public function test_a_vendor_gets_its_whole_settings_page(): void
    {
        $vendor = User::factory()->vendor()->create(['full_name' => 'Ana Reyes']);
        $vendor->vendorProfile->update(['vendor_name' => 'Green Leaf Bakery', 'contact_number' => '+63 917 555 1001']);

        $partner = User::factory()->charity()->create();
        VendorCharityLink::factory()->for($vendor->vendorProfile, 'vendor')->for($partner->charityProfile, 'charity')->approved(1)->standing()->create();

        $this->pickedUpClaim(User::factory()->create(), $vendor, quantity: 8, pickedUpAt: now()->subDays(2));
        $this->pickedUpClaim($partner, $vendor, quantity: 5, pickedUpAt: now()->subHours(3));

        NotificationType::factory()->forVendors()->count(2)->create();
        Sanctum::actingAs($vendor);

        $this->getJson('/api/me/vendor-settings')
            ->assertOk()
            ->assertJsonPath('business.vendor_name', 'Green Leaf Bakery')
            ->assertJsonPath('business.phone', '+63 917 555 1001')
            ->assertJsonPath('contact.full_name', 'Ana Reyes')
            ->assertJsonPath('is_verified', true)
            ->assertJsonCount(1, 'partners')
            ->assertJsonPath('partners.0.charity_id', $partner->charityProfile->id)
            ->assertJsonCount(2, 'notifications')
            ->assertJsonPath('stats.linked_charities', 1)
            ->assertJsonPath('stats.standing_pickups', 1)
            ->assertJsonPath('stats.meals_this_month', 13);
    }

    public function test_each_role_only_reaches_its_own_settings_page(): void
    {
        Sanctum::actingAs(User::factory()->vendor()->create());
        $this->getJson('/api/me/charity-settings')->assertForbidden();

        Sanctum::actingAs(User::factory()->charity()->create());
        $this->getJson('/api/me/vendor-settings')->assertForbidden();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/me/charity-settings')->assertForbidden();
        $this->getJson('/api/me/vendor-settings')->assertForbidden();
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/me/charity-settings')->assertUnauthorized();
        $this->getJson('/api/me/vendor-settings')->assertUnauthorized();
    }

    private function pickedUpClaim(User $claimer, User $vendor, int $quantity, mixed $pickedUpAt): Claim
    {
        $listing = Listing::factory()->pickedUp()->for($vendor->vendorProfile, 'vendor')->create(['quantity' => $quantity]);

        // The pickedUp() state brings its own listing_id, so the listing is passed to create(), which wins over states.
        return Claim::factory()->pickedUp()->for($claimer)->create(['listing_id' => $listing->id, 'picked_up_at' => $pickedUpAt]);
    }
}
