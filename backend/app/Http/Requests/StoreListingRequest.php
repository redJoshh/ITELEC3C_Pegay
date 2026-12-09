<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * B1: a vendor posts surplus food. Access is checked by the `role:vendor` and `verified` middleware.
 */
class StoreListingRequest extends FormRequest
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
        return [
            'food_name' => ['required', 'string', 'max:255'],
            'food_description' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'pickup_start' => ['required', 'date'],
            'pickup_end' => ['required', 'date', 'after:pickup_start', 'after:now'],
            'priority_ends_at' => ['nullable', 'date', 'after_or_equal:pickup_start', 'before_or_equal:pickup_end'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pickup_end.after' => 'The pickup end must be after the pickup start and in the future.',
            'priority_ends_at.before_or_equal' => 'The partners-only window must end before the pickup window closes.',
        ];
    }
}
