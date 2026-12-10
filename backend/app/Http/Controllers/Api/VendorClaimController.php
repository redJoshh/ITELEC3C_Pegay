<?php

namespace App\Http\Controllers\Api;

use App\Actions\Claims\AcceptClaim;
use App\Actions\Claims\ConfirmPickup;
use App\Actions\Claims\DeclineClaim;
use App\Actions\Claims\ExcuseNoShow;
use App\Http\Controllers\Api\Concerns\RespondsWithVendorDashboard;
use App\Http\Controllers\Controller;
use App\Models\Claim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The vendor's side of a claim. Every action answers with the vendor dashboard payload
 * (A8 + A9), which the vendor pages put straight into their state.
 */
class VendorClaimController extends Controller
{
    use RespondsWithVendorDashboard;

    /**
     * B4: the vendor accepts a pending claim and holds the food for the claimer.
     */
    public function accept(Request $request, Claim $claim, AcceptClaim $acceptClaim): JsonResponse
    {
        $vendor = $request->user()->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors can accept claims.'], 403);
        }

        $acceptClaim->handle($vendor, $claim);

        return $this->vendorDashboard($request, $vendor);
    }

    /**
     * B4: the vendor declines a claim; the listing reopens for others.
     */
    public function decline(Request $request, Claim $claim, DeclineClaim $declineClaim): JsonResponse
    {
        $vendor = $request->user()->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors can decline claims.'], 403);
        }

        $declineClaim->handle($vendor, $claim);

        return $this->vendorDashboard($request, $vendor);
    }

    /**
     * B5: the vendor confirms that the claimer collected the food (no code needed).
     */
    public function confirmPickup(Request $request, Claim $claim, ConfirmPickup $confirmPickup): JsonResponse
    {
        $vendor = $request->user()->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors can confirm pickups.'], 403);
        }

        $confirmPickup->handle($vendor, $claim);

        return $this->vendorDashboard($request, $vendor);
    }

    /**
     * B11: the vendor excuses a missed pickup, so it is not a strike against the claimer.
     */
    public function excuse(Request $request, Claim $claim, ExcuseNoShow $excuseNoShow): JsonResponse
    {
        $vendor = $request->user()->vendorProfile;

        if (! $vendor) {
            return response()->json(['message' => 'Only vendors can excuse missed pickups.'], 403);
        }

        $excuseNoShow->handle($vendor, $claim);

        return $this->vendorDashboard($request, $vendor);
    }
}
