<?php

namespace Tests\Feature\Me;

use App\Models\NotificationType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * A11: GET and PUT /api/me/notifications.
 */
class NotificationPreferencesTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/me/notifications';

    private NotificationType $newListings;

    private NotificationType $windowClosing;

    private NotificationType $newClaim;

    protected function setUp(): void
    {
        parent::setUp();

        $this->newListings = NotificationType::factory()->create(['name' => 'New listings from linked vendors']);
        $this->windowClosing = NotificationType::factory()->create(['name' => 'Priority window closing soon']);
        $this->newClaim = NotificationType::factory()->forVendors()->create(['name' => 'New claim on your listing']);
    }

    public function test_a_charity_sees_the_non_vendor_types_with_unset_ones_off(): void
    {
        $charity = User::factory()->charity()->create();
        $charity->notificationPreferences()->create(['notification_type_id' => $this->newListings->id, 'is_subscribed' => true]);
        Sanctum::actingAs($charity);

        $this->getJson(self::URL)
            ->assertOk()
            ->assertExactJson([
                ['notification_id' => $this->newListings->id, 'notification_name' => 'New listings from linked vendors', 'is_subscribed' => true],
                ['notification_id' => $this->windowClosing->id, 'notification_name' => 'Priority window closing soon', 'is_subscribed' => false],
            ]);
    }

    public function test_a_vendor_sees_only_the_vendor_types(): void
    {
        Sanctum::actingAs(User::factory()->vendor()->create());

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.notification_id', $this->newClaim->id);
    }

    public function test_an_admin_has_no_notification_settings(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson(self::URL)->assertOk()->assertExactJson([]);
    }

    public function test_a_user_switches_notifications_on_and_off(): void
    {
        $recipient = User::factory()->create();
        $recipient->notificationPreferences()->create(['notification_type_id' => $this->newListings->id, 'is_subscribed' => true]);
        Sanctum::actingAs($recipient);

        $this->putJson(self::URL, [
            ['notification_id' => $this->newListings->id, 'is_subscribed' => false],
            ['notification_id' => $this->windowClosing->id, 'is_subscribed' => true],
        ])
            ->assertOk()
            ->assertJsonPath('0.is_subscribed', false)
            ->assertJsonPath('1.is_subscribed', true);

        $this->assertSame(2, $recipient->notificationPreferences()->count());
        $this->assertDatabaseHas('notification_preferences', [
            'user_id' => $recipient->id,
            'notification_type_id' => $this->windowClosing->id,
            'is_subscribed' => true,
        ]);
    }

    public function test_a_user_cannot_subscribe_to_another_roles_notifications(): void
    {
        $charity = User::factory()->charity()->create();
        Sanctum::actingAs($charity);

        $this->putJson(self::URL, [['notification_id' => $this->newClaim->id, 'is_subscribed' => true]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('0.notification_id');

        $this->assertSame(0, $charity->notificationPreferences()->count());
    }

    public function test_it_validates_each_choice(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson(self::URL, [['notification_id' => $this->newListings->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('0.is_subscribed');
    }

    public function test_guests_get_401(): void
    {
        $this->getJson(self::URL)->assertUnauthorized();
        $this->putJson(self::URL, [])->assertUnauthorized();
    }
}
