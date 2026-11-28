<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Onboarding;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class OnboardingSeeder extends Seeder
{
    public function run(): void
    {
        echo "🚀 Seeding Onboarding Programs...\n";

        // Get recently hired employees (last 6 months)
        $employees = Employee::where('employment_status', 'active')
            ->where('hire_date', '>=', Carbon::now()->subMonths(6))
            ->limit(15)
            ->get();

        $created = 0;

        foreach ($employees as $employee) {
            $startDate = $employee->hire_date;
            $duration = rand(14, 30); // 2-4 weeks
            $endDate = $startDate->copy()->addDays((int) $duration);
            $daysElapsed = (int) Carbon::now()->diffInDays($startDate, true);
            $progress = min(100, ($daysElapsed / $duration) * 100);

            Onboarding::create([
                'employee_id' => $employee->id,
                'assigned_buddy_id' => $employee->manager_id,
                'assigned_mentor_id' => $employee->supervisor_id,
                'start_date' => $startDate,
                'expected_end_date' => $endDate,
                'actual_end_date' => $progress >= 100 ? $endDate : null,
                'status' => $progress >= 100 ? 'completed' : 'in-progress',
                'progress_percentage' => $progress,
                'checklist' => json_encode([
                    ['task' => 'Complete orientation', 'completed' => true],
                    ['task' => 'IT setup complete', 'completed' => true],
                    ['task' => 'Meet team members', 'completed' => true],
                    ['task' => 'Review policies', 'completed' => $progress > 30],
                    ['task' => 'Complete required training', 'completed' => $progress > 60],
                    ['task' => 'First project assignment', 'completed' => $progress > 80],
                ]),
                'documents_provided' => json_encode([
                    'Employee handbook',
                    'IT policies',
                    'Benefits information',
                    'Organizational chart',
                ]),
                'equipment_issued' => json_encode([
                    'Laptop',
                    'Mobile phone',
                    'Access card',
                    'Office supplies',
                ]),
                'training_completed' => $progress > 70,
                'feedback' => $progress >= 100 ? 'Great onboarding experience!' : null,
                'hr_notes' => 'Onboarding program for ' . $employee->first_name . ' ' . $employee->last_name,
            ]);

            $created++;
        }

        echo "   Total: {$created} onboarding programs created\n\n";
    }
}



