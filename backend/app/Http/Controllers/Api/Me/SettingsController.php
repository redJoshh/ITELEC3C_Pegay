<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Accounts\SettingsPage;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A11: everything a Settings page shows, in one request.
 */
class SettingsController extends Controller
{
    /**
     * GET /me/charity-settings (charity.jsx `getCharitySettings`).
     */
    public function charity(Request $request, SettingsPage $settingsPage): JsonResponse
    {
        $user = $request->user();
        $charity = $user->charityProfile;

        if (! $charity) {
            return response()->json(['message' => 'Only charity partners have these settings.'], 403);
        }

        return response()->json($settingsPage->forCharity($user, $charity));
    }

    /**
     * GET /me/vendor-settings (vendor.jsx `getVendorSettings`).
     */
    public function vendor(Request $request, SettingsPage $settingsPage): JsonResponse
    {
        $user = $request->user();
        $vendor = $user->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors have these settings.'], 403);
        }

        return response()->json($settingsPage->forVendor($user, $vendor));
    }
}
