<?php

namespace App\Actions\Claims;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B5: the claimer types the 4-digit code the vendor tells them at the counter.
 *
 * The right code marks the claim and the listing `picked_up`. A wrong code adds one to
 * `code_attempts`; after `pegay.claims.code_max_attempts` (5) wrong codes the claimer
 * is blocked (429) and the vendor has to tap "Picked up" on their side (ConfirmPickup).
 *
 * The code itself is never returned: only the vendor's endpoints show it.
 *
 * Errors are decided inside the transaction but thrown after it commits. Throwing inside
 * `DB::transaction` would roll back the `code_attempts` increment, and then a wrong
 * guess would cost nothing.
 */
class VerifyPickupCode
{
    public function __construct(private readonly CompletePickup $completePickup) {}

    public function handle(User $user, Listing $listing, string $code): Claim
    {
        /** @var Claim|array{0: int, 1: string} $outcome */
        $outcome = DB::transaction(function () use ($user, $listing, $code): Claim|array {
            // Same lock order as AcceptClaim, DeclineClaim and ConfirmPickup: listing, then claim.
            $listing = Listing::whereKey($listing->id)->lockForUpdate()->first();

            $claim = $listing?->claims()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            return $this->check($listing, $claim, $code)
                ?? $this->completePickup->handle($listing, $claim);
        });

        if (is_array($outcome)) {
            [$status, $message] = $outcome;

            throw new HttpResponseException(response()->json(['message' => $message], $status));
        }

        return $outcome;
    }

    /**
     * Returns [status, message] when the pickup is refused, or null when the code is right.
     * A wrong code is saved here, inside the transaction, before the error is returned.
     *
     * @return array{0: int, 1: string}|null
     */
    private function check(?Listing $listing, ?Claim $claim, string $code): ?array
    {
        $maxAttempts = (int) config('pegay.claims.code_max_attempts', 5);

        if (! $listing || ! $claim || ! in_array($claim->status, [...ClaimStatus::open(), ClaimStatus::PickedUp], true)) {
            return [404, 'You have no claim on this listing.'];
        }

        if ($claim->status === ClaimStatus::PickedUp) {
            return [422, 'This pickup is already done.'];
        }

        if ($claim->code_attempts >= $maxAttempts) {
            return [429, 'Too many wrong codes. Ask the vendor to tap Picked up on their side.'];
        }

        if ($listing->pickup_end->isPast()) {
            return [422, 'The pickup window has closed.'];
        }

        if ($claim->status === ClaimStatus::Pending) {
            return [422, 'The vendor has not accepted your claim yet. Ask them at the counter.'];
        }

        if (! hash_equals((string) $claim->pickup_code, $code)) {
            $claim->forceFill(['code_attempts' => $claim->code_attempts + 1])->save();

            $triesLeft = $maxAttempts - $claim->code_attempts;

            return [422, $triesLeft > 0
                ? "Wrong code. {$triesLeft} ".($triesLeft === 1 ? 'try' : 'tries').' left.'
                : 'Wrong code. No tries left. Ask the vendor to confirm the pickup.'];
        }

        return null;
    }
}
