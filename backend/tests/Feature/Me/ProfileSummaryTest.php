<?php

namespace Tests\Feature\Me;

use App\Actions\Accounts\ProfileSummary;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A10: GET /api/me/profile-summary.
 */
class ProfileSummaryTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/me/profile-summary';

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeSecond();
    }

    public function test_a_recipient_sees_completed_claims_on_time_rate_meals_and_no_shows(): void
    {
        $recipient = User::factory()->create(['created_at' => now()->subDays(95)]);

        $this->claimWithQuantity($recipient, 10, 'pickedUp');
        $this->claimWithQuantity($recipient, 5, 'pickedUp');
        $this->claimWithQuantity($recipient, 7, 'pickedUp');
        $this->claimWithQuantity($recipient, 40, 'noShow');
        Claim::factory()->cancelled()->for($recipient)->create();
        Claim::factory()->pickedUp()->create();
        Sanctum::actingAs($recipient);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('stats', [
                'claims_completed' => 3,
                'on_time_rate' => 75,
                'meals' => 22,
                'no_shows' => 1,
                'months_active' => 3,
            ])
            ->assertJsonPath('organization', null);
    }

    public function test_a_new_account_has_a_perfect_rate_and_no_activity(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('stats.claims_completed', 0)
            ->assertJsonPath('stats.on_time_rate', 100)
            ->assertJsonPath('stats.months_active', 1)
            ->assertJsonPath('activity', []);
    }

    public function test_a_charity_sees_its_organization(): void
    {
        $charity = User::factory()->charity()->pending()->create();
        $charity->charityProfile->update(['charity_name' => 'Bayanihan Care Network']);
        Sanctum::actingAs($charity);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('organization', ['charity_name' => 'Bayanihan Care Network', 'is_verified' => false]);
    }

    public function test_activity_lists_the_five_newest_claims_in_the_frontends_wording(): void
    {
        $recipient = User::factory()->create();
        $vendor = VendorProfile::factory()->create(['vendor_name' => 'Green Leaf Bakery']);

        foreach (range(1, 6) as $daysAgo) {
            $listing = Listing::factory()->pickedUp()->for($vendor, 'vendor')->create(['food_name' => "Batch {$daysAgo}"]);

            Claim::factory()->pickedUp()->for($recipient)->create([
                'listing_id' => $listing->id,
                'claimed_at' => now()->subDays($daysAgo),
            ]);
        }

        $newest = Claim::factory()->accepted()
            ->for(Listing::factory()->claimed()->for($vendor, 'vendor')->create(['food_name' => 'Pandesal']))
            ->for($recipient)
            ->create(['claimed_at' => now()->subHours(3)]);
        Sanctum::actingAs($recipient);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(5, 'activity')
            ->assertJsonPath('activity.0.claim_id', $newest->id)
            ->assertJsonPath('activity.0.title', 'Claimed surplus from Green Leaf Bakery')
            ->assertJsonPath('activity.0.detail', 'Awaiting pickup · Pandesal')
            ->assertJsonPath('activity.0.when', '3hrs ago')
            ->assertJsonPath('activity.1.detail', 'Picked up on time · Batch 1')
            ->assertJsonPath('activity.1.when', 'Yesterday')
            ->assertJsonPath('activity.4.when', '4 days ago');
    }

    public function test_time_ago_matches_the_frontend(): void
    {
        $this->assertSame('Just now', ProfileSummary::timeAgo(now()->subMinutes(59)));
        $this->assertSame('1hrs ago', ProfileSummary::timeAgo(now()->subMinutes(61)));
        $this->assertSame('23hrs ago', ProfileSummary::timeAgo(now()->subHours(23)));
        $this->assertSame('Yesterday', ProfileSummary::timeAgo(now()->subHours(47)));
        $this->assertSame('2 days ago', ProfileSummary::timeAgo(now()->subHours(48)));
    }

    public function test_repeat_polls_get_a_304_when_nothing_changed(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $etag = $this->getJson(self::URL)->assertOk()->headers->get('ETag');

        $this->getJson(self::URL, ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_vendors_and_admins_get_403_and_guests_get_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();

        Sanctum::actingAs(User::factory()->vendor()->create());
        $this->getJson(self::URL)->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson(self::URL)->assertForbidden();
    }

    private function claimWithQuantity(User $claimer, int $quantity, string $state): void
    {
        $listingState = $state === 'pickedUp' ? 'pickedUp' : 'expired';
        $listing = Listing::factory()->{$listingState}()->create(['quantity' => $quantity]);

        // The pickedUp()/noShow() states bring their own listing_id, so the listing is passed to create(), which wins over states.
        Claim::factory()->{$state}()->for($claimer)->create(['listing_id' => $listing->id]);
    }
}
