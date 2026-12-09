<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * B6: the claimer's "My pickups" page, in two groups.
 *
 * - waiting:   claims still holding food (pending or accepted) whose pickup window has
 *              not ended yet, soonest-closing first.
 * - picked_up: finished pickups, most recent first.
 *
 * Cancelled, declined, expired and no-show claims are left out: the food is no longer
 * theirs to collect. An open claim whose window ended (before the B10 scheduler marks it)
 * is left out of `waiting` too, because it can no longer be collected.
 *
 * Everything is loaded in three queries (claims, listings, vendors), so polling every
 * 10 seconds stays cheap.
 *
 * @phpstan-type Groups array{waiting: Collection<int, Claim>, picked_up: Collection<int, Claim>}
 */
class ListMyClaims
{
    /**
     * @return Groups
     */
    public function handle(User $user): array
    {
        $claims = $user->claims()
            ->whereIn('status', [...ClaimStatus::open(), ClaimStatus::PickedUp])
            ->with(['listing.vendor', 'user:id,full_name'])
            ->get()
            ->filter(fn (Claim $claim): bool => $claim->listing !== null);

        $waiting = $claims
            ->filter(fn (Claim $claim): bool => in_array($claim->status, ClaimStatus::open(), true)
                && $claim->listing->pickup_end->isFuture())
            ->sortBy(fn (Claim $claim) => $claim->listing->pickup_end)
            ->values();

        $pickedUp = $claims
            ->filter(fn (Claim $claim): bool => $claim->status === ClaimStatus::PickedUp)
            ->sortByDesc(fn (Claim $claim) => $claim->picked_up_at ?? $claim->claimed_at)
            ->values();

        return ['waiting' => $waiting, 'picked_up' => $pickedUp];
    }
}
