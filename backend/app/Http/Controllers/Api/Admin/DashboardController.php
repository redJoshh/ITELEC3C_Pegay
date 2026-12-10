<?php

namespace App\Http\Controllers\Api\Admin;

use App\Actions\Admin\AdminDashboard;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * A7: GET /admin/dashboard.
 */
class DashboardController extends Controller
{
    public function __invoke(AdminDashboard $adminDashboard): JsonResponse
    {
        return response()->json([...$adminDashboard->handle(), 'server_time' => now()]);
    }
}
