<?php

namespace App\Actions\Notifications;

use App\Enums\ClaimStatus;
use App\Models\User;
use App\Models\VendorProfile;
use App\Notifications\PegayNotification;
use App\Notifications\VendorWeeklySummary;
use App\Notifications\WeeklySummary;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * A13: the weekly redirected-meals summary (`pegay:send-weekly-summaries`, Mondays).
 *
 * Claimers get what they collected in the last 7 days, vendors what was picked up from them.
 * Only people with at least one pickup that week, who are active and subscribed, get a mail.
 */
class SendWeeklySummaries
{
    public function __construct(private NotifySubscribers $notifySubscribers) {}

    /**
     * @return array{claimers: int, vendors: int} how many summaries were sent
     */
    public function handle(): array
    {
        return [
            'claimers' => $this->sendToClaimers(),
            'vendors' => $this->sendToVendors(),
        ];
    }

    private function sendToClaimers(): int
    {
        $totals = $this->pickupsThisWeek()
            ->groupBy('claims.user_id')
            ->selectRaw('claims.user_id as owner_id, COUNT(*) as pickups, SUM(listings.quantity) as meals')
            ->get()
            ->keyBy('owner_id');

        return $this->sendEach($totals, WeeklySummary::key(), fn (object $row) => new WeeklySummary((int) $row->meals, (int) $row->pickups));
    }

    private function sendToVendors(): int
    {
        $byVendor = $this->pickupsThisWeek()
            ->groupBy('listings.vendor_id')
            ->selectRaw('listings.vendor_id, COUNT(*) as pickups, SUM(listings.quantity) as meals')
            ->get();

        $ownerIds = VendorProfile::whereKey($byVendor->pluck('vendor_id')->all())->pluck('user_id', 'id');

        $totals = $byVendor
            ->map(fn (object $row): object => (object) [...(array) $row, 'owner_id' => (int) ($ownerIds[$row->vendor_id] ?? 0)])
            ->keyBy('owner_id');

        return $this->sendEach($totals, VendorWeeklySummary::key(), fn (object $row) => new VendorWeeklySummary((int) $row->meals, (int) $row->pickups));
    }

    /**
     * @param  Collection<int|string, object>  $totals  keyed by user id
     * @param  callable(object): PegayNotification  $makeNotification
     */
    private function sendEach(Collection $totals, string $key, callable $makeNotification): int
    {
        $subscribedIds = $this->notifySubscribers->subscribedUserIds($key, $totals->keys()->map(fn ($id): int => (int) $id)->all());

        $users = User::query()
            ->whereKey($subscribedIds->all())
            ->where('is_active', true)
            ->get();

        foreach ($users as $user) {
            Notification::send($user, $makeNotification($totals[$user->id]));
        }

        return $users->count();
    }

    private function pickupsThisWeek(): Builder
    {
        return DB::table('claims')
            ->join('listings', 'listings.id', '=', 'claims.listing_id')
            ->where('claims.status', ClaimStatus::PickedUp->value)
            ->where('claims.picked_up_at', '>=', now()->subWeek());
    }
}
