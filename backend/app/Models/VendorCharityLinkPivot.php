<?php

namespace App\Models;

use App\Enums\LinkStatus;
use App\Enums\PickUpMode;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * Pivot view of vendor_charity_links so `$vendor->charities` gets the same casts
 * as the VendorCharityLink model.
 */
class VendorCharityLinkPivot extends Pivot
{
    protected $table = 'vendor_charity_links';

    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LinkStatus::class,
            'pick_up_mode' => PickUpMode::class,
            'pickup_days' => 'array',
            'priority_order' => 'integer',
        ];
    }
}
