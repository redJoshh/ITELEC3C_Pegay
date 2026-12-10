<?php

namespace App\Http\Controllers\Api;

use App\Actions\Vendors\VendorDashboard;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A8 + A9: GET /vendor/dashboard. Unverified vendors may open it too (they see their
 * history and why they cannot post yet); posting itself is guarded by `verified` (B1).
 */
class VendorDashboardController extends Controller
{
    public function __invoke(Request $request, VendorDashboard $vendorDashboard): JsonResponse
    {
        $user = $request->user();
        $vendor = $user->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors can open this page.'], 403);
        }

        return response()->json([
            ...$vendorDashboard->handle($request, $user, $vendor),
            'server_time' => now(),
        ]);
    }
}
