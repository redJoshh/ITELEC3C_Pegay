<?php

namespace App\Http\Requests;

use App\Enums\PickUpMode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * B8: a charity saves standing or manual pickup per linked vendor. Access is checked by
 * the `role:charity` middleware; which vendors may be changed is checked by the action.
 *
 * The frontend (`charity.jsx` `saveLinks`) sends a top-level JSON array of links; a
 * `{ "links": [...] }` body is accepted too. Extra fields on each link are ignored.
 */
class UpdatePickupSettingsRequest extends FormRequest
{
    public const DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Puts a top-level array under `links`, so the rules can name it.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        $body = $this->json()->all();

        return array_is_list($body) ? ['links' => $body] : $body;
    }

    /**
     * Days and times are only checked (and kept) for standing pickups; manual clears them.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $standingOnly = 'exclude_unless:links.*.pick_up_mode,'.PickUpMode::Standing->value;

        return [
            'links' => ['required', 'array', 'min:1'],
            'links.*' => ['array'],
            'links.*.vendor_id' => ['required', 'integer', 'distinct'],
            'links.*.pick_up_mode' => ['required', Rule::enum(PickUpMode::class)],
            'links.*.days' => [$standingOnly, 'required', 'array', 'min:1'],
            'links.*.days.*' => ['string', 'distinct', Rule::in(self::DAYS)],
            'links.*.standing_pickup_start' => [$standingOnly, 'required', 'date_format:H:i,H:i:s'],
            'links.*.standing_pickup_end' => [$standingOnly, 'required', 'date_format:H:i,H:i:s'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'links.required' => 'Send at least one linked vendor.',
            'links.*.days.required' => 'Pick at least one day.',
            'links.*.days.min' => 'Pick at least one day.',
            'links.*.days.*.in' => 'Days must be Mon, Tue, Wed, Thu, Fri, Sat or Sun.',
            'links.*.pick_up_mode.*' => 'Pickup mode must be manual or standing.',
            'links.*.standing_pickup_start.required' => 'Set a start time for the standing pickup.',
            'links.*.standing_pickup_start.date_format' => 'Times must look like 19:00.',
            'links.*.standing_pickup_end.date_format' => 'Times must look like 19:00.',
            'links.*.standing_pickup_end.required' => 'Set an end time for the standing pickup.',
        ];
    }

    /**
     * @return list<array{vendor_id: int, pick_up_mode: string, days?: list<string>, standing_pickup_start?: string, standing_pickup_end?: string}>
     */
    public function pickupSettings(): array
    {
        return array_values($this->validated('links'));
    }
}
