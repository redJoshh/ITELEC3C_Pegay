<?php

namespace App\Http\Controllers\Api\Me;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCharityOrganizationRequest;
use App\Http\Requests\UpdateVendorBusinessRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

/**
 * A11: a charity edits its organization, a vendor edits its business.
 */
class OrganizationController extends Controller
{
    /**
     * PUT /me/charity/organization (charity.jsx `saveOrganization`). Responds with the saved fields.
     */
    public function updateCharity(UpdateCharityOrganizationRequest $request): JsonResponse
    {
        $charity = $request->user()->charityProfile;

        if (! $charity) {
            return response()->json(['message' => 'Only charity partners have these settings.'], 403);
        }

        $charity->update($request->validated());

        return response()->json([
            'data' => $charity->only(['charity_name', 'registration_number', 'organization_type', 'service_area']),
        ]);
    }

    /**
     * PUT /me/vendor/business (vendor.jsx `saveBusiness`). Responds with the user, like the frontend.
     */
    public function updateVendor(UpdateVendorBusinessRequest $request): JsonResponse
    {
        $user = $request->user();
        $vendor = $user->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors have these settings.'], 403);
        }

        $data = $request->validated();

        $vendor->update([
            'vendor_name' => $data['vendor_name'],
            'contact_number' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'description' => $data['description'] ?? null,
        ]);

        return (new UserResource($user->load(['role', 'vendorProfile', 'charityProfile'])))->response();
    }
}
