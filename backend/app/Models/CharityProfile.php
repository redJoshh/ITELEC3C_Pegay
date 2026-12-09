<?php

namespace App\Models;

use Database\Factories\CharityProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['charity_name', 'registration_number', 'organization_type', 'service_area', 'contact_role', 'permit_path'])]
class CharityProfile extends Model
{
    /** @use HasFactory<CharityProfileFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<VendorCharityLink, $this>
     */
    public function vendorLinks(): HasMany
    {
        return $this->hasMany(VendorCharityLink::class, 'charity_id');
    }

    /**
     * Every linked vendor, whatever the link status; filter on pivot status where it matters.
     *
     * @return BelongsToMany<VendorProfile, $this>
     */
    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(VendorProfile::class, 'vendor_charity_links', 'charity_id', 'vendor_id')
            ->using(VendorCharityLinkPivot::class)
            ->withPivot(['id', 'status', 'priority_order', 'pick_up_mode', 'pickup_days', 'standing_pickup_start', 'standing_pickup_end'])
            ->withTimestamps();
    }
}
