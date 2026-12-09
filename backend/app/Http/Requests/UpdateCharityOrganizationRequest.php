<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A11: the organization tab of charity settings (charity.jsx `saveOrganization`). Access is checked by `role:charity`.
 */
class UpdateCharityOrganizationRequest extends FormRequest
{
    /**
     * The choices offered by frontend/src/pages/settings/OrganizationTab.jsx.
     *
     * @var list<string>
     */
    public const ORGANIZATION_TYPES = [
        'Registered nonprofit',
        'Food bank',
        'Community kitchen',
        'Shelter',
        'Church or religious group',
        'School feeding program',
        'Other',
    ];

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
            'charity_name' => ['required', 'string', 'max:255'],
            'registration_number' => ['nullable', 'string', 'max:100'],
            'organization_type' => ['nullable', 'string', 'in:'.implode(',', self::ORGANIZATION_TYPES)],
            'service_area' => ['nullable', 'string', 'max:255'],
        ];
    }
}
