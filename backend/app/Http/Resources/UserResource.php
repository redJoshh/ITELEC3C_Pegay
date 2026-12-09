<?php

namespace App\Http\Resources;

use App\Actions\Accounts\UpdateAvatar;
use App\Actions\Claims\RestrictionView;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Matches the frontend's toUser() shape (frontend/src/api/rules.jsx).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'avatar' => UpdateAvatar::urlFor($this->resource),
            'role' => $this->role?->role_name,
            'role_name' => $this->role?->role_name,
            'verification_status' => $this->verification_status?->value,
            'is_verified' => $this->isVerified(),
            'is_active' => $this->is_active,
            'no_show_count' => $this->no_show_count,
            'restricted_until' => $this->restricted_until,
            'restriction' => RestrictionView::for($this->resource),
            'created_at' => $this->created_at,
            'vendor' => $this->whenLoaded('vendorProfile', fn (): ?array => $this->vendorProfile ? [
                'vendor_id' => $this->vendorProfile->id,
                'vendor_name' => $this->vendorProfile->vendor_name,
            ] : null),
            'charity' => $this->whenLoaded('charityProfile', fn (): ?array => $this->charityProfile ? [
                'charity_id' => $this->charityProfile->id,
                'charity_name' => $this->charityProfile->charity_name,
                'contact_role' => $this->charityProfile->contact_role,
                'is_verified' => $this->isVerified(),
            ] : null),
        ];
    }
}
