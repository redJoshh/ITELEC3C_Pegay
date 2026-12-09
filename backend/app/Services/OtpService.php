<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public function secondsUntilResend(User $user): int
    {
        $last = $user->otps()->latest('id')->first();
        if (! $last) {
            return 0;
        }

        $elapsed = now()->timestamp - $last->created_at->timestamp;
        $resendSeconds = (int) config('pegay.otp.resend_seconds', 60);

        return max(0, $resendSeconds - $elapsed);
    }

    public function issue(User $user): void
    {
        $code = (string) random_int(100000, 999999);
        $minutes = (int) config('pegay.otp.ttl_minutes', 5);

        DB::transaction(function () use ($user, $code, $minutes) {
            $user->otps()->delete();            // only one valid code at a time
            $user->otps()->create([
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes($minutes),
            ]);
        });

        Mail::to($user->email)->send(new OtpCodeMail($code, $minutes));
    }

    public function verify(User $user, string|int $code): bool
    {
        $otp = $user->otps()->latest('id')->first();
        $maxAttempts = (int) config('pegay.otp.max_attempts', 5);

        if (! $otp || $otp->expires_at->isPast() || $otp->attempts >= $maxAttempts) {
            return false;
        }

        $otp->increment('attempts');

        if (! Hash::check((string) $code, $otp->code)) {
            return false;
        }

        $user->otps()->delete();                // single use

        return true;
    }
}
