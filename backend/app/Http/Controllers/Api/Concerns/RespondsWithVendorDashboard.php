<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Actions\Vendors\VendorDashboard;
use App\Models\VendorProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Every vendor action (post, cancel, accept, decline, confirm pickup, excuse, partner changes)
 * answers with Dev A's vendor dashboard payload (A8 + A9, `GET /vendor/dashboard`): the vendor
 * pages do `action(id).then((fresh) => setData(fresh))`, exactly like the fake `vendor.jsx`.
 */
trait RespondsWithVendorDashboard
{
    protected function vendorDashboard(Request $request, VendorProfile $vendor, int $status = 200): JsonResponse
    {
        return response()->json([
            ...app(VendorDashboard::class)->handle($request, $request->user(), $vendor),
            'server_time' => now(),
        ], $status);
    }
}
