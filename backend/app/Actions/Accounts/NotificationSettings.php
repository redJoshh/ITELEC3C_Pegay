<?php

namespace App\Actions\Accounts;

use App\Enums\RoleName;
use App\Models\NotificationType;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * A11: which notifications a user can switch on or off, and their choices.
 *
 * Vendors get the types whose `role` is 'vendor'; charities and recipients get the
 * types with no role; admins get none. A type with no saved choice counts as off,
 * the same as the frontend's fake DB (charity.jsx, vendor.jsx).
 */
class NotificationSettings
{
    /**
     * @return Collection<int, NotificationType>
     */
    public static function typesFor(User $user): Collection
    {
        if ($user->hasRole(RoleName::Admin)) {
            return new Collection;
        }

        return NotificationType::query()
            ->when(
                $user->hasRole(RoleName::Vendor),
                fn ($query) => $query->where('role', RoleName::Vendor->value),
                fn ($query) => $query->whereNull('role'),
            )
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<array{notification_id: int, notification_name: string, is_subscribed: bool}>
     */
    public function list(User $user): array
    {
        $subscriptions = $user->notificationPreferences()->pluck('is_subscribed', 'notification_type_id');

        return self::typesFor($user)
            ->map(fn (NotificationType $type): array => [
                'notification_id' => $type->id,
                'notification_name' => $type->name,
                'is_subscribed' => (bool) ($subscriptions[$type->id] ?? false),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<array{notification_id: int|string, is_subscribed: bool|int|string}>  $choices
     * @return list<array{notification_id: int, notification_name: string, is_subscribed: bool}>
     */
    public function update(User $user, array $choices): array
    {
        foreach ($choices as $choice) {
            $user->notificationPreferences()->updateOrCreate(
                ['notification_type_id' => (int) $choice['notification_id']],
                ['is_subscribed' => filter_var($choice['is_subscribed'], FILTER_VALIDATE_BOOLEAN)],
            );
        }

        return $this->list($user);
    }
}
