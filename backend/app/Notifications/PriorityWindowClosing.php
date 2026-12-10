<?php

namespace App\Notifications;

use App\Models\Listing;

/**
 * To a partner charity: a partners-only window ends soon and nobody has claimed (key `priority_window_closing`).
 */
class PriorityWindowClosing extends PegayNotification
{
    public function __construct(public Listing $listing) {}

    public static function key(): string
    {
        return 'priority_window_closing';
    }

    protected function subject(): string
    {
        return "Last call: {$this->listing->food_name}";
    }

    protected function lines(object $notifiable): array
    {
        return [
            "Your partner-only window for {$this->listing->quantity} x {$this->listing->food_name} from {$this->listing->vendor?->vendor_name} closes at ".$this->clock($this->listing->priority_ends_at).'.',
            'Claim it now, or it opens to everyone.',
        ];
    }
}
