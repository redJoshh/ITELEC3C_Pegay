<?php

namespace App\Actions\Notifications;

use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Notifications\CharityWindowEnded;
use App\Notifications\PriorityWindowClosing;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * A13: the clock-driven alerts, checked every minute (`pegay:notify-priority-windows`).
 *
 * - Closing soon: a partners-only window ends within `closing_soon_minutes` and nobody holds
 *   the listing, so its partner charities get a last call.
 * - Window ended: a partners-only window ended in the last `window_ended_lookback_minutes`
 *   with nobody holding the listing, so its vendor learns it is open to everyone.
 *
 * Both read the clock (`priority_ends_at`), not the stored status, so they work whether or
 * not B10's bulk update has run yet. Each listing is announced once: the cache remembers it.
 */
class NotifyPriorityWindows
{
    public function __construct(private NotifySubscribers $notifySubscribers) {}

    /**
     * @return array{closing: int, ended: int} how many listings were announced
     */
    public function handle(): array
    {
        return [
            'closing' => $this->announceClosingWindows(),
            'ended' => $this->announceEndedWindows(),
        ];
    }

    private function announceClosingWindows(): int
    {
        $minutes = (int) config('pegay.notifications.closing_soon_minutes', 10);

        $listings = $this->unheldListings()
            ->where('listing_status', ListingStatus::Priority->value)
            ->where('priority_ends_at', '>', now())
            ->where('priority_ends_at', '<=', now()->addMinutes($minutes))
            ->get();

        return $listings->filter(fn (Listing $listing): bool => $this->firstTime('window-closing', $listing))
            ->each(fn (Listing $listing) => $this->notifySubscribers->send(
                $this->notifySubscribers->partnerCharitiesOf($listing->vendor_id),
                new PriorityWindowClosing($listing),
            ))
            ->count();
    }

    private function announceEndedWindows(): int
    {
        $minutes = (int) config('pegay.notifications.window_ended_lookback_minutes', 60);

        $listings = $this->unheldListings()
            ->whereIn('listing_status', [ListingStatus::Priority->value, ListingStatus::Public->value])
            ->where('priority_ends_at', '<=', now())
            ->where('priority_ends_at', '>', now()->subMinutes($minutes))
            ->where('pickup_end', '>', now())
            ->with('vendor.user')
            ->get();

        return $listings->filter(fn (Listing $listing): bool => $this->firstTime('window-ended', $listing))
            ->each(fn (Listing $listing) => $this->notifySubscribers->send(
                [$listing->vendor?->user],
                new CharityWindowEnded($listing),
            ))
            ->count();
    }

    /**
     * Listings nobody holds or has picked up, with their vendor.
     *
     * @return Builder<Listing>
     */
    private function unheldListings(): Builder
    {
        return Listing::query()
            ->with('vendor')
            ->whereNotNull('priority_ends_at')
            ->whereDoesntHave('claims', fn (Builder $claim) => $claim
                ->whereIn('status', [...ClaimStatus::open(), ClaimStatus::PickedUp]));
    }

    /**
     * True the first time a listing is announced for this reason; remembered for a day.
     */
    private function firstTime(string $reason, Listing $listing): bool
    {
        return Cache::add("pegay:notified:{$reason}:{$listing->id}", true, now()->addDay());
    }
}
