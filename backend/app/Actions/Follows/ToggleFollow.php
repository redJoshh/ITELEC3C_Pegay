<?php

namespace App\Actions\Follows;

use App\Models\Follow;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Saves or unsaves a vendor (`follows.jsx` `toggleFollow`, the Save vendor button and the
 * Saved page). Unsaving always works; saving needs a verified, active vendor.
 */
class ToggleFollow
{
    /**
     * @return bool whether the user follows the vendor afterwards
     */
    public function handle(User $user, VendorProfile $vendor): bool
    {
        $deleted = Follow::query()
            ->where('user_id', $user->id)
            ->where('vendor_id', $vendor->id)
            ->delete();

        if ($deleted > 0) {
            return false;
        }

        $vendorUser = $vendor->user;

        if (! $vendorUser || ! $vendorUser->is_active || ! $vendorUser->isVerified()) {
            throw new HttpResponseException(response()->json(['message' => 'This vendor is not available.'], 404));
        }

        try {
            $user->follows()->create(['vendor_id' => $vendor->id]);
        } catch (UniqueConstraintViolationException) {
            // A double tap saved it a moment ago: it is followed either way.
        }

        return true;
    }
}
