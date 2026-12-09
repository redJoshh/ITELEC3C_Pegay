<?php

namespace Database\Seeders;

use App\Enums\ListingStatus;
use App\Models\Listing;
use App\Models\VendorProfile;
use Illuminate\Database\Seeder;

/**
 * Listings from seed.jsx, timed relative to now, plus one cancelled listing so
 * every status exists. `priority_ends_at` = posted time + the old `charity_window`.
 */
class ListingSeeder extends Seeder
{
    /**
     * [vendor name, food, description, notes, quantity, posted minutes ago, charity window minutes, closes in minutes, status].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: int, 5: int, 6: int, 7: int, 8: ListingStatus}>
     */
    private const LISTINGS = [
        ['Ilars Tapsilogan', 'Tapa and Fried Rice', 'Tapa and Fried Rice. Bring your own container.', 'Magdala ka ng sarili mong baunan. Thank you!', 5, 60, 30, 10, ListingStatus::Public],
        ["Enrico's Eatery", 'Rice, Dinuguan and Menudo', 'Lots of rice available. Dinuguan and Menudo.', 'Good for around 10 people.', 10, 20, 15, 180, ListingStatus::Public],
        ['Brats Cafeteria', 'Sisig, Bopis and Igado', 'Lots of ulam left. Sisig, Bopis, Igado and more.', 'Ask for Kuya Ben at the counter.', 8, 30, 0, 180, ListingStatus::Public],
        ['Green Leaf Bakery', 'Pandesal and Ensaymada', 'Pandesal and ensaymada, about 40 pieces.', 'Bring a bag.', 40, 5, 17, 90, ListingStatus::Priority],
        ['Sunrise Grocery', 'Vegetables and Bread', 'Vegetables, bread and canned goods near their best-before date.', 'Use the side entrance.', 12, 10, 14, 60, ListingStatus::Priority],
        ['Dorm ni Ate Ryujin', 'Chicken Adobo Meals', 'Chicken adobo with rice, 6 packs.', 'Ring the bell at the gate.', 6, 1500, 0, -1400, ListingStatus::PickedUp],
        ['Green Leaf Bakery', 'Wheat Bread Loaves', '12 loaves of wheat bread.', 'Pick up at the back door.', 12, 2900, 0, -2800, ListingStatus::PickedUp],
        ['Corner Deli Market', 'Deli Sandwiches', 'Ham and cheese sandwiches, 10 pieces.', 'Ask the cashier.', 10, 300, 0, -60, ListingStatus::Expired],
        ['Green Leaf Bakery', 'Assorted Bread', 'Assorted bread from the afternoon batch, 20 pieces.', 'Bring a bag.', 20, 4300, 0, -4200, ListingStatus::PickedUp],
        ['Green Leaf Bakery', 'Spanish Bread', 'Spanish bread, 15 pieces.', 'Ask at the counter.', 15, 5800, 0, -5700, ListingStatus::PickedUp],
        ['Green Leaf Bakery', 'Cheese Rolls', 'Cheese rolls, 10 pieces.', 'Bring a bag.', 10, 1450, 0, -1350, ListingStatus::Expired],
        ['Green Leaf Bakery', 'Monay and Putok', 'Monay and putok, 8 pieces.', 'Ask at the counter.', 8, 100, 0, 120, ListingStatus::Claimed],
        ['Corner Deli Market', 'Pancit Canton Trays', 'Two trays of pancit canton.', 'Cancelled by the vendor.', 2, 45, 10, 120, ListingStatus::Cancelled],
    ];

    public function run(): void
    {
        $vendorIds = VendorProfile::pluck('id', 'vendor_name');

        foreach (self::LISTINGS as [$vendorName, $food, $description, $notes, $quantity, $postedAgo, $window, $closesIn, $status]) {
            $postedAt = now()->subMinutes($postedAgo);
            $priorityEndsAt = $postedAt->copy()->addMinutes($window);
            $hasOpened = $status !== ListingStatus::Priority && $status !== ListingStatus::Cancelled;

            Listing::forceCreate([
                'vendor_id' => $vendorIds[$vendorName],
                'food_name' => $food,
                'food_description' => $description,
                'notes' => $notes,
                'quantity' => $quantity,
                'pickup_start' => $postedAt,
                'pickup_end' => now()->addMinutes($closesIn),
                'priority_ends_at' => $priorityEndsAt,
                'opened_to_public_at' => $hasOpened ? $priorityEndsAt : null,
                'listing_status' => $status,
                'cancelled_at' => $status === ListingStatus::Cancelled ? now()->subMinutes(5) : null,
                'created_at' => $postedAt,
                'updated_at' => $postedAt,
            ]);
        }
    }
}
