<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\SalaryConfirmation;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class SalaryConfirmationSeeder extends Seeder
{
    public function run(): void
    {
        echo "💰 Seeding Salary Confirmations...\n";

        $employees = Employee::where('employment_status', 'active')->limit(30)->get();
        $created = 0;

        // Create salary confirmations for last 3 months
        for ($month = 2; $month >= 0; $month--) {
            $confirmationMonth = Carbon::now()->subMonths((int) $month);
            
            foreach ($employees as $employee) {
                $baseSalary = $employee->base_salary;
                $allowances = $baseSalary * 0.15;
                $bonuses = rand(0, 1) == 1 ? $baseSalary * 0.1 : 0;
                $overtime = rand(0, 20) * 50; // hours * rate
                $grossSalary = $baseSalary + $allowances + $bonuses + $overtime;
                
                $tax = $grossSalary * 0.15;
                $socialInsurance = $grossSalary * 0.08;
                $otherDeductions = rand(0, 500);
                $totalDeductions = $tax + $socialInsurance + $otherDeductions;
                
                $netSalary = $grossSalary - $totalDeductions;

                SalaryConfirmation::create([
                    'employee_id' => $employee->id,
                    'month' => $confirmationMonth->format('Y-m'),
                    'basic_salary' => $baseSalary,
                    'allowances' => $allowances,
                    'bonuses' => $bonuses,
                    'overtime_pay' => $overtime,
                    'gross_salary' => $grossSalary,
                    'tax' => $tax,
                    'social_insurance' => $socialInsurance,
                    'other_deductions' => $otherDeductions,
                    'total_deductions' => $totalDeductions,
                    'net_salary' => $netSalary,
                    'payment_date' => $confirmationMonth->copy()->endOfMonth(),
                    'payment_method' => 'bank_transfer',
                    'status' => $month > 0 ? 'confirmed' : ['pending', 'confirmed'][rand(0, 1)],
                    'confirmed_by_employee' => $month > 0,
                    'confirmed_at' => $month > 0 ? $confirmationMonth->copy()->endOfMonth()->addDays(2) : null,
                    'notes' => 'Salary confirmation for ' . $confirmationMonth->format('F Y'),
                ]);

                $created++;
            }
        }

        echo "   Total: {$created} salary confirmations created\n\n";
    }
}



