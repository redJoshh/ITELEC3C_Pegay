<?php

namespace App\Actions\Partners;

use App\Models\CharityProfile;
use App\Models\VendorCharityLink;
use App\Models\VendorProfile;
use Illuminate\Support\Facades\DB;

/**
 * B7: the vendor moves a partner one place up the priority order (swaps it with the partner
 * above). Moving the first partner up changes nothing. The order is rewritten as 1..n.
 */
class MovePartnerUp extends PartnerAction
{
    public function handle(VendorProfile $vendor, CharityProfile $charity): void
    {
        DB::transaction(function () use ($vendor, $charity): void {
            $vendor = $this->lockVendor($vendor);
            $links = $this->renumber->ordered($vendor)->values();

            $index = $links->search(fn (VendorCharityLink $link): bool => (int) $link->charity_id === $charity->id);

            if ($index === false) {
                $this->deny(404, 'This charity is not linked with you.');
            }

            if ($index > 0) {
                $above = $links[$index - 1];
                $links[$index - 1] = $links[$index];
                $links[$index] = $above;
            }

            $this->renumber->handle($vendor, $links);
        });
    }
}
