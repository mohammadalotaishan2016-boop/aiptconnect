<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\HR\Entities\Performance;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Carbon\Carbon;

class PerformanceDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding performance data...');

        // Get the Engineering department
        $engineeringDept = Department::where('name', 'Engineering')->first();
        if (!$engineeringDept) {
            $this->command->error('Engineering department not found!');
            return;
        }

        // Get Engineering team employees
        $employees = Employee::where('department_id', $engineeringDept->id)
            ->where('employment_status', 'active')
            ->get();

        if ($employees->isEmpty()) {
            $this->command->error('No Engineering employees found!');
            return;
        }

        $this->command->info("Found {$employees->count()} Engineering employees");

        // Clear existing performance records for Engineering team
        $employeeIds = $employees->pluck('id')->toArray();
        Performance::whereIn('employee_id', $employeeIds)->forceDelete();
        $this->command->info('Cleared existing performance records for Engineering team');

        // Review periods
        $reviewPeriods = [
            'Q1 2024',
            'Q2 2024', 
            'Q3 2024',
            'Q4 2024',
            'Q1 2025',
            'Q2 2025'
        ];

        $recordsCreated = 0;

        foreach ($employees as $employee) {
            // Create performance reviews for different periods
            foreach ($reviewPeriods as $period) {
                $performance = $this->createPerformanceReview($employee, $period);
                if ($performance) {
                    Performance::create($performance);
                    $recordsCreated++;
                }
            }
        }

        $this->command->info("Created {$recordsCreated} performance records");
        $this->command->info('Performance data seeded successfully!');
    }

    /**
     * Create a performance review for an employee
     */
    private function createPerformanceReview($employee, $period)
    {
        // Generate realistic performance data
        $overallRating = $this->generateOverallRating($employee);
        $performanceLevel = $this->getPerformanceLevel($overallRating);
        
        // Generate review dates based on period
        $reviewDate = $this->getReviewDate($period);
        $nextReviewDate = $reviewDate->copy()->addMonths(3);

        // Generate competency scores
        $competencyScores = $this->generateCompetencyScores($overallRating);

        return [
            'employee_id' => $employee->id,
            'reviewer_id' => 1, // System admin as reviewer
            'review_type' => 'quarterly',
            'review_period' => $period,
            'review_date' => $reviewDate,
            'next_review_date' => $nextReviewDate,
            'overall_rating' => $this->getPerformanceLevel($overallRating),
            'overall_score' => round($overallRating, 1),
            'strengths' => implode(', ', $this->generateStrengths($employee)),
            'areas_for_improvement' => implode(', ', $this->generateImprovementAreas($overallRating)),
            'goals' => implode(', ', $this->generateGoals($overallRating, 'achieved')),
            'achievements' => implode(', ', $this->generateGoals($overallRating, 'achieved')),
            'challenges' => implode(', ', $this->generateGoals($overallRating, 'missed')),
            'support_needed' => implode(', ', $this->generateTrainingRecommendations($overallRating)),
            'career_aspirations' => implode(', ', $this->generateCareerAspirations($employee)),
            'reviewer_comments' => $this->generateManagerComments($employee, $overallRating, $period),
            'employee_comments' => $this->generateEmployeeComments($overallRating),
            'hr_comments' => $this->generateHRComments($overallRating),
            'status' => 'completed',
            'is_acknowledged' => true,
            'acknowledged_at' => now(),
            'kpi_scores' => json_encode($this->generateKPIScores($overallRating)),
            'competency_scores' => json_encode($competencyScores),
            'document_path' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Generate overall rating based on employee performance
     */
    private function generateOverallRating($employee)
    {
        // Base rating with some variation
        $baseRating = 3.5; // Meets expectations as base
        
        // Add variation based on position and experience
        $variation = rand(-10, 15) / 10; // -1.0 to +1.5
        
        $rating = $baseRating + $variation;
        
        // Ensure rating is within 1-5 range
        return max(1, min(5, round($rating, 1)));
    }

    /**
     * Get performance level based on rating
     */
    private function getPerformanceLevel($rating)
    {
        if ($rating >= 4.5) return 'excellent';
        if ($rating >= 4.0) return 'very_good';
        if ($rating >= 3.0) return 'good';
        if ($rating >= 2.0) return 'satisfactory';
        return 'needs_improvement';
    }

    /**
     * Get review date based on period
     */
    private function getReviewDate($period)
    {
        $year = substr($period, -4);
        $quarter = substr($period, 1, 1);
        
        $month = ($quarter - 1) * 3 + 1;
        return Carbon::create($year, $month, 15);
    }

    /**
     * Generate competency scores
     */
    private function generateCompetencyScores($overallRating)
    {
        $baseScore = $overallRating;
        $variation = 0.5;
        
        return [
            'technical_skills' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'problem_solving' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'communication' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'teamwork' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'leadership' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'initiative' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'reliability' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'adaptability' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
        ];
    }

    /**
     * Generate goals
     */
    private function generateGoals($rating, $type)
    {
        $goals = [
            'achieved' => [
                'Complete assigned tasks on time',
                'Participate in team meetings',
                'Maintain code quality standards',
                'Collaborate with team members',
                'Learn new technologies',
                'Document code properly',
                'Follow coding standards',
                'Attend training sessions',
                'Provide constructive feedback',
                'Support junior developers'
            ],
            'missed' => [
                'Deliver project ahead of schedule',
                'Implement advanced features',
                'Mentor team members',
                'Lead technical discussions',
                'Innovate new solutions',
                'Cross-train in multiple areas',
                'Contribute to architecture decisions',
                'Optimize system performance',
                'Reduce technical debt',
                'Improve development processes'
            ]
        ];

        $count = $type === 'achieved' ? rand(6, 10) : rand(0, 4);
        
        if ($count === 0) {
            return [];
        }
        
        $availableGoals = $goals[$type];
        if ($count >= count($availableGoals)) {
            return $availableGoals;
        }
        
        $keys = array_rand($availableGoals, $count);
        if (is_array($keys)) {
            return array_values(array_intersect_key($availableGoals, array_flip($keys)));
        } else {
            return [$availableGoals[$keys]];
        }
    }

    /**
     * Generate strengths
     */
    private function generateStrengths($employee)
    {
        $strengths = [
            'Strong technical skills',
            'Excellent problem-solving abilities',
            'Good communication skills',
            'Team player',
            'Reliable and punctual',
            'Quick learner',
            'Attention to detail',
            'Proactive approach',
            'Good time management',
            'Adaptable to change'
        ];

        $count = rand(4, 6);
        $availableStrengths = $strengths;
        if ($count >= count($availableStrengths)) {
            return $availableStrengths;
        }
        return array_values(array_rand(array_flip($availableStrengths), $count));
    }

    /**
     * Generate weaknesses
     */
    private function generateWeaknesses($rating)
    {
        if ($rating >= 4.0) {
            return ['Could take more initiative in leading projects'];
        }
        
        $weaknesses = [
            'Needs improvement in time management',
            'Could enhance communication skills',
            'Should focus more on code quality',
            'Needs to improve documentation',
            'Could be more proactive',
            'Should improve technical knowledge',
            'Needs better problem-solving approach',
            'Could enhance teamwork skills'
        ];

        $count = rand(1, 3);
        $availableWeaknesses = $weaknesses;
        if ($count >= count($availableWeaknesses)) {
            return $availableWeaknesses;
        }
        return array_values(array_rand(array_flip($availableWeaknesses), $count));
    }

    /**
     * Generate improvement areas
     */
    private function generateImprovementAreas($rating)
    {
        $areas = [
            'Technical skills development',
            'Communication improvement',
            'Time management',
            'Leadership skills',
            'Problem-solving techniques',
            'Code quality standards',
            'Documentation practices',
            'Team collaboration',
            'Project management',
            'Innovation and creativity'
        ];

        $count = rand(3, 5);
        $availableAreas = $areas;
        if ($count >= count($availableAreas)) {
            return $availableAreas;
        }
        return array_values(array_rand(array_flip($availableAreas), $count));
    }

    /**
     * Generate development plan
     */
    private function generateDevelopmentPlan($rating)
    {
        $plans = [
            'Attend advanced technical training',
            'Work on leadership skills',
            'Improve communication through practice',
            'Take on more challenging projects',
            'Mentor junior team members',
            'Learn new programming languages',
            'Improve project management skills',
            'Enhance problem-solving abilities',
            'Focus on code optimization',
            'Develop architectural thinking'
        ];

        $count = rand(4, 6);
        return array_rand(array_flip($plans), $count);
    }

    /**
     * Generate career aspirations
     */
    private function generateCareerAspirations($employee)
    {
        $aspirations = [
            'Senior Developer',
            'Technical Lead',
            'Software Architect',
            'Engineering Manager',
            'Product Manager',
            'DevOps Engineer',
            'Full Stack Developer',
            'Mobile Developer',
            'Data Engineer',
            'Security Engineer'
        ];

        $count = rand(2, 4);
        return array_rand(array_flip($aspirations), $count);
    }

    /**
     * Generate training recommendations
     */
    private function generateTrainingRecommendations($rating)
    {
        $trainings = [
            'Advanced JavaScript/TypeScript',
            'React/Vue.js frameworks',
            'Node.js and backend development',
            'Database design and optimization',
            'Cloud platforms (AWS/Azure)',
            'DevOps and CI/CD',
            'Agile project management',
            'Leadership and management',
            'Communication skills',
            'Problem-solving techniques'
        ];

        $count = rand(3, 5);
        return array_rand(array_flip($trainings), $count);
    }

    /**
     * Get promotion readiness
     */
    private function getPromotionReadiness($rating)
    {
        if ($rating >= 4.5) return 'ready';
        if ($rating >= 4.0) return 'near_ready';
        if ($rating >= 3.5) return 'developing';
        return 'not_ready';
    }

    /**
     * Get salary recommendation
     */
    private function getSalaryRecommendation($rating)
    {
        if ($rating >= 4.5) return 'significant_increase';
        if ($rating >= 4.0) return 'moderate_increase';
        if ($rating >= 3.5) return 'small_increase';
        if ($rating >= 3.0) return 'no_change';
        return 'review_required';
    }

    /**
     * Get bonus recommendation
     */
    private function getBonusRecommendation($rating)
    {
        if ($rating >= 4.5) return 'high_bonus';
        if ($rating >= 4.0) return 'standard_bonus';
        if ($rating >= 3.5) return 'small_bonus';
        return 'no_bonus';
    }

    /**
     * Generate review notes
     */
    private function generateReviewNotes($employee, $rating, $period)
    {
        $name = $employee->first_name . ' ' . $employee->last_name;
        
        if ($rating >= 4.5) {
            return "{$name} has demonstrated exceptional performance during {$period}. Their technical skills, problem-solving abilities, and teamwork have consistently exceeded expectations. They are a valuable asset to the team and show great potential for growth.";
        } elseif ($rating >= 4.0) {
            return "{$name} has performed very well during {$period}. They consistently meet deadlines, produce quality work, and contribute positively to team dynamics. There are opportunities for further development in leadership and advanced technical areas.";
        } elseif ($rating >= 3.5) {
            return "{$name} has performed satisfactorily during {$period}. They meet most expectations and contribute to team goals. Areas for improvement include time management and taking more initiative in projects.";
        } elseif ($rating >= 3.0) {
            return "{$name} has met basic expectations during {$period}. However, there are several areas that need improvement, including technical skills, communication, and project delivery. A development plan has been created to address these concerns.";
        } else {
            return "{$name} has not met expectations during {$period}. Significant improvements are needed in multiple areas. Immediate action is required, and regular check-ins will be scheduled to monitor progress.";
        }
    }

    /**
     * Generate employee comments
     */
    private function generateEmployeeComments($rating)
    {
        if ($rating >= 4.0) {
            return "I am satisfied with my performance this quarter and believe I have contributed effectively to the team's success. I look forward to taking on more challenging projects and continuing to grow professionally.";
        } elseif ($rating >= 3.0) {
            return "I acknowledge the areas for improvement identified in this review. I am committed to working on these aspects and believe I can enhance my performance with the right support and guidance.";
        } else {
            return "I understand the concerns raised in this review. I am taking these feedback points seriously and will work diligently to improve my performance. I appreciate the support offered and will make the necessary changes.";
        }
    }

    /**
     * Generate manager comments
     */
    private function generateManagerComments($employee, $rating, $period)
    {
        $name = $employee->first_name;
        
        if ($rating >= 4.0) {
            return "{$name} has been an excellent team member during {$period}. Their technical contributions and collaborative approach have significantly benefited our projects. I look forward to seeing their continued growth and development.";
        } elseif ($rating >= 3.0) {
            return "{$name} has shown improvement in several areas during {$period}. While there are still some challenges to address, I appreciate their willingness to learn and grow. Continued focus on the development plan will lead to better results.";
        } else {
            return "{$name} has faced some challenges during {$period}. It's important to address the identified issues promptly. I am committed to providing the necessary support and guidance to help improve performance.";
        }
    }

    /**
     * Generate HR comments
     */
    private function generateHRComments($rating)
    {
        if ($rating >= 4.0) {
            return "Performance review indicates strong contribution and potential for growth. Consider opportunities for advancement and additional responsibilities. Development plan focuses on leadership and advanced skills.";
        } elseif ($rating >= 3.0) {
            return "Performance meets basic expectations with identified areas for improvement. Development plan is in place with regular monitoring required. Support and training resources have been allocated.";
        } else {
            return "Performance below expectations requires immediate attention. Performance improvement plan implemented with regular check-ins. Consider additional support and training resources.";
        }
    }

    /**
     * Generate various rating categories
     */
    private function generateBehavioralRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateTechnicalRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateLeadershipRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateTeamworkRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateCommunicationRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateProblemSolvingRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateInitiativeRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateReliabilityRatings($overallRating) { return $this->generateRatingCategory($overallRating); }
    private function generateAdaptabilityRatings($overallRating) { return $this->generateRatingCategory($overallRating); }

    /**
     * Generate KPI scores
     */
    private function generateKPIScores($overallRating)
    {
        $baseScore = $overallRating;
        $variation = 0.5;
        
        return [
            'productivity' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'quality' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'timeliness' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'innovation' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
            'collaboration' => max(1, min(5, $baseScore + rand(-$variation * 10, $variation * 10) / 10)),
        ];
    }

    /**
     * Generate rating for a category
     */
    private function generateRatingCategory($overallRating)
    {
        $baseRating = $overallRating;
        $variation = 0.5;
        
        return max(1, min(5, $baseRating + rand(-$variation * 10, $variation * 10) / 10));
    }
}
