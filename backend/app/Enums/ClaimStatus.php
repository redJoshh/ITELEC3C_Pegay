<?php

namespace App\Enums;

enum ClaimStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case PickedUp = 'picked_up';
    case Cancelled = 'cancelled';
    case Declined = 'declined';
    case Expired = 'expired';
    case NoShow = 'no_show';

    /**
     * Statuses in which the claim still holds the listing.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Accepted];
    }
}
