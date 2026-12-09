<?php

namespace App\Models;

use App\Enums\LinkStatus;
use App\Enums\PickUpMode;
use Database\Factories\VendorCharityLinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['pick_up_mode', 'pickup_days', 'standing_pickup_start', 'standing_pickup_end'])]
class VendorCharityLink extends Model
{
    /** @use HasFactory<VendorCharityLinkFactory> */
    use HasFactory;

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
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<VendorProfile, $this>
     */
    public function vendor(): BelongsTo
    {
        return $this->belongsTo(VendorProfile::class, 'vendor_id');
    }

    /**
     * @return BelongsTo<CharityProfile, $this>
     */
    public function charity(): BelongsTo
    {
        return $this->belongsTo(CharityProfile::class, 'charity_id');
    }
}
