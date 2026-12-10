<?php

namespace App\Notifications;

/**
 * To a charity or recipient: what they collected in the last 7 days (key `weekly_summary`).
 */
class WeeklySummary extends PegayNotification
{
    public function __construct(public int $meals, public int $pickups) {}

    public static function key(): string
    {
        return 'weekly_summary';
    }

    protected function subject(): string
    {
        return 'Your week on Pegay';
    }

    protected function lines(object $notifiable): array
    {
        return ["In the last 7 days you collected {$this->meals} meals in {$this->pickups} pickup(s)."];
    }
}
