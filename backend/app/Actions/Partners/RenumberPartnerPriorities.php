<?php

namespace App\Actions\Partners;

use App\Enums\LinkStatus;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Support\Collection;

/**
 * Keeps a vendor's approved partners numbered 1..n with no gaps, which is the order the
 * cascade offers food in. Call it inside the transaction that holds the vendor's lock.
 *
 * Links without a number yet (just approved or linked) go last, oldest approval first.
 */
class RenumberPartnerPriorities
{
    /**
     * The vendor's approved links in priority order.
     *
     * @return Collection<int, VendorCharityLink>
     */
    public function ordered(VendorProfile $vendor): Collection
    {
        return $vendor->charityLinks()
            ->where('status', LinkStatus::Approved->value)
            ->orderByRaw('priority_order is null')
            ->orderBy('priority_order')
            ->orderBy('approved_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * Writes 1..n onto the given links (or the vendor's current order) and saves the ones that changed.
     *
     * @param  Collection<int, VendorCharityLink>|null  $links
     */
    public function handle(VendorProfile $vendor, ?Collection $links = null): void
    {
        ($links ?? $this->ordered($vendor))->values()->each(function (VendorCharityLink $link, int $index): void {
            if ($link->priority_order !== $index + 1) {
                $link->forceFill(['priority_order' => $index + 1])->save();
            }
        });
    }
}
