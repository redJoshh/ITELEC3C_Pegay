<?php

namespace App\Actions\Accounts;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns an account off and signs it out everywhere.
 *
 * Used by A6 (an admin deactivates someone) and, later, A12 (a user deactivates themselves).
 * Listings, claims and partner links are kept: Dev B's browse, detail, post and claim
 * actions already skip users whose `is_active` is false.
 */
class DeactivateAccount
{
    public function handle(User $user): User
    {
        DB::transaction(function () use ($user): void {
            $user->is_active = false;
            $user->save();

            $user->tokens()->delete();
        });

        return $user;
    }
}
