<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Branch;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $branches = [
            [
                'name' => 'Head Office',
                'code' => 'HO',
                'description' => 'Main headquarters and administrative center',
                'address' => '123 Business District',
                'city' => 'New York',
                'state' => 'NY',
                'country' => 'USA',
                'postal_code' => '10001',
                'phone' => '+1-555-0100',
                'email' => 'headoffice@company.com',
                'manager_name' => 'John Smith',
                'manager_email' => 'john.smith@company.com',
                'manager_phone' => '+1-555-0101',
                'opening_time' => '09:00',
                'closing_time' => '17:00',
                'working_days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                'is_active' => true,
                'is_head_office' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'London Branch',
                'code' => 'LON',
                'description' => 'European operations center',
                'address' => '456 Financial Street',
                'city' => 'London',
                'state' => 'England',
                'country' => 'UK',
                'postal_code' => 'EC1A 4HD',
                'phone' => '+44-20-7946-0958',
                'email' => 'london@company.com',
                'manager_name' => 'Sarah Johnson',
                'manager_email' => 'sarah.johnson@company.com',
                'manager_phone' => '+44-20-7946-0959',
                'opening_time' => '08:00',
                'closing_time' => '16:00',
                'working_days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                'is_active' => true,
                'is_head_office' => false,
                'sort_order' => 2,
            ],
            [
                'name' => 'Dubai Branch',
                'code' => 'DXB',
                'description' => 'Middle East and Africa operations',
                'address' => '789 Sheikh Zayed Road',
                'city' => 'Dubai',
                'state' => 'Dubai',
                'country' => 'UAE',
                'postal_code' => '00000',
                'phone' => '+971-4-123-4567',
                'email' => 'dubai@company.com',
                'manager_name' => 'Ahmed Al-Rashid',
                'manager_email' => 'ahmed.alrashid@company.com',
                'manager_phone' => '+971-4-123-4568',
                'opening_time' => '08:30',
                'closing_time' => '17:30',
                'working_days' => ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'],
                'is_active' => true,
                'is_head_office' => false,
                'sort_order' => 3,
            ],
            [
                'name' => 'Singapore Branch',
                'code' => 'SIN',
                'description' => 'Asia Pacific operations center',
                'address' => '321 Marina Bay',
                'city' => 'Singapore',
                'state' => 'Singapore',
                'country' => 'Singapore',
                'postal_code' => '018956',
                'phone' => '+65-6123-4567',
                'email' => 'singapore@company.com',
                'manager_name' => 'Li Wei',
                'manager_email' => 'li.wei@company.com',
                'manager_phone' => '+65-6123-4568',
                'opening_time' => '09:00',
                'closing_time' => '18:00',
                'working_days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'],
                'is_active' => true,
                'is_head_office' => false,
                'sort_order' => 4,
            ],
            [
                'name' => 'Remote Office',
                'code' => 'REM',
                'description' => 'Remote workers and distributed team',
                'address' => 'Virtual Office',
                'city' => 'Global',
                'state' => 'Remote',
                'country' => 'Worldwide',
                'postal_code' => '00000',
                'phone' => '+1-555-REMOTE',
                'email' => 'remote@company.com',
                'manager_name' => 'Remote Manager',
                'manager_email' => 'remote.manager@company.com',
                'manager_phone' => '+1-555-REMOTE-1',
                'opening_time' => '00:00',
                'closing_time' => '23:59',
                'working_days' => ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'],
                'is_active' => true,
                'is_head_office' => false,
                'sort_order' => 5,
            ],
        ];

        foreach ($branches as $branchData) {
            Branch::create($branchData);
        }
    }
}