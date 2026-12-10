<?php

namespace App\Notifications;

use App\Models\Claim;

/**
 * To the vendor: food from one of their listings was picked up (key `vendor_pickup_confirmation`).
 */
class VendorPickupConfirmed extends PegayNotification
{
    public function __construct(public Claim $claim) {}

    public static function key(): string
    {
        return 'vendor_pickup_confirmation';
    }

    protected function subject(): string
    {
        return "{$this->claim->listing?->food_name} was picked up";
    }

    protected function lines(object $notifiable): array
    {
        $listing = $this->claim->listing;

        return [
            $this->claimerName($this->claim->user)." picked up {$listing?->quantity} x {$listing?->food_name} at ".$this->clock($this->claim->picked_up_at).'.',
        ];
    }
}
