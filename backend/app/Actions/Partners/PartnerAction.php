<?php

namespace App\Actions\Partners;

use App\Models\CharityProfile;
use App\Models\User;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Shared steps for the B7 link actions. Every action runs in one transaction and first locks
 * the vendor's row, so all changes to one vendor's partner list (and its priority numbers)
 * happen one at a time. The link row is unique per vendor and charity pair.
 */
abstract class PartnerAction
{
    public function __construct(protected readonly RenumberPartnerPriorities $renumber) {}

    protected function lockVendor(VendorProfile $vendor): VendorProfile
    {
        return VendorProfile::whereKey($vendor->id)->lockForUpdate()->firstOrFail();
    }

    protected function findLink(VendorProfile $vendor, CharityProfile $charity): ?VendorCharityLink
    {
        return VendorCharityLink::query()
            ->where('vendor_id', $vendor->id)
            ->where('charity_id', $charity->id)
            ->lockForUpdate()
            ->first();
    }

    /**
     * A verified, active account: only those can be partners.
     */
    protected function isUsable(?User $user): bool
    {
        return $user !== null && $user->is_active && $user->isVerified();
    }

    protected function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
