<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_it_seeds_one_account_per_role_and_the_frontend_demo_emails(): void
    {
        $this->assertTrue(User::where('email', 'admin@pegay.test')->firstOrFail()->hasRole(RoleName::Admin));

        foreach (['recipient@pegay.test', 'restricted@pegay.test', 'charity@pegay.test', 'helpinghands@pegay.test', 'vendor1@pegay.test', 'vendor7@pegay.test'] as $email) {
            $this->assertDatabaseHas('users', ['email' => $email, 'verification_status' => VerificationStatus::Verified->value]);
        }
    }

    public function test_every_vendor_and_charity_has_a_profile(): void
    {
        User::with(['role', 'vendorProfile', 'charityProfile'])->get()->each(function (User $user): void {
            if ($user->hasRole(RoleName::Vendor)) {
                $this->assertNotNull($user->vendorProfile, "{$user->email} has no vendor profile");
            }

            if ($user->hasRole(RoleName::Charity)) {
                $this->assertNotNull($user->charityProfile, "{$user->email} has no charity profile");
            }
        });
    }

    public function test_the_admin_verification_queue_has_pending_accounts(): void
    {
        $this->assertSame(3, User::where('verification_status', VerificationStatus::Pending)->count());
    }

    public function test_listings_exist_in_every_status(): void
    {
        foreach (ListingStatus::cases() as $status) {
            $this->assertTrue(Listing::where('listing_status', $status)->exists(), "No listing with status {$status->value}");
        }
    }

    public function test_listing_windows_are_consistent(): void
    {
        Listing::all()->each(function (Listing $listing): void {
            $this->assertTrue($listing->pickup_end->greaterThan($listing->pickup_start), "{$listing->food_name}: pickup_end is not after pickup_start");
            $this->assertTrue($listing->priority_ends_at->lessThanOrEqualTo($listing->pickup_end), "{$listing->food_name}: priority_ends_at is after pickup_end");
        });
    }

    public function test_claims_partners_and_restrictions_mirror_the_frontend_seed(): void
    {
        $this->assertSame(6, Claim::count());
        $this->assertSame(4, Claim::where('status', ClaimStatus::PickedUp)->count());
        $this->assertSame(3, VendorCharityLink::where('status', LinkStatus::Approved)->count());
        $this->assertSame(1, VendorCharityLink::where('status', LinkStatus::Pending)->count());

        $restricted = User::where('email', 'restricted@pegay.test')->firstOrFail();
        $this->assertTrue($restricted->isRestricted());
        $this->assertSame(1, $restricted->no_show_count);
    }
}
