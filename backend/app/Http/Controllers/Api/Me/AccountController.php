<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Accounts\DeactivateOwnAccount;
use App\Actions\Accounts\UpdateAvatar;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAccountRequest;
use App\Http\Requests\UpdateContactRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * A11: the signed-in user edits their own details.
 */
class AccountController extends Controller
{
    /**
     * PATCH /me: name, email, phone and avatar (profile.jsx `updateProfile`).
     */
    public function update(UpdateAccountRequest $request, UpdateAvatar $updateAvatar): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $user->fill(Arr::only($data, ['full_name', 'email', 'phone_number']))->save();

        if (array_key_exists('avatar', $data)) {
            $updateAvatar->handle($user, $data['avatar']);
        }

        return $this->respond($user);
    }

    /**
     * PUT /me/charity/contact and /me/vendor/contact: the contact tab of settings.
     * A charity's `contact_role` is saved on its charity profile.
     */
    public function updateContact(UpdateContactRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            $user->fill(Arr::only($data, ['full_name', 'email', 'phone_number']))->save();

            if (array_key_exists('contact_role', $data) && $user->charityProfile) {
                $user->charityProfile->update(['contact_role' => $data['contact_role']]);
            }
        });

        return $this->respond($user);
    }

    /**
     * POST /me/deactivate (A12): turns the account off and signs it out everywhere.
     */
    public function deactivate(Request $request, DeactivateOwnAccount $deactivateOwnAccount): Response
    {
        $deactivateOwnAccount->handle($request->user());

        return response()->noContent();
    }

    private function respond(User $user): JsonResponse
    {
        return (new UserResource($user->load(['role', 'vendorProfile', 'charityProfile'])))->response();
    }
}
