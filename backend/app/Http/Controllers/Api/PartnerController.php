<?php

namespace App\Http\Controllers\Api;

use App\Actions\Partners\CharityPartnersView;
use App\Actions\Partners\RequestPartnership;
use App\Actions\Partners\UnlinkPartnership;
use App\Http\Controllers\Controller;
use App\Models\CharityProfile;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * B7: the charity's side of partnerships. Every endpoint returns the Partners page payload
 * (`charity.jsx` `getPartners`), so the page can redraw from the response.
 */
class PartnerController extends Controller
{
    public function __construct(private readonly CharityPartnersView $view) {}

    public function index(Request $request): JsonResponse
    {
        return $this->respond($request, $this->charity($request));
    }

    /**
     * Asks a vendor to partner (pending until the vendor approves).
     */
    public function store(Request $request, VendorProfile $vendor, RequestPartnership $requestPartnership): JsonResponse
    {
        $charity = $this->charity($request);
        $requestPartnership->handle($charity, $vendor);

        return $this->respond($request, $charity, 201);
    }

    /**
     * Unlinks from a vendor, or withdraws a pending request.
     */
    public function destroy(Request $request, VendorProfile $vendor, UnlinkPartnership $unlinkPartnership): JsonResponse
    {
        $charity = $this->charity($request);
        $unlinkPartnership->byCharity($charity, $vendor);

        return $this->respond($request, $charity);
    }

    private function charity(Request $request): CharityProfile
    {
        return $request->user()->charityProfile
            ?? throw new HttpResponseException(response()->json(['message' => 'Only charity partners have partners.'], 403));
    }

    private function respond(Request $request, CharityProfile $charity, int $status = 200): JsonResponse
    {
        return response()->json([
            ...$this->view->handle($request->user(), $charity),
            'server_time' => now(),
        ], $status);
    }
}
