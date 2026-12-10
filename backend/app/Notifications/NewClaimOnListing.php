<?php

namespace App\Notifications;

use App\Models\Claim;

/**
 * To the vendor: someone claimed one of their listings and is waiting to be accepted (key `vendor_new_claim`).
 */
class NewClaimOnListing extends PegayNotification
{
    public function __construct(public Claim $claim) {}

    public static function key(): string
    {
        return 'vendor_new_claim';
    }

    protected function subject(): string
    {
        return "New claim on {$this->claim->listing?->food_name}";
    }

    protected function lines(object $notifiable): array
    {
        $how = $this->claim->is_auto ? ' through their standing pickup' : '';

        return [
            $this->claimerName($this->claim->user)." claimed {$this->claim->listing?->quantity} x {$this->claim->listing?->food_name}{$how}.",
            'Accept or decline the claim on your dashboard.',
        ];
    }
}
