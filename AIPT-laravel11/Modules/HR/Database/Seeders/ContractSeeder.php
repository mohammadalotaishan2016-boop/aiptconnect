<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Contract;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class ContractSeeder extends Seeder
{
    public function run(): void
    {
        echo "📄 Seeding Contracts...\n";

        $employees = Employee::where('employment_status', 'active')->get();
        $created = 0;

        foreach ($employees as $employee) {
            // Determine contract duration based on employment type
            $duration = match($employee->employment_type) {
                'permanent' => 'permanent',
                'contract' => 'fixed',
                'part-time' => 'fixed',
                default => 'fixed'
            };

            $startDate = $employee->hire_date ?? Carbon::now()->subMonths(rand(6, 24));
            
            // Create contract with some expiring soon for testing
            if ($created < 5) {
                // Make some contracts expire soon (for dashboard testing)
                $endDate = Carbon::now()->addDays(rand(5, 25));
            } elseif ($duration === 'permanent') {
                $endDate = null;
            } else {
                $endDate = $startDate->copy()->addYears(rand(1, 3));
            }

            Contract::create([
                'contract_number' => 'CON-' . date('Y') . '-' . date('m') . '-' . str_pad($created + 1, 4, '0', STR_PAD_LEFT),
                'employee_id' => $employee->id,
                'department_id' => $employee->department_id,
                'position_id' => $employee->position_id,
                'contract_type' => $duration,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'probation_period' => rand(1, 6),
                'notice_period' => rand(30, 90),
                'basic_salary' => $employee->base_salary,
                'allowances' => $employee->base_salary * 0.2,
                'benefits' => 'Health insurance, Social insurance, Annual bonus',
                'working_hours' => 40,
                'working_days' => 'Sunday to Thursday',
                'annual_leave_days' => 21,
                'sick_leave_days' => 15,
                'status' => 'active',
                'is_renewable' => $duration === 'fixed',
                'terms_and_conditions' => 'Standard employment terms and conditions apply.',
                'notes' => 'Contract for ' . $employee->first_name . ' ' . $employee->last_name,
            ]);

            $created++;

            if ($created % 10 == 0) {
                echo "   ✅ Created {$created} contracts...\n";
            }
        }

        echo "   Total: {$created} contracts created\n\n";
    }
}



