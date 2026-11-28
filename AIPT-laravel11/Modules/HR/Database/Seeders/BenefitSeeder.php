<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Benefit;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class BenefitSeeder extends Seeder
{
    public function run(): void
    {
        echo "🎁 Seeding Benefits...\n";

        $benefits = [
            [
                'name' => 'Health Insurance',
                'type' => 'insurance',
                'description' => 'Comprehensive health insurance coverage for employee and family',
                'eligibility_criteria' => 'All full-time employees',
                'cost' => 5000,
                'is_mandatory' => true,
            ],
            [
                'name' => 'Social Insurance',
                'type' => 'insurance',
                'description' => 'Government mandated social insurance',
                'eligibility_criteria' => 'All employees',
                'cost' => 3000,
                'is_mandatory' => true,
            ],
            [
                'name' => 'Gym Membership',
                'type' => 'wellness',
                'description' => 'Annual gym membership at partner facilities',
                'eligibility_criteria' => 'Full-time employees with 1+ year service',
                'cost' => 2000,
                'is_mandatory' => false,
            ],
            [
                'name' => 'Transportation Allowance',
                'type' => 'allowance',
                'description' => 'Monthly transportation allowance',
                'eligibility_criteria' => 'All employees',
                'cost' => 1500,
                'is_mandatory' => false,
            ],
            [
                'name' => 'Mobile Phone Allowance',
                'type' => 'allowance',
                'description' => 'Monthly mobile phone allowance',
                'eligibility_criteria' => 'Manager level and above',
                'cost' => 500,
                'is_mandatory' => false,
            ],
            [
                'name' => 'Professional Development Fund',
                'type' => 'development',
                'description' => 'Annual budget for training and certifications',
                'eligibility_criteria' => 'All full-time employees',
                'cost' => 10000,
                'is_mandatory' => false,
            ],
            [
                'name' => 'Life Insurance',
                'type' => 'insurance',
                'description' => 'Life insurance coverage',
                'eligibility_criteria' => 'Full-time employees',
                'cost' => 2000,
                'is_mandatory' => false,
            ],
            [
                'name' => 'Meal Vouchers',
                'type' => 'allowance',
                'description' => 'Daily meal vouchers',
                'eligibility_criteria' => 'All employees',
                'cost' => 1000,
                'is_mandatory' => false,
            ],
        ];

        $employees = Employee::where('employment_status', 'active')->get();
        $created = 0;

        foreach ($benefits as $benefitData) {
            $benefit = Benefit::create([
                'name' => $benefitData['name'],
                'type' => $benefitData['type'],
                'description' => $benefitData['description'],
                'eligibility_criteria' => $benefitData['eligibility_criteria'],
                'cost_per_employee' => $benefitData['cost'],
                'is_mandatory' => $benefitData['is_mandatory'],
                'is_active' => true,
                'start_date' => Carbon::now()->subMonths(6),
                'provider_name' => $benefitData['type'] === 'insurance' ? 'Insurance Provider Ltd.' : null,
                'provider_contact' => '+20 2 1234 5678',
            ]);

            // Enroll employees
            $enrollCount = 0;
            foreach ($employees as $employee) {
                // Mandatory benefits - enroll everyone
                if ($benefitData['is_mandatory']) {
                    $benefit->employees()->attach($employee->id, [
                        'enrollment_date' => $employee->hire_date,
                        'status' => 'active',
                        'cost_sharing' => 0.50, // Employee pays 50%
                    ]);
                    $enrollCount++;
                } 
                // Optional benefits - enroll some employees
                elseif (rand(0, 2) > 0) {
                    $benefit->employees()->attach($employee->id, [
                        'enrollment_date' => Carbon::now()->subMonths(rand(1, 6)),
                        'status' => 'active',
                        'cost_sharing' => 0.50,
                    ]);
                    $enrollCount++;
                }
            }

            echo "   ✅ Created: {$benefit->name} ({$enrollCount} enrollments)\n";
            $created++;
        }

        echo "   Total: {$created} benefits created\n\n";
    }
}



