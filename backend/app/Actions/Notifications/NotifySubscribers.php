<?php

namespace App\Actions\Notifications;

use App\Enums\LinkStatus;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\PegayNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * A13: sends a notification only to active users who switched that type on (A11).
 * A type with no saved choice counts as off, the same rule as the Settings page.
 */
class NotifySubscribers
{
    /**
     * @param  iterable<int, User|null>  $users
     * @return int how many users were notified
     */
    public function send(iterable $users, PegayNotification $notification): int
    {
        $candidates = collect($users)
            ->filter(fn (?User $user): bool => $user !== null && $user->is_active)
            ->unique('id')
            ->values();

        if ($candidates->isEmpty()) {
            return 0;
        }

        $subscribedIds = $this->subscribedUserIds($notification::key(), $candidates->pluck('id')->all());
        $recipients = $candidates->filter(fn (User $user): bool => $subscribedIds->contains($user->id));

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, $notification);
        }

        return $recipients->count();
    }

    /**
     * The accounts of the charities with an approved link to this vendor (B7), the people a
     * vendor's partners-only window is for. Inactive accounts are dropped later by send().
     *
     * @return EloquentCollection<int, User>
     */
    public function partnerCharitiesOf(int $vendorId): EloquentCollection
    {
        return User::query()
            ->whereHas('charityProfile.vendorLinks', fn (Builder $link) => $link
                ->where('vendor_id', $vendorId)
                ->where('status', LinkStatus::Approved->value))
            ->get();
    }

    /**
     * The ids, among `$userIds`, of users subscribed to the notification type `$key`.
     *
     * @param  list<int>  $userIds
     * @return Collection<int, int>
     */
    public function subscribedUserIds(string $key, array $userIds): Collection
    {
        if ($userIds === []) {
            return collect();
        }

        return NotificationPreference::query()
            ->whereIn('user_id', $userIds)
            ->where('is_subscribed', true)
            ->whereHas('notificationType', fn (Builder $type) => $type->where('key', $key))
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id);
    }
}
