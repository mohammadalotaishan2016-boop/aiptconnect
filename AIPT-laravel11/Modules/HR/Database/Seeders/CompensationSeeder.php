<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Compensation;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class CompensationSeeder extends Seeder
{
    public function run(): void
    {
        echo "💵 Seeding Compensations...\n";

        $employees = Employee::where('employment_status', 'active')->limit(25)->get();
        $created = 0;

        foreach ($employees as $employee) {
            // Create compensation history (2-3 records per employee)
            $recordsCount = rand(2, 3);
            
            for ($i = 0; $i < $recordsCount; $i++) {
                $effectiveDate = Carbon::now()->subMonths((int) (($recordsCount - $i) * 12));
                $baseSalary = $employee->base_salary * (1 - ($recordsCount - $i - 1) * 0.1); // Progressive increases

                Compensation::create([
                    'employee_id' => $employee->id,
                    'effective_date' => $effectiveDate,
                    'basic_salary' => $baseSalary,
                    'housing_allowance' => $baseSalary * 0.25,
                    'transportation_allowance' => 1500,
                    'food_allowance' => 1000,
                    'mobile_allowance' => 500,
                    'other_allowances' => rand(0, 2000),
                    'currency' => 'EGP',
                    'payment_frequency' => 'monthly',
                    'bonus_eligible' => rand(0, 1) == 1,
                    'commission_eligible' => rand(0, 1) == 1,
                    'overtime_eligible' => rand(0, 1) == 1,
                    'change_reason' => $i == 0 ? 'Initial compensation' : ['annual_increase', 'promotion', 'performance_bonus'][rand(0, 2)],
                    'approved_by' => $employee->manager_id,
                    'approved_at' => $effectiveDate,
                    'notes' => 'Compensation adjustment for ' . $effectiveDate->format('Y'),
                ]);

                $created++;
            }
        }

        echo "   Total: {$created} compensation records created\n\n";
    }
}



