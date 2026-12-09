<?php

namespace App\Http\Requests;

use App\Enums\RoleName;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A11: the contact tab of charity and vendor settings (charity.jsx `saveContact`, vendor.jsx `saveVendorContact`).
 * Charities also send their `contact_role`.
 */
class UpdateContactRequest extends FormRequest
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
        $rules = [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone_number' => ['nullable', 'string', 'max:20'],
        ];

        if ($this->user()->hasRole(RoleName::Charity)) {
            $rules['contact_role'] = ['nullable', 'string', 'max:100'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.unique' => 'That email is already used by another account.'];
    }
}
