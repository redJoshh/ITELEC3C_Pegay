<?php

namespace App\Http\Controllers\Api;

use App\Actions\Partners\ApprovePartnership;
use App\Actions\Partners\DeclinePartnership;
use App\Actions\Partners\LinkCharity;
use App\Actions\Partners\MovePartnerUp;
use App\Actions\Partners\UnlinkPartnership;
use App\Actions\Partners\VendorPartnersView;
use App\Http\Controllers\Api\Concerns\RespondsWithVendorDashboard;
use App\Http\Controllers\Controller;
use App\Models\CharityProfile;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * B7: the vendor's side of partnerships. `GET /vendor/partners` returns only the partner slice
 * `{ partners, requests, other_charities, server_time }`; every change answers with the whole
 * vendor dashboard (A8 + A9), which the vendor pages put straight into their state.
 */
class VendorPartnerController extends Controller
{
    use RespondsWithVendorDashboard;

    public function __construct(private readonly VendorPartnersView $view) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            ...$this->view->handle($this->vendor($request)),
            'server_time' => now(),
        ]);
    }

    /**
     * Links a verified charity directly: approved, last in line.
     */
    public function store(Request $request, CharityProfile $charity, LinkCharity $linkCharity): JsonResponse
    {
        $vendor = $this->vendor($request);
        $linkCharity->handle($vendor, $charity);

        return $this->vendorDashboard($request, $vendor, 201);
    }

    public function approve(Request $request, CharityProfile $charity, ApprovePartnership $approvePartnership): JsonResponse
    {
        $vendor = $this->vendor($request);
        $approvePartnership->handle($vendor, $charity);

        return $this->vendorDashboard($request, $vendor);
    }

    public function decline(Request $request, CharityProfile $charity, DeclinePartnership $declinePartnership): JsonResponse
    {
        $vendor = $this->vendor($request);
        $declinePartnership->handle($vendor, $charity);

        return $this->vendorDashboard($request, $vendor);
    }

    public function destroy(Request $request, CharityProfile $charity, UnlinkPartnership $unlinkPartnership): JsonResponse
    {
        $vendor = $this->vendor($request);
        $unlinkPartnership->byVendor($vendor, $charity);

        return $this->vendorDashboard($request, $vendor);
    }

    public function moveUp(Request $request, CharityProfile $charity, MovePartnerUp $movePartnerUp): JsonResponse
    {
        $vendor = $this->vendor($request);
        $movePartnerUp->handle($vendor, $charity);

        return $this->vendorDashboard($request, $vendor);
    }

    private function vendor(Request $request): VendorProfile
    {
        return $request->user()->vendorProfile
            ?? throw new HttpResponseException(response()->json(['message' => 'Only vendors can manage partners.'], 403));
    }
}
