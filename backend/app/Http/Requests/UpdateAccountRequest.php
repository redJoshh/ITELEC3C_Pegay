<?php

namespace App\Http\Requests;

use App\Actions\Accounts\UpdateAvatar;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A11: PATCH /me (profile.jsx `updateProfile`). Fields that are left out stay unchanged.
 */
class UpdateAccountRequest extends FormRequest
{
    public const MAX_AVATAR_BYTES = 2 * 1024 * 1024;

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
            'full_name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone_number' => ['sometimes', 'nullable', 'string', 'max:20'],
            'avatar' => ['sometimes', 'nullable', 'string', $this->avatarRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.unique' => 'That email is already used by another account.'];
    }

    /**
     * The avatar is either the user's current avatar URL or a png, jpeg or webp data URL of at most 2 MB.
     */
    private function avatarRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === UpdateAvatar::urlFor($this->user())) {
                return;
            }

            $size = UpdateAvatar::decodedSize((string) $value);

            if ($size === null) {
                $fail('The avatar must be a PNG, JPEG or WebP image.');
            } elseif ($size > self::MAX_AVATAR_BYTES) {
                $fail('The avatar must not be larger than 2 MB.');
            }
        };
    }
}
