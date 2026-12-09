<?php

namespace Database\Seeders;

use App\Models\NotificationType;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The 8 notification types from seed.jsx and the demo users' preferences.
 */
class NotificationTypeSeeder extends Seeder
{
    /**
     * [key, name, role].
     *
     * @var list<array{0: string, 1: string, 2: string|null}>
     */
    public const TYPES = [
        ['new_listing_linked_vendor', 'New listings from linked vendors', null],
        ['priority_window_closing', 'Priority window closing soon', null],
        ['pickup_confirmation', 'Pickup confirmation', null],
        ['weekly_summary', 'Weekly redirected-meals summary', null],
        ['vendor_new_claim', 'New claim on your listing', 'vendor'],
        ['vendor_window_ended', 'Charity window ended with no claim', 'vendor'],
        ['vendor_pickup_confirmation', 'Pickup confirmation', 'vendor'],
        ['vendor_weekly_summary', 'Weekly redirected-meals summary', 'vendor'],
    ];

    public function run(): void
    {
        foreach (self::TYPES as [$key, $name, $role]) {
            NotificationType::create(['key' => $key, 'name' => $name, 'role' => $role]);
        }

        $this->preferences('charity@pegay.test', [
            'new_listing_linked_vendor' => true,
            'priority_window_closing' => true,
            'pickup_confirmation' => false,
            'weekly_summary' => true,
        ]);

        $this->preferences('vendor1@pegay.test', [
            'vendor_new_claim' => true,
            'vendor_window_ended' => true,
            'vendor_pickup_confirmation' => false,
            'vendor_weekly_summary' => true,
        ]);
    }

    /**
     * @param  array<string, bool>  $choices
     */
    private function preferences(string $email, array $choices): void
    {
        $user = User::where('email', $email)->firstOrFail();
        $typeIds = NotificationType::pluck('id', 'key');

        foreach ($choices as $key => $isSubscribed) {
            $user->notificationPreferences()->create([
                'notification_type_id' => $typeIds[$key],
                'is_subscribed' => $isSubscribed,
            ]);
        }
    }
}
