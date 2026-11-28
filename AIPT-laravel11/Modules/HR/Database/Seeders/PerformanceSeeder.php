<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Performance;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class PerformanceSeeder extends Seeder
{
    public function run(): void
    {
        echo "📊 Seeding Performance Reviews...\n";

        $employees = Employee::where('employment_status', 'active')
            ->whereNotNull('manager_id')
            ->limit(25)
            ->get();
        
        $created = 0;

        foreach ($employees as $employee) {
            // Create 1-2 performance reviews
            $reviewsCount = rand(1, 2);
            
            for ($i = 0; $i < $reviewsCount; $i++) {
                $reviewDate = Carbon::now()->subMonths(rand(1, 12));
                $period = $reviewDate->copy()->subMonths(6)->format('Y-m') . ' to ' . $reviewDate->format('Y-m');

                Performance::create([
                    'employee_id' => $employee->id,
                    'reviewer_id' => $employee->manager_id,
                    'review_period_start' => $reviewDate->copy()->subMonths(6),
                    'review_period_end' => $reviewDate,
                    'review_date' => $reviewDate,
                    'review_type' => ['annual', 'mid-year', 'probation', 'quarterly'][rand(0, 3)],
                    
                    // Ratings (1-5)
                    'quality_of_work' => rand(3, 5),
                    'productivity' => rand(3, 5),
                    'communication_skills' => rand(3, 5),
                    'teamwork' => rand(3, 5),
                    'initiative' => rand(3, 5),
                    'attendance' => rand(3, 5),
                    'technical_skills' => rand(3, 5),
                    'problem_solving' => rand(3, 5),
                    'leadership' => rand(3, 5),
                    'overall_rating' => rand(3, 5),
                    
                    'strengths' => 'Strong technical skills, good team player, meets deadlines consistently',
                    'areas_for_improvement' => 'Could improve communication with stakeholders, time management during peak periods',
                    'goals_for_next_period' => 'Complete certification, lead 2 projects, mentor junior team member',
                    'employee_comments' => 'Agree with the assessment and looking forward to taking on more responsibilities',
                    'reviewer_comments' => 'Excellent employee with strong potential for growth',
                    
                    'status' => ['draft', 'submitted', 'completed'][rand(1, 2)],
                    'submitted_at' => $reviewDate,
                    'acknowledged_by_employee' => rand(0, 1) == 1,
                    'acknowledged_at' => rand(0, 1) == 1 ? $reviewDate->copy()->addDays(rand(1, 5)) : null,
                ]);

                $created++;
            }
        }

        echo "   Total: {$created} performance reviews created\n\n";
    }
}



