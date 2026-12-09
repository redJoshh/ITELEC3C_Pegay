<?php

namespace App\Actions\Listings;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;

/**
 * B3: one listing for the claimer's detail page, with its stage tracker.
 *
 * Who may see it:
 * - anyone who ever claimed it, always (their claim history, even once it is closed);
 * - otherwise only while it is still live: not closed, vendor account active,
 *   and not inside a partners-only window the viewer is not a partner of.
 */
class ShowListing
{
    public function __construct(private readonly ListingStageTracker $tracker) {}

    /**
     * @return array{claim: ?Claim, current_stage: string, stages: list<array{key: string, label: string, reached_at: ?Carbon, state: string}>}
     */
    public function handle(ListingViewer $viewer, Listing $listing): array
    {
        $listing->loadMissing('vendor.user');

        $claims = $listing->claims()
            ->with('user:id,full_name')
            ->where(fn ($query) => $query
                ->whereIn('status', [...ClaimStatus::open(), ClaimStatus::PickedUp])
                ->orWhere('user_id', $viewer->user->id))
            ->latest('claimed_at')
            ->latest('id')
            ->get();

        $holderClaim = $claims->first(
            fn (Claim $claim): bool => in_array($claim->status, [...ClaimStatus::open(), ClaimStatus::PickedUp], true),
        );
        $viewerClaim = $claims->first(fn (Claim $claim): bool => (int) $claim->user_id === $viewer->user->id);

        $tracked = $this->tracker->track($listing, $holderClaim);
        $isClosed = in_array($tracked['current_stage'], ListingStageTracker::Closed, true);

        if (! $viewerClaim) {
            $this->ensureVisible($viewer, $listing, $isClosed);
        }

        if (! $holderClaim && $isClosed && $viewerClaim) {
            $tracked = $this->tracker->track($listing, $viewerClaim);
        }

        return [
            'claim' => $holderClaim ?? ($isClosed ? $viewerClaim : null),
            ...$tracked,
        ];
    }

    /**
     * 404 once the listing is closed or its vendor is deactivated, 403 while it is locked.
     */
    private function ensureVisible(ListingViewer $viewer, Listing $listing, bool $isClosed): void
    {
        if ($isClosed || ! $listing->vendor?->user?->is_active) {
            $this->deny(404, 'This listing is no longer available.');
        }

        if ($viewer->isLocked($listing)) {
            $this->deny(403, 'This listing is for partner charities right now. Its details show when it opens to everyone.');
        }
    }

    /**
     * A JSON error with our own message. abort(404) would be rewritten to
     * "API endpoint not found." by the exception handler in bootstrap/app.php.
     */
    private function deny(int $status, string $message): never
    {
        throw new HttpResponseException(response()->json(['message' => $message], $status));
    }
}
