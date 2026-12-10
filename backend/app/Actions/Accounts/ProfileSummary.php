<?php

namespace App\Actions\Accounts;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A10: the charity or recipient profile (`profile.jsx` `getProfileSummary`).
 *
 * The numbers come from stored claim statuses: `picked_up` (B5) and `no_show` (B10/B11),
 * so they match what the vendor and the restriction rules see. Two queries in all.
 */
class ProfileSummary
{
    private const ACTIVITY_LIMIT = 5;

    /**
     * @return array{
     *     stats: array{claims_completed: int, on_time_rate: int, meals: int, no_shows: int, months_active: int},
     *     organization: array{charity_name: string, is_verified: bool}|null,
     *     activity: list<array{claim_id: int, title: string, detail: string, when: string, claimed_at: mixed}>
     * }
     */
    public function handle(User $user): array
    {
        return [
            'stats' => $this->stats($user),
            'organization' => $user->charityProfile
                ? ['charity_name' => $user->charityProfile->charity_name, 'is_verified' => $user->isVerified()]
                : null,
            'activity' => $this->activity($user),
        ];
    }

    /**
     * @return array{claims_completed: int, on_time_rate: int, meals: int, no_shows: int, months_active: int}
     */
    private function stats(User $user): array
    {
        $row = DB::table('claims')
            ->join('listings', 'listings.id', '=', 'claims.listing_id')
            ->where('claims.user_id', $user->id)
            ->selectRaw('SUM(CASE WHEN claims.status = ? THEN 1 ELSE 0 END) as picked_up', [ClaimStatus::PickedUp->value])
            ->selectRaw('SUM(CASE WHEN claims.status = ? THEN 1 ELSE 0 END) as no_shows', [ClaimStatus::NoShow->value])
            ->selectRaw('SUM(CASE WHEN claims.status = ? THEN listings.quantity ELSE 0 END) as meals', [ClaimStatus::PickedUp->value])
            ->first();

        $pickedUp = (int) ($row->picked_up ?? 0);
        $noShows = (int) ($row->no_shows ?? 0);
        $finished = $pickedUp + $noShows;

        return [
            'claims_completed' => $pickedUp,
            'on_time_rate' => $finished > 0 ? (int) round($pickedUp / $finished * 100) : 100,
            'meals' => (int) ($row->meals ?? 0),
            'no_shows' => $noShows,
            'months_active' => max(1, (int) round($user->created_at->diffInDays(now()) / 30)),
        ];
    }

    /**
     * The newest claims, worded like the frontend's fake DB.
     *
     * @return list<array{claim_id: int, title: string, detail: string, when: string, claimed_at: mixed}>
     */
    private function activity(User $user): array
    {
        return $user->claims()
            ->with('listing.vendor:id,vendor_name')
            ->latest('claimed_at')
            ->latest('id')
            ->limit(self::ACTIVITY_LIMIT)
            ->get()
            ->map(fn (Claim $claim): array => [
                'claim_id' => $claim->id,
                'title' => 'Claimed surplus from '.($claim->listing?->vendor?->vendor_name ?? 'a vendor'),
                'detail' => $this->stateLabel($claim).' · '.$claim->listing?->food_name,
                'when' => self::timeAgo($claim->claimed_at),
                'claimed_at' => $claim->claimed_at,
            ])
            ->values()
            ->all();
    }

    private function stateLabel(Claim $claim): string
    {
        return match ($claim->status) {
            ClaimStatus::PickedUp => 'Picked up on time',
            ClaimStatus::NoShow => 'Not picked up',
            ClaimStatus::Cancelled => 'Cancelled',
            ClaimStatus::Declined => 'Declined by vendor',
            ClaimStatus::Expired => 'Expired',
            default => 'Awaiting pickup',
        };
    }

    /**
     * The same wording as `timeAgo()` in frontend/src/api/profile.jsx.
     */
    public static function timeAgo(?Carbon $date): string
    {
        if ($date === null) {
            return 'Just now';
        }

        $hours = (int) floor($date->diffInSeconds(now()) / 3600);

        return match (true) {
            $hours < 1 => 'Just now',
            $hours < 24 => "{$hours}hrs ago",
            $hours < 48 => 'Yesterday',
            default => intdiv($hours, 24).' days ago',
        };
    }
}
