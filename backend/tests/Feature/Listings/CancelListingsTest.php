<?php

namespace Tests\Feature\Listings;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * B1: POST /api/vendor/listings/cancel.
 */
class CancelListingsTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/vendor/listings/cancel';

    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->vendor = User::factory()->vendor()->create();
    }

    private function listing(?string $state = null): Listing
    {
        $factory = Listing::factory()->for($this->vendor->vendorProfile, 'vendor');

        return $state ? $factory->{$state}()->create() : $factory->create();
    }

    public function test_a_vendor_cancels_their_active_listings(): void
    {
        $priority = $this->listing('priority');
        $public = $this->listing('public');
        Sanctum::actingAs($this->vendor);

        $this->postJson(self::URL, ['listing_ids' => [$priority->id, $public->id]])
            ->assertOk()
            ->assertJsonCount(2, 'listings')
            ->assertJsonPath('listings.0.listing_status', 'cancelled')
            ->assertJsonPath('listings.0.status', 'cancelled')
            ->assertJsonPath('listings.1.status', 'cancelled')
            ->assertJsonStructure(['vendor', 'listings', 'claims', 'partners', 'stats', 'server_time']);

        foreach ([$priority, $public] as $listing) {
            $listing->refresh();
            $this->assertSame(ListingStatus::Cancelled, $listing->listing_status);
            $this->assertNotNull($listing->cancelled_at);
        }
    }

    public function test_open_claims_on_a_cancelled_listing_are_cancelled(): void
    {
        $listing = $this->listing('claimed');
        $pending = Claim::factory()->for($listing)->create();
        $accepted = Claim::factory()->for($listing)->accepted()->create();
        Sanctum::actingAs($this->vendor);

        $this->postJson(self::URL, ['listing_ids' => [$listing->id]])
            ->assertOk()
            ->assertJsonPath('listings.0.listing_status', 'cancelled')
            ->assertJsonPath('listings.0.claim', null)
            ->assertJsonMissingPath('listings.0.pickup_code');

        foreach ([$pending, $accepted] as $claim) {
            $claim->refresh();
            $this->assertSame(ClaimStatus::Cancelled, $claim->status);
            $this->assertNotNull($claim->cancelled_at);
        }
    }

    public function test_closed_listings_are_skipped(): void
    {
        $pickedUp = $this->listing('pickedUp');
        $expired = $this->listing('expired');
        $cancelled = $this->listing('cancelled');
        $pastWindow = Listing::factory()->for($this->vendor->vendorProfile, 'vendor')->public()
            ->create(['pickup_start' => now()->subHours(2), 'pickup_end' => now()->subMinute()]);
        Sanctum::actingAs($this->vendor);

        $this->postJson(self::URL, ['listing_ids' => [$pickedUp->id, $expired->id, $cancelled->id, $pastWindow->id]])
            ->assertOk()
            ->assertJsonPath('stats.active', 0);

        $this->assertSame(ListingStatus::PickedUp, $pickedUp->refresh()->listing_status);
        $this->assertSame(ListingStatus::Expired, $expired->refresh()->listing_status);
        $this->assertSame(ListingStatus::Public, $pastWindow->refresh()->listing_status);
    }

    public function test_another_vendors_listings_are_not_touched(): void
    {
        $mine = $this->listing('public');
        $theirs = Listing::factory()->public()->create();
        Sanctum::actingAs($this->vendor);

        $this->postJson(self::URL, ['listing_ids' => [$mine->id, $theirs->id]])
            ->assertOk()
            ->assertJsonCount(1, 'listings')
            ->assertJsonPath('listings.0.listing_id', $mine->id)
            ->assertJsonPath('listings.0.status', 'cancelled');

        $this->assertSame(ListingStatus::Public, $theirs->refresh()->listing_status);
    }

    public function test_listing_ids_are_validated(): void
    {
        Sanctum::actingAs($this->vendor);

        $this->postJson(self::URL, [])->assertUnprocessable()->assertJsonValidationErrors(['listing_ids']);
        $this->postJson(self::URL, ['listing_ids' => []])->assertUnprocessable()->assertJsonValidationErrors(['listing_ids']);
        $this->postJson(self::URL, ['listing_ids' => ['abc']])->assertUnprocessable()->assertJsonValidationErrors(['listing_ids.0']);
    }

    public function test_guests_and_other_roles_cannot_cancel(): void
    {
        $listing = $this->listing('public');

        $this->postJson(self::URL, ['listing_ids' => [$listing->id]])->assertUnauthorized();

        Sanctum::actingAs(User::factory()->charity()->create());
        $this->postJson(self::URL, ['listing_ids' => [$listing->id]])->assertForbidden();

        Sanctum::actingAs(User::factory()->recipient()->create());
        $this->postJson(self::URL, ['listing_ids' => [$listing->id]])->assertForbidden();

        $this->assertSame(ListingStatus::Public, $listing->refresh()->listing_status);
    }

    public function test_a_vendor_whose_verification_was_revoked_can_still_cancel(): void
    {
        $listing = $this->listing('public');
        $this->vendor->forceFill(['verification_status' => 'rejected'])->save();
        Sanctum::actingAs($this->vendor);

        $this->postJson(self::URL, ['listing_ids' => [$listing->id]])->assertOk()->assertJsonPath('listings.0.status', 'cancelled');
        $this->assertSame(ListingStatus::Cancelled, $listing->refresh()->listing_status);
    }
}
