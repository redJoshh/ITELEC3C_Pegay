<?php

namespace Tests\Feature\Notifications;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\NotificationType;
use App\Models\User;
use App\Models\VendorCharityLink;
use App\Notifications\CharityWindowEnded;
use App\Notifications\NewClaimOnListing;
use App\Notifications\NewListingFromPartner;
use App\Notifications\PickupConfirmed;
use App\Notifications\PriorityWindowClosing;
use App\Notifications\VendorPickupConfirmed;
use App\Notifications\VendorWeeklySummary;
use App\Notifications\WeeklySummary;
use Database\Seeders\NotificationTypeSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * A13: queued notifications that respect each user's A11 preferences.
 */
class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $vendor;

    private User $partner;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->freezeSecond();

        foreach (NotificationTypeSeeder::TYPES as [$key, $name, $role]) {
            NotificationType::create(['key' => $key, 'name' => $name, 'role' => $role]);
        }

        $this->vendor = User::factory()->vendor()->create();
        $this->partner = User::factory()->charity()->create();
        $this->link($this->partner);
    }

    public function test_partner_charities_hear_about_a_new_listing_if_they_opted_in(): void
    {
        $this->subscribe($this->partner, 'new_listing_linked_vendor');
        $optedOut = User::factory()->charity()->create();
        $this->link($optedOut);
        $this->subscribe($optedOut, 'new_listing_linked_vendor', false);
        $neverChose = User::factory()->charity()->create();
        $this->link($neverChose);
        $notAPartner = User::factory()->charity()->create();
        $this->subscribe($notAPartner, 'new_listing_linked_vendor');

        $listing = $this->listing('priority');

        Notification::assertSentTo($this->partner, NewListingFromPartner::class, fn (NewListingFromPartner $notification) => $notification->listing->is($listing));
        Notification::assertNotSentTo([$optedOut, $neverChose, $notAPartner], NewListingFromPartner::class);
    }

    public function test_a_deactivated_partner_gets_nothing(): void
    {
        $this->subscribe($this->partner, 'new_listing_linked_vendor');
        $this->partner->is_active = false;
        $this->partner->save();

        $this->listing('priority');

        Notification::assertNothingSent();
    }

    public function test_the_vendor_hears_about_a_new_claim(): void
    {
        $this->subscribe($this->vendor, 'vendor_new_claim');

        $claim = Claim::factory()->create(['listing_id' => $this->listing('claimed')->id]);

        Notification::assertSentTo($this->vendor, NewClaimOnListing::class, fn (NewClaimOnListing $notification) => $notification->claim->is($claim));
    }

    public function test_both_sides_hear_about_a_completed_pickup_and_only_then(): void
    {
        $this->subscribe($this->vendor, 'vendor_pickup_confirmation');
        $this->subscribe($this->partner, 'pickup_confirmation');
        $claim = Claim::factory()->for($this->partner)->create(['listing_id' => $this->listing('claimed')->id]);

        $claim->forceFill(['status' => ClaimStatus::Accepted, 'accepted_at' => now()])->save();
        Notification::assertNotSentTo($this->partner, PickupConfirmed::class);

        $claim->forceFill(['status' => ClaimStatus::PickedUp, 'picked_up_at' => now()])->save();

        Notification::assertSentTo($this->partner, PickupConfirmed::class);
        Notification::assertSentTo($this->vendor, VendorPickupConfirmed::class);

        $claim->forceFill(['code_attempts' => 1])->save();
        Notification::assertSentToTimes($this->partner, PickupConfirmed::class, 1);
    }

    public function test_partners_get_one_last_call_before_an_unclaimed_window_closes(): void
    {
        $this->subscribe($this->partner, 'priority_window_closing');
        $closingSoon = $this->listing('priority', ['priority_ends_at' => now()->addMinutes(5)]);
        $this->listing('priority', ['priority_ends_at' => now()->addMinutes(30)]);
        $alreadyHeld = $this->listing('claimed', ['priority_ends_at' => now()->addMinutes(5)]);
        Claim::factory()->create(['listing_id' => $alreadyHeld->id]);

        $this->artisan('pegay:notify-priority-windows')->assertSuccessful();
        $this->artisan('pegay:notify-priority-windows')->assertSuccessful();

        Notification::assertSentToTimes($this->partner, PriorityWindowClosing::class, 1);
        Notification::assertSentTo($this->partner, PriorityWindowClosing::class, fn (PriorityWindowClosing $notification) => $notification->listing->is($closingSoon));
    }

    public function test_the_vendor_is_told_once_when_a_window_ended_with_no_claim(): void
    {
        $this->subscribe($this->vendor, 'vendor_window_ended');
        $unclaimed = $this->listing('priority', ['priority_ends_at' => now()->subMinutes(2)]);
        $this->listing('public', ['priority_ends_at' => null]);
        $claimedInTime = $this->listing('claimed', ['priority_ends_at' => now()->subMinutes(2)]);
        Claim::factory()->create(['listing_id' => $claimedInTime->id]);

        $this->artisan('pegay:notify-priority-windows')->assertSuccessful();
        $this->artisan('pegay:notify-priority-windows')->assertSuccessful();

        Notification::assertSentToTimes($this->vendor, CharityWindowEnded::class, 1);
        Notification::assertSentTo($this->vendor, CharityWindowEnded::class, fn (CharityWindowEnded $notification) => $notification->listing->is($unclaimed));
    }

    public function test_weekly_summaries_count_only_the_last_seven_days(): void
    {
        $this->subscribe($this->partner, 'weekly_summary');
        $this->subscribe($this->vendor, 'vendor_weekly_summary');
        $quietClaimer = User::factory()->create();
        $this->subscribe($quietClaimer, 'weekly_summary');

        $this->pickup($this->partner, 12, now()->subDays(2));
        $this->pickup($this->partner, 8, now()->subDays(6));
        $this->pickup($this->partner, 50, now()->subDays(9));

        $this->artisan('pegay:send-weekly-summaries')->assertSuccessful();

        Notification::assertSentTo($this->partner, WeeklySummary::class, fn (WeeklySummary $summary) => $summary->meals === 20 && $summary->pickups === 2);
        Notification::assertSentTo($this->vendor, VendorWeeklySummary::class, fn (VendorWeeklySummary $summary) => $summary->meals === 20 && $summary->pickups === 2);
        Notification::assertNotSentTo($quietClaimer, WeeklySummary::class);
    }

    public function test_the_mail_names_the_claimer_and_the_food(): void
    {
        $this->partner->charityProfile->update(['charity_name' => 'Bayanihan Care Network']);
        $listing = $this->listing('claimed', ['food_name' => 'Pandesal', 'quantity' => 40]);
        $claim = Claim::factory()->for($this->partner)->create(['listing_id' => $listing->id]);

        $mail = (new NewClaimOnListing($claim->fresh(['listing', 'user.charityProfile'])))->toMail($this->vendor);

        $this->assertSame('New claim on Pandesal', $mail->subject);
        $this->assertSame('Bayanihan Care Network claimed 40 x Pandesal.', $mail->introLines[0]);
    }

    public function test_notifications_are_queued_and_sent_by_mail(): void
    {
        $notification = new WeeklySummary(10, 1);

        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertSame(['mail'], $notification->via($this->partner));
    }

    private function subscribe(User $user, string $key, bool $isSubscribed = true): void
    {
        $user->notificationPreferences()->create([
            'notification_type_id' => NotificationType::where('key', $key)->value('id'),
            'is_subscribed' => $isSubscribed,
        ]);
    }

    private function link(User $charity): void
    {
        VendorCharityLink::factory()
            ->for($this->vendor->vendorProfile, 'vendor')
            ->for($charity->charityProfile, 'charity')
            ->approved(1)
            ->create();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function listing(string $state, array $attributes = []): Listing
    {
        return Listing::factory()->{$state}()->for($this->vendor->vendorProfile, 'vendor')->create($attributes);
    }

    private function pickup(User $claimer, int $quantity, mixed $pickedUpAt): void
    {
        $listing = $this->listing('pickedUp', ['quantity' => $quantity]);

        // The pickedUp() state brings its own listing_id, so the listing is passed to create(), which wins over states.
        Claim::factory()->pickedUp()->for($claimer)->create(['listing_id' => $listing->id, 'picked_up_at' => $pickedUpAt]);
    }
}
