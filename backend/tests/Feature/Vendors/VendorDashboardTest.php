<?php

namespace Tests\Feature\Vendors;

use App\Models\Claim;
use App\Models\Follow;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A8 + A9: GET /api/vendor/dashboard.
 */
class VendorDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/vendor/dashboard';

    private User $vendor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
        $this->vendor = User::factory()->vendor()->create();
        $this->vendor->vendorProfile->update(['vendor_name' => 'Green Leaf Bakery', 'contact_number' => '+63 917 555 1001']);
    }

    public function test_it_returns_the_whole_vendor_dashboard_shape(): void
    {
        Sanctum::actingAs($this->vendor);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonStructure([
                'vendor' => ['vendor_id', 'user_id', 'vendor_name', 'phone', 'address', 'description', 'lat', 'lng', 'is_verified', 'is_active'],
                'listings', 'claims', 'partners', 'requests', 'other_charities', 'followers',
                'meals' => ['charity', 'others'],
                'stats' => ['active', 'redirected', 'by_charity', 'pending'],
                'server_time',
            ])
            ->assertJsonPath('vendor.vendor_name', 'Green Leaf Bakery')
            ->assertJsonPath('vendor.phone', '+63 917 555 1001');
    }

    public function test_listings_carry_the_tab_status_and_their_current_claim(): void
    {
        $active = $this->listing('public');
        $forPickup = $this->listing('claimed');
        $holder = Claim::factory()->accepted()->create(['listing_id' => $forPickup->id]);
        $cancelled = $this->listing('cancelled');
        $staleOnOffer = $this->listing('public', ['pickup_end' => now()->subMinute()]);
        Listing::factory()->public()->create();
        Sanctum::actingAs($this->vendor);

        $listings = collect($this->getJson(self::URL)->assertOk()->json('listings'))->keyBy('listing_id');

        $this->assertCount(4, $listings);
        $this->assertSame('active', $listings[$active->id]['status']);
        $this->assertNull($listings[$active->id]['claim']);
        $this->assertSame('for_pickup', $listings[$forPickup->id]['status']);
        $this->assertSame($holder->id, $listings[$forPickup->id]['claim']['claim_id']);
        $this->assertSame($holder->pickup_code, $listings[$forPickup->id]['claim']['pickup_code']);
        $this->assertSame('cancelled', $listings[$cancelled->id]['status']);
        $this->assertSame('expired', $listings[$staleOnOffer->id]['status']);
    }

    public function test_claim_history_shows_every_claim_with_code_priority_and_state(): void
    {
        $partner = User::factory()->charity()->create();
        VendorCharityLink::factory()->for($this->vendor->vendorProfile, 'vendor')->for($partner->charityProfile, 'charity')->approved(1)->create();
        $otherCharity = User::factory()->charity()->create();
        $recipient = User::factory()->create();

        $fromPartner = Claim::factory()->pickedUp()->for($partner)->create(['listing_id' => $this->listing('pickedUp')->id]);
        $fromCharity = Claim::factory()->accepted()->for($otherCharity)->create(['listing_id' => $this->listing('claimed')->id]);
        $declined = Claim::factory()->for($recipient)->create(['listing_id' => $this->listing('public')->id, 'status' => 'declined']);
        Claim::factory()->create();
        Sanctum::actingAs($this->vendor);

        $claims = collect($this->getJson(self::URL)->assertOk()->json('claims'))->keyBy('claim_id');

        $this->assertCount(3, $claims);
        $this->assertSame('high', $claims[$fromPartner->id]['priority']);
        $this->assertSame('picked_up', $claims[$fromPartner->id]['state']);
        $this->assertSame('med', $claims[$fromCharity->id]['priority']);
        $this->assertSame($fromCharity->pickup_code, $claims[$fromCharity->id]['pickup_code']);
        $this->assertSame('low', $claims[$declined->id]['priority']);
        $this->assertSame('cancelled', $claims[$declined->id]['state']);
    }

    public function test_stats_meals_partners_and_followers(): void
    {
        $partner = User::factory()->charity()->create();
        VendorCharityLink::factory()->for($this->vendor->vendorProfile, 'vendor')->for($partner->charityProfile, 'charity')->approved(1)->create();
        $requester = User::factory()->charity()->create();
        VendorCharityLink::factory()->for($this->vendor->vendorProfile, 'vendor')->for($requester->charityProfile, 'charity')->create();

        $this->listing('public');
        $this->listing('priority');
        Claim::factory()->accepted()->create(['listing_id' => $this->listing('claimed')->id]);
        Claim::factory()->pickedUp()->for($partner)->create(['listing_id' => $this->listing('pickedUp', ['quantity' => 12])->id]);
        Claim::factory()->pickedUp()->create(['listing_id' => $this->listing('pickedUp', ['quantity' => 5])->id]);

        Follow::factory()->count(2)->for($this->vendor->vendorProfile, 'vendor')->create();
        Sanctum::actingAs($this->vendor);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('stats', ['active' => 2, 'redirected' => 2, 'by_charity' => 1, 'pending' => 1])
            ->assertJsonPath('meals', ['charity' => 12, 'others' => 5])
            ->assertJsonPath('followers', 2)
            ->assertJsonCount(1, 'partners')
            ->assertJsonPath('partners.0.charity_id', $partner->charityProfile->id)
            ->assertJsonCount(1, 'requests')
            ->assertJsonPath('requests.0.charity_id', $requester->charityProfile->id);
    }

    public function test_an_unverified_vendor_can_still_open_the_dashboard(): void
    {
        $pendingVendor = User::factory()->vendor()->pending()->create();
        Sanctum::actingAs($pendingVendor);

        $this->getJson(self::URL)->assertOk()->assertJsonPath('vendor.is_verified', false);
    }

    public function test_repeat_polls_get_a_304_when_nothing_changed(): void
    {
        Sanctum::actingAs($this->vendor);

        $etag = $this->getJson(self::URL)->assertOk()->headers->get('ETag');

        $this->getJson(self::URL, ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_other_roles_get_403_and_guests_get_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();

        foreach ([User::factory()->charity()->create(), User::factory()->create(), User::factory()->admin()->create()] as $user) {
            Sanctum::actingAs($user);

            $this->getJson(self::URL)->assertForbidden();
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function listing(string $state, array $attributes = []): Listing
    {
        return Listing::factory()->{$state}()->for($this->vendor->vendorProfile, 'vendor')->create($attributes);
    }
}
