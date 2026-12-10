<?php

namespace App\Notifications;

use App\Models\Claim;

/**
 * To the claimer: their pickup was recorded (key `pickup_confirmation`).
 */
class PickupConfirmed extends PegayNotification
{
    public function __construct(public Claim $claim) {}

    public static function key(): string
    {
        return 'pickup_confirmation';
    }

    protected function subject(): string
    {
        return 'Pickup confirmed';
    }

    protected function lines(object $notifiable): array
    {
        $listing = $this->claim->listing;

        return [
            "You picked up {$listing?->quantity} x {$listing?->food_name} from {$listing?->vendor?->vendor_name} at ".$this->clock($this->claim->picked_up_at).'.',
            'That food is now redirected instead of wasted.',
        ];
    }
}
