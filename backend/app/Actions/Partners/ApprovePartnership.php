<?php

namespace App\Actions\Partners;

use App\Enums\LinkStatus;
use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Support\Facades\DB;

/**
 * B7: the vendor approves a charity's pending request. The charity becomes a partner
 * (it now sees this vendor's food during the partners-only window) and goes last in line.
 */
class ApprovePartnership extends PartnerAction
{
    public function handle(VendorProfile $vendor, CharityProfile $charity): VendorCharityLink
    {
        return DB::transaction(function () use ($vendor, $charity): VendorCharityLink {
            $vendor = $this->lockVendor($vendor);
            $link = $this->findLink($vendor, $charity);

            if ($link?->status !== LinkStatus::Pending) {
                $this->deny(404, 'This request is no longer waiting.');
            }

            if (! $this->isUsable($charity->user)) {
                $this->deny(422, 'Only verified charities can be linked.');
            }

            $link->forceFill([
                'status' => LinkStatus::Approved,
                'priority_order' => null,
                'approved_at' => now(),
            ])->save();

            $this->renumber->handle($vendor);

            return $link->refresh();
        });
    }
}
