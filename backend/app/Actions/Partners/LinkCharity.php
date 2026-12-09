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
 * B7: a vendor links a verified charity directly, with no request needed. The link is
 * `approved` straight away and goes to the end of the priority order. If that charity had a
 * pending (or earlier declined) request, the same row is approved.
 */
class LinkCharity extends PartnerAction
{
    public function handle(VendorProfile $vendor, CharityProfile $charity): VendorCharityLink
    {
        try {
            return DB::transaction(function () use ($vendor, $charity): VendorCharityLink {
                $vendor = $this->lockVendor($vendor);

                if (! $this->isUsable($charity->user)) {
                    $this->deny(422, 'Only verified charities can be linked.');
                }

                $link = $this->findLink($vendor, $charity);

                if ($link?->status === LinkStatus::Approved) {
                    $this->deny(422, 'This charity is already linked with you.');
                }

                $link ??= new VendorCharityLink;

                $link->forceFill([
                    'vendor_id' => $vendor->id,
                    'charity_id' => $charity->id,
                    'status' => LinkStatus::Approved,
                    'priority_order' => null,
                    'approved_at' => now(),
                    'pick_up_mode' => $link->pick_up_mode ?? PickUpMode::Manual,
                ])->save();

                $this->renumber->handle($vendor);

                return $link->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            $this->deny(422, 'This charity is already linked or waiting for your approval.');
        }
    }
}
