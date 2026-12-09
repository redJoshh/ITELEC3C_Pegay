<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Accounts\NotificationSettings;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNotificationPreferencesRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A11: which notifications the signed-in user receives. Both endpoints return
 * the bare list `[{ notification_id, notification_name, is_subscribed }]` (API_CONTRACT.md).
 */
class NotificationPreferenceController extends Controller
{
    public function index(Request $request, NotificationSettings $settings): JsonResponse
    {
        return response()->json($settings->list($request->user()));
    }

    public function update(UpdateNotificationPreferencesRequest $request, NotificationSettings $settings): JsonResponse
    {
        return response()->json($settings->update($request->user(), $request->validated()));
    }
}
