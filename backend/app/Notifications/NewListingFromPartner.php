<?php

namespace App\Notifications;

use App\Models\Listing;

/**
 * To a partner charity: one of its linked vendors posted food (key `new_listing_linked_vendor`).
 */
class NewListingFromPartner extends PegayNotification
{
    public function __construct(public Listing $listing) {}

    public static function key(): string
    {
        return 'new_listing_linked_vendor';
    }

    protected function subject(): string
    {
        return "New food from {$this->listing->vendor?->vendor_name}";
    }

    protected function lines(object $notifiable): array
    {
        $lines = ["{$this->listing->vendor?->vendor_name} just posted {$this->listing->quantity} x {$this->listing->food_name}."];

        if ($this->listing->priority_ends_at?->isFuture()) {
            $lines[] = 'As a partner you can claim it first, until '.$this->clock($this->listing->priority_ends_at).'. After that it opens to everyone.';
        }

        $lines[] = 'Pickup closes '.$this->clock($this->listing->pickup_end).'.';

        return $lines;
    }
}
