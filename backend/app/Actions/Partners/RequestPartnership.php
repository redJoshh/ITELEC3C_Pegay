<?php

namespace App\Actions\Partners;

use App\Enums\LinkStatus;
use App\Enums\PickUpMode;
use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * B7: a charity asks a vendor to become partners. The link starts `pending` until the vendor
 * approves it. A request the vendor declined earlier may be sent again: the same row goes back
 * to `pending`, so there is still only one row per vendor and charity.
 */
class RequestPartnership extends PartnerAction
{
    public function handle(CharityProfile $charity, VendorProfile $vendor): VendorCharityLink
    {
        try {
            return DB::transaction(function () use ($charity, $vendor): VendorCharityLink {
                $vendor = $this->lockVendor($vendor);

                if (! $this->isUsable($vendor->user)) {
                    $this->deny(404, 'This vendor is not available.');
                }

                $link = $this->findLink($vendor, $charity);

                if ($link && $link->status !== LinkStatus::Declined) {
                    $this->deny(422, 'You already asked or linked with this vendor.');
                }

                $link ??= new VendorCharityLink;

                $link->forceFill([
                    'vendor_id' => $vendor->id,
                    'charity_id' => $charity->id,
                    'status' => LinkStatus::Pending,
                    'priority_order' => null,
                    'approved_at' => null,
                    'pick_up_mode' => $link->pick_up_mode ?? PickUpMode::Manual,
                ])->save();

                return $link;
            });
        } catch (UniqueConstraintViolationException) {
            $this->deny(422, 'You already asked or linked with this vendor.');
        }
    }
}
