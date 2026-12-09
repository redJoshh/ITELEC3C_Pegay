<?php

namespace Tests\Feature;

use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Enums\PickUpMode;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_default_user_is_a_verified_active_recipient(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->hasRole(RoleName::Recipient));
        $this->assertTrue($user->isVerified());
        $this->assertTrue($user->is_active);
        $this->assertFalse($user->isRestricted());
    }

    public function test_role_states_create_the_matching_role_and_profile(): void
    {
        $vendor = User::factory()->vendor()->create();
        $charity = User::factory()->charity()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($vendor->hasRole(RoleName::Vendor));
        $this->assertNotNull($vendor->vendorProfile);
        $this->assertTrue($charity->hasRole(RoleName::Charity));
        $this->assertNotNull($charity->charityProfile);
        $this->assertTrue($admin->hasRole(RoleName::Admin));
        $this->assertNull($admin->vendorProfile);
    }

    public function test_account_states_set_the_expected_flags(): void
    {
        $this->assertSame(VerificationStatus::Pending, User::factory()->pending()->create()->verification_status);
        $this->assertSame(VerificationStatus::Rejected, User::factory()->rejected()->create()->verification_status);
        $this->assertFalse(User::factory()->deactivated()->create()->is_active);
        $this->assertTrue(User::factory()->restricted()->create()->isRestricted());
    }

    public function test_listing_states_produce_consistent_timestamps(): void
    {
        $priority = Listing::factory()->priority()->create();
        $public = Listing::factory()->public()->create();
        $expired = Listing::factory()->expired()->create();
        $cancelled = Listing::factory()->cancelled()->create();

        $this->assertSame(ListingStatus::Priority, $priority->listing_status);
        $this->assertTrue($priority->priority_ends_at->isFuture());
        $this->assertSame(ListingStatus::Public, $public->listing_status);
        $this->assertNotNull($public->opened_to_public_at);
        $this->assertTrue($expired->pickup_end->isPast());
        $this->assertNotNull($cancelled->cancelled_at);
    }

    public function test_claim_states_pair_with_matching_listings(): void
    {
        $pending = Claim::factory()->create();
        $pickedUp = Claim::factory()->pickedUp()->create();
        $noShow = Claim::factory()->noShow()->create();

        $this->assertSame(ClaimStatus::Pending, $pending->status);
        $this->assertSame(ListingStatus::Claimed, $pending->listing->listing_status);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $pending->pickup_code);
        $this->assertSame(ListingStatus::PickedUp, $pickedUp->listing->listing_status);
        $this->assertNotNull($pickedUp->picked_up_at);
        $this->assertSame(ListingStatus::Expired, $noShow->listing->listing_status);
    }

    public function test_the_pickup_code_is_hidden_when_serialized(): void
    {
        $this->assertArrayNotHasKey('pickup_code', Claim::factory()->create()->toArray());
    }

    public function test_link_states_set_status_and_standing_pickup(): void
    {
        $link = VendorCharityLink::factory()->approved(2)->standing(['Sat'], '19:00', '19:30')->create();

        $this->assertSame(LinkStatus::Approved, $link->status);
        $this->assertSame(2, $link->priority_order);
        $this->assertSame(PickUpMode::Standing, $link->pick_up_mode);
        $this->assertSame(['Sat'], $link->pickup_days);
    }
}
