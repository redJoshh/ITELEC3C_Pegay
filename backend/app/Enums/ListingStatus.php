<?php

namespace App\Enums;

/**
 * Cascade stages: Priority (partners only) -> Public (anyone can claim)
 * -> Claimed -> PickedUp. Expired means nobody came; Cancelled is by the vendor.
 */
enum ListingStatus: string
{
    case Priority = 'priority';
    case Public = 'public';
    case Claimed = 'claimed';
    case PickedUp = 'picked_up';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * Statuses in which nobody holds the listing yet, so it can still be claimed.
     *
     * @return list<self>
     */
    public static function claimable(): array
    {
        return [self::Priority, self::Public];
    }
}
