<?php

namespace App\Actions\Partners;

use App\Enums\LinkStatus;
use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Support\Facades\DB;

/**
 * B7: the vendor declines a charity's pending request. The row is kept as `declined`
 * (it never counts as a partner), and the charity may ask again later.
 */
class DeclinePartnership extends PartnerAction
{
    public function handle(VendorProfile $vendor, CharityProfile $charity): VendorCharityLink
    {
        return DB::transaction(function () use ($vendor, $charity): VendorCharityLink {
            $vendor = $this->lockVendor($vendor);
            $link = $this->findLink($vendor, $charity);

            if ($link?->status !== LinkStatus::Pending) {
                $this->deny(404, 'This request is no longer waiting.');
            }

            $link->forceFill([
                'status' => LinkStatus::Declined,
                'priority_order' => null,
                'approved_at' => null,
            ])->save();

            return $link;
        });
    }
}
