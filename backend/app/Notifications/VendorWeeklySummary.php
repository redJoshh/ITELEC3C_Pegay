<?php

namespace App\Notifications;

/**
 * To a vendor: how much of their surplus was picked up in the last 7 days (key `vendor_weekly_summary`).
 */
class VendorWeeklySummary extends PegayNotification
{
    public function __construct(public int $meals, public int $pickups) {}

    public static function key(): string
    {
        return 'vendor_weekly_summary';
    }

    protected function subject(): string
    {
        return 'Your redirected meals this week';
    }

    protected function lines(object $notifiable): array
    {
        return ["In the last 7 days {$this->meals} meals from your listings were picked up, in {$this->pickups} pickup(s), instead of going to waste."];
    }
}
