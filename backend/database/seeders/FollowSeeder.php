<?php

namespace Database\Seeders;

use App\Models\Follow;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Seeder;

class FollowSeeder extends Seeder
{
    public function run(): void
    {
        Follow::forceCreate([
            'user_id' => User::where('email', 'recipient@pegay.test')->firstOrFail()->id,
            'vendor_id' => VendorProfile::where('vendor_name', 'Ilars Tapsilogan')->firstOrFail()->id,
        ]);
    }
}
