<?php

namespace App\Models;

use Database\Factories\VendorProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['vendor_name', 'address', 'latitude', 'longitude', 'description', 'contact_number', 'permit_path'])]
class VendorProfile extends Model
{
    /** @use HasFactory<VendorProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Listing, $this>
     */
    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'vendor_id');
    }

    /**
     * @return HasMany<VendorCharityLink, $this>
     */
    public function charityLinks(): HasMany
    {
        return $this->hasMany(VendorCharityLink::class, 'vendor_id');
    }

    /**
     * Every linked charity, whatever the link status; filter on pivot status where it matters.
     *
     * @return BelongsToMany<CharityProfile, $this>
     */
    public function charities(): BelongsToMany
    {
        return $this->belongsToMany(CharityProfile::class, 'vendor_charity_links', 'vendor_id', 'charity_id')
            ->using(VendorCharityLinkPivot::class)
            ->withPivot(['id', 'status', 'priority_order', 'pick_up_mode', 'pickup_days', 'standing_pickup_start', 'standing_pickup_end'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<Follow, $this>
     */
    public function followers(): HasMany
    {
        return $this->hasMany(Follow::class, 'vendor_id');
    }
}
