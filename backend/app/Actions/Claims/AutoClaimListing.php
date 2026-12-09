<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Enums\LinkStatus;
use App\Enums\ListingStatus;
use App\Enums\PickUpMode;
use App\Enums\RoleName;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use App\Models\VendorCharityLink;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * B9: claims a listing for a partner charity with a matching standing pickup (B8),
 * so routine pickups need no taps.
 *
 * Partners are tried in the vendor's priority order. Each try goes through B4's
 * ClaimListing with `$isAuto = true`, so the same eligibility checks, the same row
 * lock and the same "exactly one wins" rule apply. The claim starts `pending` and the
 * vendor accepts or declines it as usual.
 *
 * A standing pickup matches when, on one of its ticked days, its time window
 * (in config pegay.standing_pickups.timezone) overlaps the listing's pickup window
 * and has not ended yet.
 */
class AutoClaimListing
{
    public function __construct(private readonly ClaimListing $claimListing) {}

    /**
     * @return Claim|null the auto-claim, or null when no standing partner got it
     */
    public function handle(Listing $listing): ?Claim
    {
        $listing->loadMissing('vendor.user');

        if (! $this->isStillUnclaimed($listing)) {
            return null;
        }

        foreach ($this->standingLinks($listing) as $link) {
            $charityUser = $link->charity?->user;

            if (! $this->canClaim($charityUser) || ! $this->matches($link, $listing)) {
                continue;
            }

            try {
                return $this->claimListing->handle($charityUser, $listing, true);
            } catch (HttpResponseException $exception) {
                // 409: someone else holds it now, so no later partner can get it either.
                if ($exception->getResponse()->getStatusCode() === 409) {
                    return null;
                }

                // Anything else (holding limit, restricted, claimed it before, closed)
                // is about this charity or this moment: try the next partner.
            }
        }

        return null;
    }

    /**
     * Whether a standing window on one of the link's days overlaps the listing's pickup window
     * and has not ended yet.
     */
    public function matches(VendorCharityLink $link, Listing $listing): bool
    {
        $days = $link->pickup_days ?? [];

        if ($link->pick_up_mode !== PickUpMode::Standing || $days === []
            || ! $link->standing_pickup_start || ! $link->standing_pickup_end) {
            return false;
        }

        $timezone = (string) config('pegay.standing_pickups.timezone', 'Asia/Manila');
        $pickupStart = CarbonImmutable::instance($listing->pickup_start)->setTimezone($timezone);
        $pickupEnd = CarbonImmutable::instance($listing->pickup_end)->setTimezone($timezone);
        $now = CarbonImmutable::now($timezone);

        [$startHour, $startMinute] = $this->clock((string) $link->standing_pickup_start);
        [$endHour, $endMinute] = $this->clock((string) $link->standing_pickup_end);

        // Every local date the pickup window touches (usually one, two if it spans midnight).
        for ($date = $pickupStart->startOfDay(); $date->lessThanOrEqualTo($pickupEnd); $date = $date->addDay()) {
            if (! in_array($date->format('D'), $days, true)) {
                continue;
            }

            $windowStart = $date->setTime($startHour, $startMinute);
            $windowEnd = $date->setTime($endHour, $endMinute);

            if ($windowStart->lessThan($pickupEnd) && $windowEnd->greaterThan($pickupStart) && $windowEnd->greaterThan($now)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cheap pre-check before any locking. ClaimListing checks all of this again under a lock.
     */
    private function isStillUnclaimed(Listing $listing): bool
    {
        return in_array($listing->listing_status, ListingStatus::claimable(), true)
            && $listing->pickup_end->isFuture()
            && (bool) $listing->vendor?->user?->is_active
            && ! $listing->claims()->whereIn('status', ClaimStatus::open())->exists();
    }

    /**
     * The vendor's approved partners with a standing pickup, highest priority first.
     *
     * @return Collection<int, VendorCharityLink>
     */
    private function standingLinks(Listing $listing): Collection
    {
        return VendorCharityLink::query()
            ->where('vendor_id', $listing->vendor_id)
            ->where('status', LinkStatus::Approved->value)
            ->where('pick_up_mode', PickUpMode::Standing->value)
            ->with('charity.user.role')
            ->orderByRaw('CASE WHEN priority_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('priority_order')
            ->orderBy('id')
            ->get();
    }

    /**
     * What the B4 route's middleware checks (`role:charity` and `verified`), since there is
     * no HTTP request here. ClaimListing does every other check.
     */
    private function canClaim(?User $user): bool
    {
        return $user !== null
            && $user->is_active
            && $user->isVerified()
            && $user->hasRole(RoleName::Charity);
    }

    /**
     * "19:00" or "19:00:00" (MySQL TIME) to [19, 0].
     *
     * @return array{0: int, 1: int}
     */
    private function clock(string $time): array
    {
        [$hour, $minute] = explode(':', substr($time, 0, 5)) + [0, 0];

        return [(int) $hour, (int) $minute];
    }
}
