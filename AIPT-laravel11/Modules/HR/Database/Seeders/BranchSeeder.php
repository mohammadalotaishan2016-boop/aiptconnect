<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Branch;
use Carbon\Carbon;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        echo "📍 Seeding Branches...\n";

        $branches = [
            [
                'name' => 'Head Office',
                'code' => 'HO',
                'address' => '123 Main Street, Downtown',
                'city' => 'Cairo',
                'country' => 'Egypt',
                'phone' => '+20 2 1234 5678',
                'email' => 'headoffice@company.com',
                'is_head_office' => true,
                'is_active' => true,
                'manager_name' => 'Ahmed Hassan',
                'capacity' => 100,
                'timezone' => 'Africa/Cairo',
                'established_date' => '2010-01-01',
            ],
            [
                'name' => 'Alexandria Branch',
                'code' => 'ALX',
                'address' => '456 Corniche Road, Alexandria',
                'city' => 'Alexandria',
                'country' => 'Egypt',
                'phone' => '+20 3 9876 5432',
                'email' => 'alexandria@company.com',
                'is_head_office' => false,
                'is_active' => true,
                'manager_name' => 'Mohamed Ali',
                'capacity' => 50,
                'timezone' => 'Africa/Cairo',
                'established_date' => '2015-06-15',
            ],
            [
                'name' => 'Giza Branch',
                'code' => 'GZ',
                'address' => '789 Pyramid Street, Giza',
                'city' => 'Giza',
                'country' => 'Egypt',
                'phone' => '+20 2 5555 6666',
                'email' => 'giza@company.com',
                'is_head_office' => false,
                'is_active' => true,
                'manager_name' => 'Sara Ibrahim',
                'capacity' => 30,
                'timezone' => 'Africa/Cairo',
                'established_date' => '2018-03-20',
            ],
            [
                'name' => 'Mansoura Branch',
                'code' => 'MAN',
                'address' => '321 Nile Street, Mansoura',
                'city' => 'Mansoura',
                'country' => 'Egypt',
                'phone' => '+20 50 1111 2222',
                'email' => 'mansoura@company.com',
                'is_head_office' => false,
                'is_active' => true,
                'manager_name' => 'Omar Khalil',
                'capacity' => 25,
                'timezone' => 'Africa/Cairo',
                'established_date' => '2020-09-10',
            ],
        ];

        foreach ($branches as $branch) {
            Branch::create($branch);
            echo "   ✅ Created: {$branch['name']}\n";
        }

        echo "   Total: " . count($branches) . " branches created\n\n";
    }
}



