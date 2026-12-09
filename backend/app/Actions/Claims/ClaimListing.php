<?php

namespace App\Actions\Claims;

use App\Actions\Listings\ListingViewer;
use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * B4: a verified charity or recipient claims a listing with one tap.
 *
 * Everything is rechecked inside one transaction while the listing's row is locked
 * (`lockForUpdate`), so when two people tap at the same moment the second request
 * waits, then sees the first one's claim and gets a clean 409. Exactly one wins.
 *
 * The claim starts `pending` (the vendor accepts or declines it), gets a random
 * 4-digit pickup code that only the vendor's endpoints show, and holds the food
 * until the listing's pickup window ends (`hold_expires_at = pickup_end`).
 *
 * B9 (standing pickup auto-claim) reuses this action with `$isAuto = true`.
 */
class ClaimListing
{
    public function handle(User $user, Listing $listing, bool $isAuto = false): Claim
    {
        if ($user->isRestricted()) {
            $this->deny(403, 'Your account is restricted, so you cannot claim right now.');
        }

        try {
            return DB::transaction(function () use ($user, $listing, $isAuto): Claim {
                // Serialises one user's double taps, so the holding limit cannot be beaten by a race.
                User::whereKey($user->id)->lockForUpdate()->first();

                // Serialises everyone claiming this listing. The second request waits here.
                $listing = Listing::whereKey($listing->id)->with('vendor.user')->lockForUpdate()->firstOrFail();

                $this->ensureFirstClaimByUser($user, $listing);
                $this->ensureNotTaken($listing);
                $this->ensureStillOpen($listing);
                $this->ensureNotPartnersOnly($user, $listing);
                $this->ensureUnderHoldingLimit($user);

                return $this->createClaim($user, $listing, $isAuto);
            });
        } catch (UniqueConstraintViolationException) {
            $this->deny(422, 'You already had a claim on this listing, so you cannot claim it again.');
        }
    }

    /**
     * 409: someone else holds it (a pending or accepted claim).
     */
    private function ensureNotTaken(Listing $listing): void
    {
        $isTaken = $listing->listing_status === ListingStatus::Claimed
            || $listing->claims()->whereIn('status', ClaimStatus::open())->exists();

        if ($isTaken) {
            $this->deny(409, 'Someone else claimed this listing first.');
        }
    }

    /**
     * 422: picked up, expired, cancelled, past its pickup window, or the vendor was deactivated.
     * The pickup_end check means a late scheduler tick cannot let an old listing be claimed.
     */
    private function ensureStillOpen(Listing $listing): void
    {
        $isLive = in_array($listing->listing_status, [ListingStatus::Priority, ListingStatus::Public], true);

        if (! $isLive || $listing->pickup_end->isPast() || ! $listing->vendor?->user?->is_active) {
            $this->deny(422, 'This listing is already closed.');
        }
    }

    /**
     * 422: one claim per user per listing, even after a cancel or decline
     * (the unique key on claims (listing_id, user_id) backs this up).
     * Checked first so a double tap by the holder is not reported as "someone else".
     */
    private function ensureFirstClaimByUser(User $user, Listing $listing): void
    {
        $previousClaim = $listing->claims()->where('user_id', $user->id)->first();

        if ($previousClaim && in_array($previousClaim->status, ClaimStatus::open(), true)) {
            $this->deny(422, 'You already claimed this listing.');
        }

        if ($previousClaim) {
            $this->deny(422, 'You already had a claim on this listing, so you cannot claim it again.');
        }
    }

    /**
     * 403: inside the partners-only window, only approved partner charities may claim.
     * ListingViewer::isLocked() checks priority_ends_at itself, not only the status.
     */
    private function ensureNotPartnersOnly(User $user, Listing $listing): void
    {
        if (ListingViewer::for($user)->isLocked($listing)) {
            $this->deny(403, 'This listing is for partner charities right now.');
        }
    }

    /**
     * 422: a charity may hold 3 listings at once, a recipient 1 (config pegay.claims.max_holding).
     * Claims on listings whose pickup window has ended no longer count.
     */
    private function ensureUnderHoldingLimit(User $user): void
    {
        $roleName = $user->role?->role_name;
        $limit = (int) (config('pegay.claims.max_holding')[$roleName] ?? 0);

        if ($limit < 1) {
            $this->deny(403, 'Only charities and individuals can claim food.');
        }

        $holding = Claim::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ClaimStatus::open())
            ->whereHas('listing', fn ($query) => $query->where('pickup_end', '>', now()))
            ->count();

        if ($holding >= $limit) {
            $this->deny(422, $limit === 1
                ? 'Pick up or cancel the food you already claimed first.'
                : "You can hold {$limit} listings at a time. Pick one up or cancel it first.");
        }
    }

    private function createClaim(User $user, Listing $listing, bool $isAuto): Claim
    {
        $now = now();

        $claim = new Claim;
        $claim->forceFill([
            'listing_id' => $listing->id,
            'user_id' => $user->id,
            'status' => ClaimStatus::Pending,
            'pickup_code' => str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT),
            'code_attempts' => 0,
            'is_auto' => $isAuto,
            'claimed_at' => $now,
            'hold_expires_at' => $listing->pickup_end,
        ])->save();

        $isPriorityWindowOver = ! ($listing->priority_ends_at?->isFuture() ?? false);

        $listing->forceFill([
            'listing_status' => ListingStatus::Claimed,
            'opened_to_public_at' => $isPriorityWindowOver ? ($listing->opened_to_public_at ?? $now) : $listing->opened_to_public_at,
        ])->save();

        return $claim->setRelation('listing', $listing);
    }

    /**
     * A JSON error with our own message (same pattern as ShowListing).
     */
    private function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
