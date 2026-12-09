<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Admin\ListUsers;
use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListUsersRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * A5: the admin verification queues for users, vendors and charities.
 */
class UserVerificationController extends Controller
{
    /**
     * Paginated users with the stat cards in `meta.stats`.
     */
    public function index(ListUsersRequest $request, ListUsers $listUsers): JsonResponse
    {
        $filters = $request->validated();

        return AdminUserResource::collection($listUsers->handle($filters))
            ->additional(['meta' => ['stats' => $listUsers->stats($filters['role'] ?? null)]])
            ->response();
    }

    public function approve(User $user): JsonResponse
    {
        return $this->setVerificationStatus($user, VerificationStatus::Verified);
    }

    public function reject(User $user): JsonResponse
    {
        return $this->setVerificationStatus($user, VerificationStatus::Rejected);
    }

    /**
     * Streams an uploaded ID or permit from the private disk.
     */
    public function document(User $user, string $type): Response
    {
        $path = $type === 'id'
            ? $user->picture_with_id
            : ($user->vendorProfile?->permit_path ?? $user->charityProfile?->permit_path);

        if (! $path || ! Storage::disk('local')->exists($path)) {
            return response()->json(['message' => 'Document not found.'], 404);
        }

        return Storage::disk('local')->response($path);
    }

    private function setVerificationStatus(User $user, VerificationStatus $status): JsonResponse
    {
        if ($user->hasRole(RoleName::Admin)) {
            return response()->json(['message' => 'Admin accounts cannot be changed here.'], 422);
        }

        $user->verification_status = $status;
        $user->save();

        return (new AdminUserResource($user->load(['role', 'vendorProfile', 'charityProfile'])))->response();
    }
}
