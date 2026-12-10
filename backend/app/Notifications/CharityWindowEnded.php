<?php

namespace App\Notifications;

use App\Models\Listing;

/**
 * To the vendor: the partners-only window ended with no claim, so the food is open to everyone (key `vendor_window_ended`).
 */
class CharityWindowEnded extends PegayNotification
{
    public function __construct(public Listing $listing) {}

    public static function key(): string
    {
        return 'vendor_window_ended';
    }

    protected function subject(): string
    {
        return "{$this->listing->food_name} is now open to everyone";
    }

    protected function lines(object $notifiable): array
    {
        return [
            "No partner charity claimed {$this->listing->quantity} x {$this->listing->food_name} during its partners-only window.",
            'It is now open to everyone until '.$this->clock($this->listing->pickup_end).'.',
        ];
    }
}
