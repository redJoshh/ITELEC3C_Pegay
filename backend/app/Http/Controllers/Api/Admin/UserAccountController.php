<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Accounts\DeactivateAccount;
use App\Enums\RoleName;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * A6: an admin turns accounts off and on again. Admin accounts cannot be changed here.
 */
class UserAccountController extends Controller
{
    /**
     * Deactivates the account and revokes all of its tokens.
     */
    public function deactivate(User $user, DeactivateAccount $deactivateAccount): JsonResponse
    {
        if ($user->hasRole(RoleName::Admin)) {
            return response()->json(['message' => 'Admin accounts cannot be deactivated.'], 422);
        }

        return $this->respond($deactivateAccount->handle($user));
    }

    /**
     * Reactivates the account. The user logs in again to get a new token.
     */
    public function activate(User $user): JsonResponse
    {
        if ($user->hasRole(RoleName::Admin)) {
            return response()->json(['message' => 'Admin accounts cannot be changed here.'], 422);
        }

        $user->is_active = true;
        $user->save();

        return $this->respond($user);
    }

    private function respond(User $user): JsonResponse
    {
        return (new UserResource($user->load(['role', 'vendorProfile', 'charityProfile'])))->response();
    }
}
