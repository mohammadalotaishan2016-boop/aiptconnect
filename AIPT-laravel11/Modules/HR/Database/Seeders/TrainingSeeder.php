<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Training;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class TrainingSeeder extends Seeder
{
    public function run(): void
    {
        echo "🎓 Seeding Training Programs...\n";

        $trainingPrograms = [
            ['title' => 'Leadership Skills Workshop', 'type' => 'workshop', 'duration' => 16, 'cost' => 5000],
            ['title' => 'Project Management Professional (PMP)', 'type' => 'certification', 'duration' => 40, 'cost' => 15000],
            ['title' => 'Advanced Excel Training', 'type' => 'course', 'duration' => 8, 'cost' => 3000],
            ['title' => 'Communication Skills', 'type' => 'workshop', 'duration' => 12, 'cost' => 4000],
            ['title' => 'Time Management', 'type' => 'seminar', 'duration' => 4, 'cost' => 2000],
            ['title' => 'HR Management Certificate', 'type' => 'certification', 'duration' => 60, 'cost' => 20000],
            ['title' => 'IT Security Awareness', 'type' => 'course', 'duration' => 6, 'cost' => 2500],
            ['title' => 'Customer Service Excellence', 'type' => 'workshop', 'duration' => 10, 'cost' => 3500],
            ['title' => 'Financial Analysis Basics', 'type' => 'course', 'duration' => 20, 'cost' => 8000],
            ['title' => 'Team Building Activities', 'type' => 'workshop', 'duration' => 8, 'cost' => 3000],
        ];

        $employees = Employee::where('employment_status', 'active')->limit(30)->get();
        $created = 0;

        foreach ($trainingPrograms as $program) {
            // Random start date in next 60 days or past 180 days
            $startDate = Carbon::now()->addDays(rand(-180, 60));
            $endDate = $startDate->copy()->addHours((int) $program['duration']);
            
            // Determine status based on dates
            $status = 'scheduled';
            if ($startDate->isPast()) {
                if ($endDate->isPast()) {
                    $status = 'completed';
                } else {
                    $status = 'in-progress';
                }
            }

            $training = Training::create([
                'title' => $program['title'],
                'description' => 'Comprehensive training program for ' . $program['title'],
                'type' => $program['type'],
                'start_date' => $startDate,
                'end_date' => $endDate,
                'duration_hours' => $program['duration'],
                'location' => ['Head Office', 'Online', 'Training Center'][rand(0, 2)],
                'instructor' => ['Dr. Ahmed Hassan', 'Prof. Sara Ali', 'Eng. Mohamed Khalil'][rand(0, 2)],
                'max_participants' => rand(10, 30),
                'cost_per_participant' => $program['cost'],
                'status' => $status,
                'is_mandatory' => rand(0, 1) == 1,
                'certificate_provided' => $program['type'] === 'certification',
                'materials' => 'Training materials, handouts, online resources',
                'prerequisites' => $program['type'] === 'certification' ? 'Basic knowledge required' : null,
                'objectives' => 'Enhance skills and knowledge in ' . strtolower($program['title']),
            ]);

            // Enroll random employees
            $enrollCount = rand(3, min(8, $employees->count()));
            $enrolledEmployees = $employees->random($enrollCount);

            foreach ($enrolledEmployees as $employee) {
                $training->employees()->attach($employee->id, [
                    'enrollment_date' => $startDate->copy()->subDays(rand(5, 20)),
                    'completion_date' => $status === 'completed' ? $endDate : null,
                    'status' => $status === 'completed' ? 'completed' : 'enrolled',
                    'score' => $status === 'completed' ? rand(70, 100) : null,
                    'certificate_issued' => $status === 'completed' && $training->certificate_provided,
                    'feedback' => $status === 'completed' ? 'Great training program!' : null,
                ]);
            }

            echo "   ✅ Created: {$training->title} ({$enrollCount} enrollments)\n";
            $created++;
        }

        echo "   Total: {$created} training programs created\n\n";
    }
}



