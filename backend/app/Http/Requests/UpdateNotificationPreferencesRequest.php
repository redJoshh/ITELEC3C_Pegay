<?php

namespace App\Http\Requests;

use App\Actions\Accounts\NotificationSettings;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A11: PUT /me/notifications with a JSON array `[{ notification_id, is_subscribed }]`
 * (charity.jsx `saveNotifications`). Only the types shown to this user's role are accepted.
 */
class UpdateNotificationPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedIds = NotificationSettings::typesFor($this->user())->pluck('id')->all();

        return [
            '*' => ['array:notification_id,is_subscribed'],
            '*.notification_id' => ['required', 'integer', 'distinct', Rule::in($allowedIds)],
            '*.is_subscribed' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['*.notification_id.in' => 'This notification is not available for your account.'];
    }
}
