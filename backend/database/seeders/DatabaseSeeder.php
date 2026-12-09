<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the demo data, in dependency order.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            PartnerSeeder::class,
            ListingSeeder::class,
            ClaimSeeder::class,
            FollowSeeder::class,
            NotificationTypeSeeder::class,
        ]);
    }
}
