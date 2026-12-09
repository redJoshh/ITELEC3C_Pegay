<?php

namespace App\Actions\Listings;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use Illuminate\Support\Carbon;

/**
 * B3: where a listing is in the cascade, for the stage tracker on the listing detail page.
 *
 * Partners only -> Anyone can claim -> Someone claims it -> Picked up, where the last
 * step becomes a failure (Nobody came, or Cancelled by vendor) when the food was not
 * collected. Every decision checks the timestamps as well as the stored status, so a
 * late scheduler tick (B10) cannot show a stage that has already passed.
 *
 * Stage keys match `phase()` in frontend/src/utils/format.jsx.
 */
class ListingStageTracker
{
    public const string PartnersOnly = 'partners_only';

    public const string Open = 'open';

    public const string Claimed = 'claimed';

    public const string PickedUp = 'picked_up';

    public const string Expired = 'expired';

    public const string Cancelled = 'cancelled';

    /**
     * Stages after which the listing is closed: nothing can happen to it any more.
     *
     * @var list<string>
     */
    public const array Closed = [self::PickedUp, self::Expired, self::Cancelled];

    /**
     * @return array{current_stage: string, stages: list<array{key: string, label: string, reached_at: ?Carbon, state: string}>}
     */
    public function track(Listing $listing, ?Claim $claim): array
    {
        $current = $this->currentStage($listing, $claim);
        $currentIndex = $this->indexOf($current);
        $heldClaim = $this->countsAsHeld($listing, $claim) ? $claim : null;

        $steps = [
            [self::PartnersOnly, 'Partners only', $listing->priority_ends_at ? $listing->created_at : null],
            [self::Open, 'Anyone can claim', $currentIndex >= 1 ? $this->openedAt($listing, $heldClaim) : null],
            [self::Claimed, 'Someone claims it', $currentIndex >= 2 ? $heldClaim?->claimed_at : null],
            $this->finalStep($listing, $current, $heldClaim),
        ];

        $stages = [];

        foreach ($steps as $index => [$key, $label, $reachedAt]) {
            $stages[] = [
                'key' => $key,
                'label' => $label,
                'reached_at' => $reachedAt,
                'state' => $this->stateOf($index, $currentIndex, $current, $reachedAt),
            ];
        }

        return ['current_stage' => $current, 'stages' => $stages];
    }

    /**
     * The stage the listing is in right now, checked against the clock.
     */
    public function currentStage(Listing $listing, ?Claim $claim): string
    {
        if ($listing->listing_status === ListingStatus::Cancelled) {
            return self::Cancelled;
        }

        if ($listing->listing_status === ListingStatus::PickedUp || $claim?->status === ClaimStatus::PickedUp) {
            return self::PickedUp;
        }

        if ($listing->listing_status === ListingStatus::Expired || $listing->pickup_end->isPast()) {
            return self::Expired;
        }

        if ($listing->listing_status === ListingStatus::Claimed || in_array($claim?->status, ClaimStatus::open(), true)) {
            return self::Claimed;
        }

        if ($listing->listing_status === ListingStatus::Priority && $listing->priority_ends_at?->isFuture()) {
            return self::PartnersOnly;
        }

        return self::Open;
    }

    /**
     * When the listing opened to everyone, or null if it never did
     * (a partner claimed it, or it was cancelled, inside the partners-only window).
     */
    private function openedAt(Listing $listing, ?Claim $heldClaim): ?Carbon
    {
        if ($listing->opened_to_public_at) {
            return $listing->opened_to_public_at;
        }

        if (! $listing->priority_ends_at) {
            return $listing->created_at;
        }

        $closedAt = collect([now(), $heldClaim?->claimed_at, $listing->cancelled_at])->filter()->min();

        return $listing->priority_ends_at->lessThanOrEqualTo($closedAt) ? $listing->priority_ends_at : null;
    }

    /**
     * The fourth step: Picked up, or the failure state that replaces it.
     *
     * @return array{0: string, 1: string, 2: ?Carbon}
     */
    private function finalStep(Listing $listing, string $current, ?Claim $heldClaim): array
    {
        return match ($current) {
            self::Expired => [self::Expired, 'Nobody came', $listing->pickup_end],
            self::Cancelled => [self::Cancelled, 'Cancelled by vendor', $listing->cancelled_at ?? $listing->updated_at],
            self::PickedUp => [self::PickedUp, 'Picked up', $heldClaim?->picked_up_at ?? $listing->updated_at],
            default => [self::PickedUp, 'Picked up', null],
        };
    }

    /**
     * Whether this claim really held the listing, so it fills the "Someone claims it" step.
     * A hold that expired or a claim the claimer cancelled gave the food back; a claim
     * cancelled together with the listing (by the vendor) did hold it.
     */
    private function countsAsHeld(Listing $listing, ?Claim $claim): bool
    {
        return match ($claim?->status) {
            ClaimStatus::Pending, ClaimStatus::Accepted, ClaimStatus::PickedUp, ClaimStatus::NoShow => true,
            ClaimStatus::Cancelled => $listing->cancelled_at !== null
                && $claim->cancelled_at?->equalTo($listing->cancelled_at) === true,
            default => false,
        };
    }

    private function indexOf(string $stage): int
    {
        return match ($stage) {
            self::PartnersOnly => 0,
            self::Open => 1,
            self::Claimed => 2,
            default => 3,
        };
    }

    /**
     * done, current, upcoming, skipped (passed without being reached) or failed.
     */
    private function stateOf(int $index, int $currentIndex, string $current, ?Carbon $reachedAt): string
    {
        if ($index > $currentIndex) {
            return 'upcoming';
        }

        if ($index < $currentIndex) {
            return $reachedAt ? 'done' : 'skipped';
        }

        return match ($current) {
            self::PickedUp => 'done',
            self::Expired, self::Cancelled => 'failed',
            default => 'current',
        };
    }
}
