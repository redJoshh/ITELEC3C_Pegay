<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * B1: a vendor cancels one or more of their listings. Access is checked by middleware.
 */
class CancelListingsRequest extends FormRequest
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
            'listing_ids' => ['required', 'array', 'min:1', 'max:50'],
            'listing_ids.*' => ['integer', 'distinct'],
        ];
    }
}
