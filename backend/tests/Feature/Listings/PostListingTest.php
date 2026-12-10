<?php

namespace Tests\Feature\Listings;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * B1: POST /api/vendor/listings.
 */
class PostListingTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/vendor/listings';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->freezeSecond();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'food_name' => 'Pandesal and Ensaymada',
            'food_description' => 'Fresh from this morning.',
            'notes' => 'Bring a bag.',
            'quantity' => 40,
            'pickup_start' => now()->toIso8601String(),
            'pickup_end' => now()->addHours(3)->toIso8601String(),
        ], $overrides);
    }

    private function vendor(): User
    {
        return User::factory()->vendor()->create();
    }

    private function linkCharity(User $vendor, string $state = 'approved', bool $charityActive = true): void
    {
        $charity = User::factory()->charity()->state(['is_active' => $charityActive])->create();
        $factory = VendorCharityLink::factory()->for($vendor->vendorProfile, 'vendor')->for($charity->charityProfile, 'charity');

        match ($state) {
            'approved' => $factory->approved()->create(),
            'declined' => $factory->declined()->create(),
            default => $factory->create(),
        };
    }

    public function test_a_vendor_without_partners_posts_straight_to_public(): void
    {
        $vendor = $this->vendor();
        Sanctum::actingAs($vendor);

        $response = $this->postJson(self::URL, $this->payload())
            ->assertCreated()
            ->assertJsonPath('listings.0.food_name', 'Pandesal and Ensaymada')
            ->assertJsonPath('listings.0.quantity', 40)
            ->assertJsonPath('listings.0.listing_status', 'public')
            ->assertJsonPath('listings.0.status', 'active')
            ->assertJsonPath('listings.0.priority_ends_at', null)
            ->assertJsonPath('listings.0.vendor_id', $vendor->vendorProfile->id)
            ->assertJsonStructure(['vendor', 'listings' => [['listing_id', 'pickup_start', 'pickup_end', 'created_at']], 'stats', 'server_time'])
            ->assertJsonMissingPath('listings.0.pickup_code');

        $listing = Listing::findOrFail($response->json('listings.0.listing_id'));
        $this->assertSame(ListingStatus::Public, $listing->listing_status);
        $this->assertNotNull($listing->opened_to_public_at);
        $this->assertNull($listing->priority_ends_at);
    }

    public function test_a_vendor_with_an_approved_active_partner_starts_in_priority(): void
    {
        $vendor = $this->vendor();
        $this->linkCharity($vendor);
        Sanctum::actingAs($vendor);
        $priorityEndsAt = now()->addHour();

        $response = $this->postJson(self::URL, $this->payload(['priority_ends_at' => $priorityEndsAt->toIso8601String()]))
            ->assertCreated()
            ->assertJsonPath('listings.0.listing_status', 'priority')
            ->assertJsonPath('listings.0.status', 'active');

        $listing = Listing::findOrFail($response->json('listings.0.listing_id'));
        $this->assertSame(ListingStatus::Priority, $listing->listing_status);
        $this->assertTrue($listing->priority_ends_at->equalTo($priorityEndsAt));
        $this->assertNull($listing->opened_to_public_at);
    }

    public function test_the_priority_window_defaults_to_the_configured_length(): void
    {
        $vendor = $this->vendor();
        $this->linkCharity($vendor);
        Sanctum::actingAs($vendor);

        $id = $this->postJson(self::URL, $this->payload())->assertCreated()->json('listings.0.listing_id');

        $this->assertTrue(Listing::findOrFail($id)->priority_ends_at->equalTo(now()->addMinutes(30)));
    }

    public function test_the_default_priority_window_never_passes_pickup_end(): void
    {
        $vendor = $this->vendor();
        $this->linkCharity($vendor);
        Sanctum::actingAs($vendor);

        $id = $this->postJson(self::URL, $this->payload(['pickup_end' => now()->addMinutes(10)->toIso8601String()]))
            ->assertCreated()
            ->json('listings.0.listing_id');

        $this->assertTrue(Listing::findOrFail($id)->priority_ends_at->equalTo(now()->addMinutes(10)));
    }

    public function test_pending_and_declined_links_do_not_count_as_partners(): void
    {
        $vendor = $this->vendor();
        $this->linkCharity($vendor, 'pending');
        $this->linkCharity($vendor, 'declined');
        Sanctum::actingAs($vendor);

        $this->postJson(self::URL, $this->payload())->assertCreated()->assertJsonPath('listings.0.listing_status', 'public');
    }

    public function test_an_approved_link_to_a_deactivated_charity_does_not_count(): void
    {
        $vendor = $this->vendor();
        $this->linkCharity($vendor, 'approved', charityActive: false);
        Sanctum::actingAs($vendor);

        $this->postJson(self::URL, $this->payload())->assertCreated()->assertJsonPath('listings.0.listing_status', 'public');
    }

    public function test_a_photo_is_stored_on_the_public_disk(): void
    {
        Sanctum::actingAs($this->vendor());

        $response = $this->post(self::URL, $this->payload(['photo' => UploadedFile::fake()->image('bread.jpg')]), ['Accept' => 'application/json'])
            ->assertCreated();

        $listing = Listing::findOrFail($response->json('listings.0.listing_id'));
        $this->assertNotNull($listing->photo_path);
        Storage::disk('public')->assertExists($listing->photo_path);
        $this->assertNotNull($response->json('listings.0.listing_photo_url'));
    }

    public function test_pickup_end_must_be_after_pickup_start(): void
    {
        Sanctum::actingAs($this->vendor());

        $this->postJson(self::URL, $this->payload([
            'pickup_start' => now()->addHours(2)->toIso8601String(),
            'pickup_end' => now()->addHour()->toIso8601String(),
        ]))->assertUnprocessable()->assertJsonValidationErrors(['pickup_end']);
    }

    public function test_priority_ends_at_cannot_be_after_pickup_end(): void
    {
        Sanctum::actingAs($this->vendor());

        $this->postJson(self::URL, $this->payload(['priority_ends_at' => now()->addHours(4)->toIso8601String()]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['priority_ends_at']);
    }

    public function test_required_fields_and_quantity_are_validated(): void
    {
        Sanctum::actingAs($this->vendor());

        $this->postJson(self::URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['food_name', 'quantity', 'pickup_start', 'pickup_end']);

        $this->postJson(self::URL, $this->payload(['quantity' => 0]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['quantity']);
    }

    public function test_the_photo_must_be_an_image(): void
    {
        Sanctum::actingAs($this->vendor());

        $this->post(self::URL, $this->payload(['photo' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf')]), ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photo']);
    }

    public function test_unverified_vendors_get_403(): void
    {
        Sanctum::actingAs(User::factory()->vendor()->pending()->create());

        $this->postJson(self::URL, $this->payload())->assertForbidden();
        $this->assertDatabaseCount('listings', 0);
    }

    public function test_deactivated_vendors_get_403(): void
    {
        Sanctum::actingAs(User::factory()->vendor()->deactivated()->create());

        $this->postJson(self::URL, $this->payload())->assertForbidden();
    }

    public function test_charities_and_recipients_cannot_post(): void
    {
        Sanctum::actingAs(User::factory()->charity()->create());
        $this->postJson(self::URL, $this->payload())->assertForbidden();

        Sanctum::actingAs(User::factory()->recipient()->create());
        $this->postJson(self::URL, $this->payload())->assertForbidden();

        $this->assertDatabaseCount('listings', 0);
    }

    public function test_guests_get_401(): void
    {
        $this->postJson(self::URL, $this->payload())->assertUnauthorized();
    }
}
