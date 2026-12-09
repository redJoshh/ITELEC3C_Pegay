<?php

namespace App\Actions\Accounts;

use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A11: the profile page sends the avatar as a base64 data URL (FileReader in Profile.jsx).
 * The image is saved on the public disk and `users.avatar` keeps only its path.
 *
 * - a data URL replaces the picture;
 * - null removes it;
 * - the current avatar URL (sent back unchanged by the form) keeps it.
 */
class UpdateAvatar
{
    public const DATA_URL_PATTERN = '/^data:image\/(png|jpeg|jpg|webp);base64,/';

    public function handle(User $user, ?string $avatar): void
    {
        if ($avatar !== null && $avatar === self::urlFor($user)) {
            return;
        }

        $previousPath = $user->avatar;

        $user->avatar = $avatar === null ? null : $this->store($avatar);
        $user->save();

        if ($previousPath) {
            Storage::disk('public')->delete($previousPath);
        }
    }

    public static function urlFor(User $user): ?string
    {
        return $user->avatar ? Storage::disk('public')->url($user->avatar) : null;
    }

    /**
     * The decoded size of a data URL in bytes, or null when it is not a valid image data URL.
     */
    public static function decodedSize(string $dataUrl): ?int
    {
        if (preg_match(self::DATA_URL_PATTERN, $dataUrl) !== 1) {
            return null;
        }

        $bytes = base64_decode(Str::after($dataUrl, ','), true);

        return $bytes === false ? null : strlen($bytes);
    }

    private function store(string $dataUrl): string
    {
        preg_match(self::DATA_URL_PATTERN, $dataUrl, $matches);
        $extension = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
        $path = 'avatars/'.Str::uuid().'.'.$extension;

        Storage::disk('public')->put($path, base64_decode(Str::after($dataUrl, ','), true));

        return $path;
    }
}
