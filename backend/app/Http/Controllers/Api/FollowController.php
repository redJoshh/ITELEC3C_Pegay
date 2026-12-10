<?php

namespace App\Http\Controllers\Api;

use App\Actions\Follows\ListFollows;
use App\Actions\Follows\ToggleFollow;
use App\Http\Controllers\Controller;
use App\Models\VendorProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Saved vendors (`follows.jsx`): the Saved page and the Save vendor button on a listing.
 */
class FollowController extends Controller
{
    /**
     * GET /follows: `{ data: [follow], server_time }`, `data` for the frontend's `http()` helper.
     */
    public function index(Request $request, ListFollows $listFollows): JsonResponse
    {
        return response()->json([
            'data' => $listFollows->handle($request->user()),
            'server_time' => now(),
        ]);
    }

    /**
     * POST /vendors/{vendor}/follow: saves the vendor, or unsaves it if already saved.
     */
    public function toggle(Request $request, VendorProfile $vendor, ToggleFollow $toggleFollow): JsonResponse
    {
        return response()->json([
            'vendor_id' => $vendor->id,
            'is_followed' => $toggleFollow->handle($request->user(), $vendor),
            'server_time' => now(),
        ]);
    }
}
