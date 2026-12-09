<?php

namespace App\Actions\Admin;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * A5: the admin verification queues (users, vendors, charities) and their stat cards.
 *
 * Admin accounts are never listed. The stat cards count everyone in the chosen role,
 * ignoring `status` and `search`, so the cards stay the same while the admin filters.
 */
class ListUsers
{
    /**
     * @param  array{role?: ?string, status?: ?string, search?: ?string, per_page?: int|string|null}  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        $query = $this->baseQuery($filters['role'] ?? null)
            ->with(['role', 'vendorProfile', 'charityProfile']);

        $this->filterByStatus($query, $filters['status'] ?? null);

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $this->search($query, $search);
        }

        return $query->latest('id')->paginate((int) ($filters['per_page'] ?? 15));
    }

    /**
     * One aggregate query for the stat cards.
     *
     * @return array{total: int, verified: int, pending: int, rejected: int, deactivated: int}
     */
    public function stats(?string $role): array
    {
        $row = $this->baseQuery($role)
            ->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN verification_status = 'verified' THEN 1 ELSE 0 END) as verified")
            ->selectRaw("SUM(CASE WHEN verification_status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN verification_status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->selectRaw('SUM(CASE WHEN is_active THEN 0 ELSE 1 END) as deactivated')
            ->first();

        return [
            'total' => (int) ($row->total ?? 0),
            'verified' => (int) ($row->verified ?? 0),
            'pending' => (int) ($row->pending ?? 0),
            'rejected' => (int) ($row->rejected ?? 0),
            'deactivated' => (int) ($row->deactivated ?? 0),
        ];
    }

    /**
     * Non-admin users, optionally of one role.
     *
     * @return Builder<User>
     */
    private function baseQuery(?string $role): Builder
    {
        return User::query()->whereHas('role', function (Builder $query) use ($role): void {
            $query->where('role_name', '!=', RoleName::Admin->value);

            if ($role !== null) {
                $query->where('role_name', $role);
            }
        });
    }

    /**
     * @param  Builder<User>  $query
     */
    private function filterByStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            'pending', 'verified', 'rejected' => $query->where('verification_status', $status),
            'active' => $query->where('is_active', true),
            'deactivated' => $query->where('is_active', false),
            default => null,
        };
    }

    /**
     * Matches the person's name or email, or the vendor or charity name.
     *
     * @param  Builder<User>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $like = '%'.$search.'%';

        $query->where(fn (Builder $match) => $match
            ->where('full_name', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orWhereHas('vendorProfile', fn (Builder $vendor) => $vendor->where('vendor_name', 'like', $like))
            ->orWhereHas('charityProfile', fn (Builder $charity) => $charity->where('charity_name', 'like', $like)));
    }
}
