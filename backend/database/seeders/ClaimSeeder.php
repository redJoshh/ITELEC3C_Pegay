<?php

namespace Database\Seeders;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Claims from seed.jsx. The restricted demo user gets the no-show that restricts them.
 */
class ClaimSeeder extends Seeder
{
    public function run(): void
    {
        $this->claim('recipient@pegay.test', 'Chicken Adobo Meals', '4821', 1490, ClaimStatus::PickedUp, 1450);
        $this->claim('charity@pegay.test', 'Wheat Bread Loaves', '7310', 2890, ClaimStatus::PickedUp, 2850);
        $this->claim('restricted@pegay.test', 'Deli Sandwiches', '5532', 290, ClaimStatus::NoShow);
        $this->claim('charity@pegay.test', 'Assorted Bread', '2204', 4290, ClaimStatus::PickedUp, 4250);
        $this->claim('recipient@pegay.test', 'Spanish Bread', '9017', 5790, ClaimStatus::PickedUp, 5750);
        $this->claim('helpinghands@pegay.test', 'Monay and Putok', '6148', 15, ClaimStatus::Pending);

        $noShowListing = Listing::where('food_name', 'Deli Sandwiches')->firstOrFail();
        User::where('email', 'restricted@pegay.test')->firstOrFail()->forceFill([
            'no_show_count' => 1,
            'restricted_until' => $noShowListing->pickup_end->copy()->addDay(),
        ])->save();
    }

    private function claim(string $email, string $foodName, string $code, int $claimedMinutesAgo, ClaimStatus $status, ?int $pickedUpMinutesAgo = null): void
    {
        $claimedAt = now()->subMinutes($claimedMinutesAgo);
        $wasAccepted = in_array($status, [ClaimStatus::Accepted, ClaimStatus::PickedUp, ClaimStatus::NoShow], true);

        Claim::forceCreate([
            'listing_id' => Listing::where('food_name', $foodName)->firstOrFail()->id,
            'user_id' => User::where('email', $email)->firstOrFail()->id,
            'status' => $status,
            'pickup_code' => $code,
            'claimed_at' => $claimedAt,
            'hold_expires_at' => $status === ClaimStatus::Pending ? $claimedAt->copy()->addMinutes(30) : null,
            'accepted_at' => $wasAccepted ? $claimedAt->copy()->addMinutes(5) : null,
            'picked_up_at' => $pickedUpMinutesAgo !== null ? now()->subMinutes($pickedUpMinutesAgo) : null,
            'created_at' => $claimedAt,
            'updated_at' => $claimedAt,
        ]);
    }
}
