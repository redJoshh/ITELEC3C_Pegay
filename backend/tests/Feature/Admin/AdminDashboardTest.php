<?php

namespace Tests\Feature\Admin;

use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A7: GET /api/admin/dashboard.
 */
class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/admin/dashboard';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));
    }

    public function test_the_stat_cards_and_outcomes_come_from_real_data(): void
    {
        Listing::factory()->priority()->create();
        Listing::factory()->public()->create();
        Listing::factory()->public()->create(['pickup_end' => now()->subMinute()]);
        Listing::factory()->expired()->create();
        Listing::factory()->cancelled()->create();

        Claim::factory()->pickedUp()->for(User::factory()->charity()->create())->create();
        Claim::factory()->pickedUp()->for(User::factory()->create())->create();
        Claim::factory()->create();
        Claim::factory()->accepted()->create();
        Claim::factory()->for(Listing::factory()->claimed()->create(['pickup_end' => now()->subMinute()]))->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('stats', [
                'active_listings' => 2,
                'total_redirected' => 2,
                'claimed_by_charities' => 1,
                'pending_pickups' => 2,
            ])
            ->assertJsonPath('outcomes', ['picked_up' => 2, 'expired' => 1, 'cancelled' => 1])
            ->assertJsonStructure(['server_time']);
    }

    public function test_listings_over_time_covers_thirty_days_with_empty_days_as_zero(): void
    {
        Listing::factory()->count(2)->create(['created_at' => now()->subDays(2)]);
        Listing::factory()->create(['created_at' => now()]);
        Listing::factory()->create(['created_at' => now()->subDays(40)]);
        Sanctum::actingAs(User::factory()->admin()->create());

        $days = $this->getJson(self::URL)->assertOk()->json('listings_over_time');

        $this->assertCount(30, $days);
        $this->assertSame(['date' => '2026-11-16', 'count' => 0], $days[0]);
        $this->assertSame(['date' => '2026-12-13', 'count' => 2], $days[27]);
        $this->assertSame(['date' => '2026-12-15', 'count' => 1], $days[29]);
        $this->assertSame(3, array_sum(array_column($days, 'count')));
    }

    public function test_top_vendors_are_ranked_by_pickups_with_meals_and_partner_counts(): void
    {
        $bakery = VendorProfile::factory()->create(['vendor_name' => 'Green Leaf Bakery']);
        $deli = VendorProfile::factory()->create(['vendor_name' => 'Corner Deli Market']);
        $quiet = VendorProfile::factory()->create(['vendor_name' => 'No Pickups Yet']);

        $this->pickups($bakery, [10, 15]);
        $this->pickups($deli, [40]);
        Listing::factory()->public()->for($quiet, 'vendor')->create();

        VendorCharityLink::factory()->for($bakery, 'vendor')->approved(1)->create();
        VendorCharityLink::factory()->for($bakery, 'vendor')->approved(2)->create();
        VendorCharityLink::factory()->for($bakery, 'vendor')->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(2, 'top_vendors')
            ->assertJsonPath('top_vendors.0', [
                'vendor_id' => $bakery->id,
                'vendor_name' => 'Green Leaf Bakery',
                'meals' => 25,
                'donations' => 2,
                'charities' => 2,
            ])
            ->assertJsonPath('top_vendors.1.vendor_name', 'Corner Deli Market')
            ->assertJsonPath('top_vendors.1.charities', 0);
    }

    public function test_an_empty_system_returns_zeros(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('stats.active_listings', 0)
            ->assertJsonPath('outcomes.picked_up', 0)
            ->assertJsonPath('top_vendors', []);
    }

    public function test_other_roles_get_403_and_guests_get_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();

        foreach ([User::factory()->vendor()->create(), User::factory()->charity()->create(), User::factory()->create()] as $user) {
            Sanctum::actingAs($user);

            $this->getJson(self::URL)->assertForbidden();
        }
    }

    /**
     * @param  list<int>  $quantities
     */
    private function pickups(VendorProfile $vendor, array $quantities): void
    {
        foreach ($quantities as $quantity) {
            $listing = Listing::factory()->pickedUp()->for($vendor, 'vendor')->create(['quantity' => $quantity]);

            // The pickedUp() state brings its own listing_id, so the listing is passed to create(), which wins over states.
            Claim::factory()->pickedUp()->create(['listing_id' => $listing->id]);
        }
    }
}
