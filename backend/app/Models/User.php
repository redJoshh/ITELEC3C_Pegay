<?php

namespace App\Models;

use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * `verification_status`, `is_active`, `no_show_count` and `restricted_until` are
 * deliberately not fillable: only admin and system actions change them.
 */
#[Fillable(['role_id', 'full_name', 'email', 'phone_number', 'password', 'picture_with_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'verification_status' => VerificationStatus::class,
            'no_show_count' => 'integer',
            'restricted_until' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return HasMany<Otp, $this>
     */
    public function otps(): HasMany
    {
        return $this->hasMany(Otp::class);
    }

    /**
     * @return HasOne<VendorProfile, $this>
     */
    public function vendorProfile(): HasOne
    {
        return $this->hasOne(VendorProfile::class);
    }

    /**
     * @return HasOne<CharityProfile, $this>
     */
    public function charityProfile(): HasOne
    {
        return $this->hasOne(CharityProfile::class);
    }

    /**
     * @return HasMany<Claim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    /**
     * @return HasMany<Follow, $this>
     */
    public function follows(): HasMany
    {
        return $this->hasMany(Follow::class);
    }

    /**
     * @return HasMany<NotificationPreference, $this>
     */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function hasRole(RoleName $role): bool
    {
        return $this->role?->role_name === $role->value;
    }

    public function isVerified(): bool
    {
        return $this->verification_status === VerificationStatus::Verified;
    }

    /**
     * B11: restricted from claiming until `restricted_until`, or for good after
     * `pegay.claims.max_strikes` no-shows.
     */
    public function isRestricted(): bool
    {
        return $this->isPermanentlyRestricted()
            || ($this->restricted_until !== null && $this->restricted_until->isFuture());
    }

    public function isPermanentlyRestricted(): bool
    {
        return $this->no_show_count >= (int) config('pegay.claims.max_strikes', 3);
    }
}
