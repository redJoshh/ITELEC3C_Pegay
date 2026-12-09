<?php

namespace App\Actions\Partners;

use App\Enums\LinkStatus;
use App\Models\CharityProfile;
use App\Models\VendorProfile;
use Illuminate\Support\Facades\DB;

/**
 * B7: ends a partnership, from either side. The row is deleted (with its pickup settings) and
 * the vendor's remaining partners are renumbered 1..n.
 *
 * A charity may also withdraw a request that is still pending. A vendor turns down a pending
 * request with DeclinePartnership instead, so here it can only remove approved partners.
 */
class UnlinkPartnership extends PartnerAction
{
    public function byCharity(CharityProfile $charity, VendorProfile $vendor): void
    {
        $this->unlink($vendor, $charity, [LinkStatus::Pending, LinkStatus::Approved], 'You are not linked with this vendor.');
    }

    public function byVendor(VendorProfile $vendor, CharityProfile $charity): void
    {
        $this->unlink($vendor, $charity, [LinkStatus::Approved], 'This charity is not linked with you.');
    }

    /**
     * @param  list<LinkStatus>  $removable
     */
    private function unlink(VendorProfile $vendor, CharityProfile $charity, array $removable, string $notFound): void
    {
        DB::transaction(function () use ($vendor, $charity, $removable, $notFound): void {
            $vendor = $this->lockVendor($vendor);
            $link = $this->findLink($vendor, $charity);

            if (! $link || ! in_array($link->status, $removable, true)) {
                $this->deny(404, $notFound);
            }

            $link->delete();

            $this->renumber->handle($vendor);
        });
    }
}
