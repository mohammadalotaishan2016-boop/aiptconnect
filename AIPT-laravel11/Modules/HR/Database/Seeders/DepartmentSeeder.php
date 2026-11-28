<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Branch;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        echo "🏢 Seeding Departments...\n";

        $headOffice = Branch::where('is_head_office', true)->first();

        $departments = [
            [
                'name' => 'Human Resources',
                'code' => 'HR',
                'description' => 'Manages employee relations, recruitment, and benefits',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 500000.00,
                'email' => 'hr@company.com',
                'phone' => '+20 2 1234 5678',
            ],
            [
                'name' => 'Information Technology',
                'code' => 'IT',
                'description' => 'Manages technology infrastructure and software development',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 1000000.00,
                'email' => 'it@company.com',
                'phone' => '+20 2 1234 5679',
            ],
            [
                'name' => 'Finance & Accounting',
                'code' => 'FIN',
                'description' => 'Handles financial operations and reporting',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 750000.00,
                'email' => 'finance@company.com',
                'phone' => '+20 2 1234 5680',
            ],
            [
                'name' => 'Legal Department',
                'code' => 'LEG',
                'description' => 'Provides legal counsel and compliance',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 800000.00,
                'email' => 'legal@company.com',
                'phone' => '+20 2 1234 5681',
            ],
            [
                'name' => 'Patent Services',
                'code' => 'PAT',
                'description' => 'Manages patent applications and maintenance',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 600000.00,
                'email' => 'patent@company.com',
                'phone' => '+20 2 1234 5682',
            ],
            [
                'name' => 'Trademark Services',
                'code' => 'TM',
                'description' => 'Handles trademark registration and protection',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 550000.00,
                'email' => 'trademark@company.com',
                'phone' => '+20 2 1234 5683',
            ],
            [
                'name' => 'Marketing & Sales',
                'code' => 'MKT',
                'description' => 'Promotes services and manages client relations',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 650000.00,
                'email' => 'marketing@company.com',
                'phone' => '+20 2 1234 5684',
            ],
            [
                'name' => 'Administration',
                'code' => 'ADM',
                'description' => 'Provides administrative support services',
                'branch_id' => $headOffice->id,
                'is_active' => true,
                'budget' => 400000.00,
                'email' => 'admin@company.com',
                'phone' => '+20 2 1234 5685',
            ],
        ];

        foreach ($departments as $dept) {
            Department::create($dept);
            echo "   ✅ Created: {$dept['name']}\n";
        }

        echo "   Total: " . count($departments) . " departments created\n\n";
    }
}



