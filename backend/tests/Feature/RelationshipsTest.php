<?php

namespace Tests\Feature;

use App\Enums\LinkStatus;
use App\Models\Claim;
use App\Models\Follow;
use App\Models\Listing;
use App\Models\NotificationType;
use App\Models\User;
use App\Models\VendorCharityLink;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RelationshipsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_listings_claims_and_claimer_are_connected(): void
    {
        $vendor = User::factory()->vendor()->create()->vendorProfile;
        $listing = Listing::factory()->claimed()->for($vendor, 'vendor')->create();
        $claimer = User::factory()->create();
        Claim::factory()->for($listing)->for($claimer)->create();

        $this->assertTrue($vendor->listings->first()->is($listing));
        $this->assertTrue($listing->vendor->is($vendor));
        $this->assertTrue($listing->claims->first()->user->is($claimer));
        $this->assertTrue($claimer->claims->first()->listing->is($listing));
    }

    public function test_vendors_and_charities_are_linked_through_vendor_charity_links(): void
    {
        $link = VendorCharityLink::factory()->approved()->create();

        $charity = $link->vendor->charities->first();
        $vendor = $link->charity->vendors->first();

        $this->assertTrue($charity->is($link->charity));
        $this->assertTrue($vendor->is($link->vendor));
        $this->assertSame(LinkStatus::Approved, $charity->pivot->status);
        $this->assertTrue($link->vendor->charityLinks->first()->is($link));
        $this->assertTrue($link->charity->vendorLinks->first()->is($link));
    }

    public function test_a_vendor_charity_pair_can_only_be_linked_once(): void
    {
        $link = VendorCharityLink::factory()->create();

        $this->expectException(QueryException::class);

        VendorCharityLink::factory()->create(['vendor_id' => $link->vendor_id, 'charity_id' => $link->charity_id]);
    }

    public function test_users_have_follows_and_notification_preferences(): void
    {
        $user = User::factory()->create();
        $follow = Follow::factory()->for($user)->create();
        $type = NotificationType::factory()->create();
        $user->notificationPreferences()->create(['notification_type_id' => $type->id, 'is_subscribed' => false]);

        $this->assertTrue($user->follows->first()->vendor->is($follow->vendor));
        $this->assertTrue($follow->vendor->followers->first()->user->is($user));
        $this->assertFalse($user->notificationPreferences->first()->is_subscribed);
        $this->assertTrue($user->notificationPreferences->first()->notificationType->is($type));
    }
}
