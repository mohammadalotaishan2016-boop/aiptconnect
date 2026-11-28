<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Recruitment;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Department;
use Carbon\Carbon;

class RecruitmentSeeder extends Seeder
{
    public function run(): void
    {
        echo "🔍 Seeding Recruitment Postings...\n";

        $positions = Position::with('department')->limit(10)->get();
        $created = 0;

        foreach ($positions as $position) {
            // Create 1-2 recruitment postings
            $postingsCount = rand(1, 2);
            
            for ($i = 0; $i < $postingsCount; $i++) {
                $postedDate = Carbon::now()->subDays(rand(1, 90));
                $closingDate = $postedDate->copy()->addDays(rand(30, 60));
                $isActive = $closingDate->isFuture();

                Recruitment::create([
                    'job_title' => $position->name,
                    'position_id' => $position->id,
                    'department_id' => $position->department_id,
                    'employment_type' => ['full-time', 'part-time', 'contract'][rand(0, 2)],
                    'number_of_openings' => rand(1, 3),
                    'experience_required' => rand(0, 10),
                    'education_required' => ['bachelor', 'master', 'diploma'][rand(0, 2)],
                    'job_description' => 'We are looking for a qualified ' . $position->name . ' to join our team.',
                    'requirements' => "- Bachelor's degree in relevant field\n- " . rand(2, 5) . "+ years experience\n- Strong communication skills\n- Team player",
                    'responsibilities' => "- Manage daily operations\n- Collaborate with team\n- Meet deadlines\n- Report to management",
                    'salary_range_min' => $position->min_salary,
                    'salary_range_max' => $position->max_salary,
                    'benefits' => 'Health insurance, Annual bonus, Training opportunities',
                    'work_location' => ['onsite', 'remote', 'hybrid'][rand(0, 2)],
                    'posted_date' => $postedDate,
                    'closing_date' => $closingDate,
                    'status' => $isActive ? 'open' : 'closed',
                    'is_published' => true,
                    'applications_count' => rand(10, 50),
                    'interviews_scheduled' => rand(3, 10),
                    'shortlisted_count' => rand(5, 15),
                    'hiring_manager_id' => null,
                    'recruiter_id' => null,
                    'notes' => 'Recruitment for ' . $position->name . ' position',
                ]);

                $created++;
            }
        }

        echo "   Total: {$created} recruitment postings created\n\n";
    }
}



