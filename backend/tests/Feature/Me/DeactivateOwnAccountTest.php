<?php

namespace Tests\Feature\Me;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A12: POST /api/me/deactivate.
 */
class DeactivateOwnAccountTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/me/deactivate';

    public function test_a_charity_deactivates_itself_keeping_its_history_and_links(): void
    {
        $charity = User::factory()->charity()->create();
        $vendor = User::factory()->vendor()->create();
        VendorCharityLink::factory()->for($vendor->vendorProfile, 'vendor')->for($charity->charityProfile, 'charity')->approved(1)->create();
        $pastClaim = Claim::factory()->pickedUp()->for($charity)->create();
        $token = $charity->createToken('pegay-spa')->plainTextToken;

        $this->withToken($token)->postJson(self::URL)->assertNoContent();

        $this->assertFalse($charity->fresh()->is_active);
        $this->assertSame(0, $charity->tokens()->count());
        $this->assertModelExists($pastClaim);
        $this->assertSame(1, $charity->charityProfile->vendorLinks()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => $charity->email, 'password' => 'password'])->assertForbidden();
    }

    public function test_an_open_claim_blocks_deactivation(): void
    {
        $recipient = User::factory()->create();
        Claim::factory()->accepted()->for($recipient)->create();
        Sanctum::actingAs($recipient);

        $this->postJson(self::URL)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You have food waiting for pickup. Pick it up or cancel the claim before deactivating your account.');

        $this->assertTrue($recipient->fresh()->is_active);
    }

    public function test_an_open_claim_whose_pickup_window_has_ended_does_not_block(): void
    {
        $recipient = User::factory()->create();
        $listing = Listing::factory()->claimed()->create(['pickup_end' => now()->subMinute()]);
        Claim::factory()->for($listing)->for($recipient)->create();
        Sanctum::actingAs($recipient);

        $this->postJson(self::URL)->assertNoContent();
    }

    public function test_a_vendor_deactivates_and_its_unclaimed_listings_are_cancelled(): void
    {
        $vendor = User::factory()->vendor()->create();
        $live = Listing::factory()->public()->for($vendor->vendorProfile, 'vendor')->create();
        $priority = Listing::factory()->priority()->for($vendor->vendorProfile, 'vendor')->create();
        $finished = Listing::factory()->pickedUp()->for($vendor->vendorProfile, 'vendor')->create();
        $otherVendorsListing = Listing::factory()->public()->create();
        Sanctum::actingAs($vendor);

        $this->postJson(self::URL)->assertNoContent();

        $this->assertFalse($vendor->fresh()->is_active);
        $this->assertSame(ListingStatus::Cancelled, $live->fresh()->listing_status);
        $this->assertSame(ListingStatus::Cancelled, $priority->fresh()->listing_status);
        $this->assertSame(ListingStatus::PickedUp, $finished->fresh()->listing_status);
        $this->assertSame(ListingStatus::Public, $otherVendorsListing->fresh()->listing_status);
    }

    public function test_a_vendor_with_someone_coming_for_food_is_blocked(): void
    {
        $vendor = User::factory()->vendor()->create();
        $listing = Listing::factory()->claimed()->for($vendor->vendorProfile, 'vendor')->create();
        $claim = Claim::factory()->for($listing)->create();
        Sanctum::actingAs($vendor);

        $this->postJson(self::URL)->assertUnprocessable();

        $this->assertTrue($vendor->fresh()->is_active);
        $this->assertSame(ListingStatus::Claimed, $listing->fresh()->listing_status);
        $this->assertSame(ClaimStatus::Pending, $claim->fresh()->status);
    }

    public function test_admins_cannot_deactivate_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson(self::URL)->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_guests_get_401(): void
    {
        $this->postJson(self::URL)->assertUnauthorized();
    }
}
