<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Accounts\ProfileSummary;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A10: GET /me/profile-summary for charities and recipients.
 */
class ProfileSummaryController extends Controller
{
    public function __invoke(Request $request, ProfileSummary $profileSummary): JsonResponse
    {
        return response()->json($profileSummary->handle($request->user()->loadMissing('charityProfile')));
    }
}
