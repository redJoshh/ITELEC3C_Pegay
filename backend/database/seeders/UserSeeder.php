<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\VerificationStatus;
use App\Models\CharityProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\VendorProfile;
use Illuminate\Database\Seeder;

/**
 * Demo accounts mirroring frontend/src/api/seed.jsx. Every password is "password".
 */
class UserSeeder extends Seeder
{
    /**
     * Vendor demo data: [owner name, vendor name, phone, address, description, latitude, longitude].
     *
     * @var list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: float, 6: float}>
     */
    public const VENDORS = [
        ['Jarvey Cabillo', 'Green Leaf Bakery', '+63 917 555 1001', 'Lacson Street, Sampaloc, Manila', 'Neighborhood bakery with fresh pandesal every morning and evening.', 14.6104, 120.9921],
        ['Corner Deli Market', 'Corner Deli Market', '+63 917 555 1002', 'Dapitan Street, Sampaloc, Manila', 'Small grocery with deli meats and ready-to-eat meals.', 14.6131, 120.9876],
        ['Sunrise Grocery', 'Sunrise Grocery', '+63 917 555 1003', 'España Boulevard, Sampaloc, Manila', 'Fruits, vegetables and pantry goods.', 14.6078, 120.9902],
        ['Brats Cafeteria', 'Brats Cafeteria', '+63 917 555 1004', 'P. Noval Street, Sampaloc, Manila', 'Student cafeteria with ulam and rice meals all day.', 14.6087, 120.9855],
        ['Ilars Tapsilogan', 'Ilars Tapsilogan', '+63 935 764 9652', 'Lacson Ave. corner Florentino St., Sampaloc, Manila', 'One of the best tapsilogans in town. Known for our free extra rice pag student ka.', 14.6112, 120.9908],
        ["Enrico's Eatery", "Enrico's Eatery", '+63 917 555 1006', 'Maceda Street, Sampaloc, Manila', 'Home-style Filipino carinderia.', 14.6069, 120.9884],
        ['Dorm ni Ate Ryujin', 'Dorm ni Ate Ryujin', '+63 917 555 1007', 'Earnshaw Street, Sampaloc, Manila', 'Dorm kitchen that shares extra meals with students.', 14.6123, 120.9861],
    ];

    public function run(): void
    {
        $roles = Role::pluck('id', 'role_name');

        $this->user($roles[RoleName::Admin->value], 'Pegay Admin', 'admin@pegay.test', '+63 900 000 0000', '2026-01-01 08:00:00');

        $this->user($roles[RoleName::Recipient->value], 'Donjan Cagurangan', 'recipient@pegay.test', '+63 912 345 6789', '2020-05-12 08:00:00', 'verifications/ids/student-id.jpg');
        $this->user($roles[RoleName::Recipient->value], 'Guill Domingo', 'restricted@pegay.test', '+63 918 654 7291', '2026-01-10 08:00:00', 'verifications/ids/student-id.jpg');

        $bayanihan = $this->user($roles[RoleName::Charity->value], 'Lauryan Amigo', 'charity@pegay.test', '+63 917 482 1356', '2026-06-01 08:00:00', 'verifications/ids/id.jpg');
        $this->charity($bayanihan, 'Bayanihan Care Network', 'NGO-48213', 'Registered nonprofit', 'Operations Lead');

        $helpingHands = $this->user($roles[RoleName::Charity->value], 'Karl Atienza', 'helpinghands@pegay.test', '+63 905 731 2849', '2026-03-01 08:00:00', 'verifications/ids/id.jpg');
        $this->charity($helpingHands, 'Helping Hands Philippines', 'NGO-51907', 'Community organization', 'Volunteer Lead');

        foreach (self::VENDORS as $index => [$owner, $vendorName, $phone, $address, $description, $latitude, $longitude]) {
            $user = $this->user($roles[RoleName::Vendor->value], $owner, 'vendor'.($index + 1).'@pegay.test', $phone, '2026-01-01 08:00:00', 'verifications/ids/id.jpg');

            VendorProfile::forceCreate([
                'user_id' => $user->id,
                'vendor_name' => $vendorName,
                'address' => $address,
                'contact_number' => $phone,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'description' => $description,
                'permit_path' => 'verifications/permits/permit.jpg',
            ]);
        }

        $this->seedVerificationQueue($roles->all());
    }

    /**
     * Pending sign-ups so the admin verification queues (A5) have something to review.
     *
     * @param  array<string, int>  $roles
     */
    private function seedVerificationQueue(array $roles): void
    {
        $pendingVendor = $this->user($roles[RoleName::Vendor->value], 'Paolo Reyes', 'pending-vendor@pegay.test', '+63 917 555 2001', null, 'verifications/ids/id.jpg', VerificationStatus::Pending);
        VendorProfile::forceCreate([
            'user_id' => $pendingVendor->id,
            'vendor_name' => 'Kusina ni Paolo',
            'address' => 'Laong Laan Road, Sampaloc, Manila',
            'contact_number' => '+63 917 555 2001',
            'latitude' => 14.6141,
            'longitude' => 120.9893,
            'description' => 'Carinderia waiting for permit review.',
            'permit_path' => 'verifications/permits/permit.jpg',
        ]);

        $pendingCharity = $this->user($roles[RoleName::Charity->value], 'Ana Lim', 'pending-charity@pegay.test', '+63 917 555 2002', null, 'verifications/ids/id.jpg', VerificationStatus::Pending);
        $this->charity($pendingCharity, 'Kapwa Food Bank', 'NGO-60021', 'Community organization', 'Coordinator');

        $this->user($roles[RoleName::Recipient->value], 'Mika Santos', 'pending-recipient@pegay.test', '+63 917 555 2003', null, 'verifications/ids/student-id.jpg', VerificationStatus::Pending);
    }

    private function user(
        int $roleId,
        string $fullName,
        string $email,
        string $phone,
        ?string $createdAt,
        ?string $idPath = null,
        VerificationStatus $status = VerificationStatus::Verified,
    ): User {
        return User::forceCreate([
            'role_id' => $roleId,
            'full_name' => $fullName,
            'email' => $email,
            'email_verified_at' => now(),
            'phone_number' => $phone,
            'password' => 'password',
            'picture_with_id' => $idPath,
            'verification_status' => $status,
            'is_active' => true,
            'created_at' => $createdAt ?? now(),
        ]);
    }

    private function charity(User $user, string $name, string $registrationNumber, string $organizationType, string $contactRole): CharityProfile
    {
        return CharityProfile::forceCreate([
            'user_id' => $user->id,
            'charity_name' => $name,
            'registration_number' => $registrationNumber,
            'organization_type' => $organizationType,
            'service_area' => 'Sampaloc, Manila',
            'contact_role' => $contactRole,
            'permit_path' => 'verifications/permits/permit.jpg',
        ]);
    }
}
