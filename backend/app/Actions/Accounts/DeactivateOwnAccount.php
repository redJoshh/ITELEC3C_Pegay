<?php

namespace App\Actions\Accounts;

use App\Actions\Listings\CancelListings;
use App\Enums\ClaimStatus;
use App\Enums\ListingStatus;
use App\Models\Claim;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

/**
 * A12: a charity, recipient or vendor deactivates their own account.
 *
 * Refused (422) while food is being held: a claim the user made, or for a vendor a claim
 * on one of their listings, that is still pending or accepted inside its pickup window.
 *
 * A vendor's unclaimed listings are cancelled first with Dev B's CancelListings (the
 * frontend's `deactivateVendor`). Claim history and partner links are kept: Dev B's
 * browse, priority window and standing auto-claim code already skips inactive users.
 */
class DeactivateOwnAccount
{
    public function __construct(
        private CancelListings $cancelListings,
        private DeactivateAccount $deactivateAccount,
    ) {}

    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            if ($this->hasOpenClaimAsClaimer($user)) {
                $this->deny('You have food waiting for pickup. Pick it up or cancel the claim before deactivating your account.');
            }

            $vendor = $user->vendorProfile;

            if ($vendor) {
                if ($this->hasOpenClaimOnListings($vendor->id)) {
                    $this->deny('Someone is coming for your food. Confirm or decline their claim before deactivating your account.');
                }

                $liveListingIds = $vendor->listings()
                    ->whereIn('listing_status', ListingStatus::claimable())
                    ->where('pickup_end', '>', now())
                    ->pluck('id')
                    ->all();

                $this->cancelListings->handle($vendor, $liveListingIds);
            }

            $this->deactivateAccount->handle($user);
        });
    }

    private function hasOpenClaimAsClaimer(User $user): bool
    {
        return $this->openClaims()->where('user_id', $user->id)->exists();
    }

    private function hasOpenClaimOnListings(int $vendorId): bool
    {
        return $this->openClaims()
            ->whereHas('listing', fn (Builder $listing) => $listing->where('vendor_id', $vendorId))
            ->exists();
    }

    /**
     * Pending or accepted claims whose listing's pickup window has not ended.
     *
     * @return Builder<Claim>
     */
    private function openClaims(): Builder
    {
        return Claim::query()
            ->whereIn('status', ClaimStatus::open())
            ->whereHas('listing', fn (Builder $listing) => $listing->where('pickup_end', '>', now()));
    }

    private function deny(string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], 422));
    }
}
