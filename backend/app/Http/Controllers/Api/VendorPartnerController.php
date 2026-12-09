<?php

namespace App\Http\Controllers\Api;

use App\Actions\Partners\ApprovePartnership;
use App\Actions\Partners\DeclinePartnership;
use App\Actions\Partners\LinkCharity;
use App\Actions\Partners\MovePartnerUp;
use App\Actions\Partners\UnlinkPartnership;
use App\Actions\Partners\VendorPartnersView;
use App\Http\Controllers\Controller;
use App\Models\CharityProfile;
use App\Models\VendorProfile;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * B7: the vendor's side of partnerships. Every endpoint returns
 * `{ partners, requests, other_charities, server_time }`, the partner slice of the vendor
 * dashboard; once A9's dashboard exists these can return that payload instead.
 */
class VendorPartnerController extends Controller
{
    public function __construct(private readonly VendorPartnersView $view) {}

    public function index(Request $request): JsonResponse
    {
        return $this->respond($this->vendor($request));
    }

    /**
     * Links a verified charity directly: approved, last in line.
     */
    public function store(Request $request, CharityProfile $charity, LinkCharity $linkCharity): JsonResponse
    {
        $vendor = $this->vendor($request);
        $linkCharity->handle($vendor, $charity);

        return $this->respond($vendor, 201);
    }

    public function approve(Request $request, CharityProfile $charity, ApprovePartnership $approvePartnership): JsonResponse
    {
        $vendor = $this->vendor($request);
        $approvePartnership->handle($vendor, $charity);

        return $this->respond($vendor);
    }

    public function decline(Request $request, CharityProfile $charity, DeclinePartnership $declinePartnership): JsonResponse
    {
        $vendor = $this->vendor($request);
        $declinePartnership->handle($vendor, $charity);

        return $this->respond($vendor);
    }

    public function destroy(Request $request, CharityProfile $charity, UnlinkPartnership $unlinkPartnership): JsonResponse
    {
        $vendor = $this->vendor($request);
        $unlinkPartnership->byVendor($vendor, $charity);

        return $this->respond($vendor);
    }

    public function moveUp(Request $request, CharityProfile $charity, MovePartnerUp $movePartnerUp): JsonResponse
    {
        $vendor = $this->vendor($request);
        $movePartnerUp->handle($vendor, $charity);

        return $this->respond($vendor);
    }

    private function vendor(Request $request): VendorProfile
    {
        return $request->user()->vendorProfile
            ?? throw new HttpResponseException(response()->json(['message' => 'Only vendors can manage partners.'], 403));
    }

    private function respond(VendorProfile $vendor, int $status = 200): JsonResponse
    {
        return response()->json([
            ...$this->view->handle($vendor),
            'server_time' => now(),
        ], $status);
    }
}
