<?php

namespace Database\Seeders;

use App\Models\CharityProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = Role::pluck('id', 'role_name');

        $accounts = [
            ['admin', 'Pegay Admin', 'admin@pegay.test'],
            ['vendor', 'Ilars Tapsilogan', 'vendor@pegay.test'],
            ['charity', 'Donjan Cagurangan', 'charity@pegay.test'],
            ['recipient', 'Maria Santos', 'recipient@pegay.test'],
        ];

        foreach ($accounts as [$role, $full_name, $email]) {
            $user = User::forceCreate([
                'role_id' => $roles[$role],
                'full_name' => $full_name,
                'email' => $email,
                'password' => 'password',          // dev only; hashed by the cast
                'is_verified' => true,
                'is_active' => true,
            ]);

            if ($role === 'vendor') {
                VendorProfile::forceCreate(['user_id' => $user->id, 'vendor_name' => "Ilars Tapsilogan", 'is_verified' => true]);
            }
            if ($role === 'charity') {
                CharityProfile::forceCreate(['user_id' => $user->id, 'charity_name' => "Enrico's Eatery", 'is_verified' => true]);
            }
        }
    }
}
