<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Department;

class EngineeringPositionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding Engineering positions...');

        // Get the Engineering department
        $engineeringDept = Department::where('name', 'Engineering')->first();
        if (!$engineeringDept) {
            $this->command->error('Engineering department not found!');
            return;
        }

        $positions = [
            [
                'title' => 'Senior Developer',
                'code' => 'ENG-SR-DEV',
                'department_id' => $engineeringDept->id,
                'description' => 'Senior software developer with 5+ years of experience',
                'requirements' => 'Bachelor\'s degree in Computer Science, 5+ years experience, strong problem-solving skills',
                'responsibilities' => 'Lead development projects, mentor junior developers, code review, architecture design',
                'level' => 'senior',
                'type' => 'full-time',
                'status' => 'active',
                'min_salary' => 70000,
                'max_salary' => 90000,
                'currency' => 'USD',
                'headcount' => 3,
                'filled_count' => 0,
                'open_date' => now(),
                'benefits' => 'Health insurance, 401k, flexible hours, remote work',
                'skills_required' => 'JavaScript, Python, React, Node.js, SQL, Git',
            ],
            [
                'title' => 'Frontend Developer',
                'code' => 'ENG-FE-DEV',
                'department_id' => $engineeringDept->id,
                'description' => 'Frontend developer specializing in user interface development',
                'requirements' => 'Bachelor\'s degree in Computer Science, 2+ years experience, strong UI/UX skills',
                'responsibilities' => 'Develop responsive web interfaces, optimize performance, collaborate with designers',
                'level' => 'mid',
                'type' => 'full-time',
                'status' => 'active',
                'min_salary' => 60000,
                'max_salary' => 75000,
                'currency' => 'USD',
                'headcount' => 2,
                'filled_count' => 0,
                'open_date' => now(),
                'benefits' => 'Health insurance, 401k, flexible hours, remote work',
                'skills_required' => 'HTML, CSS, JavaScript, React, Vue.js, TypeScript',
            ],
            [
                'title' => 'Backend Developer',
                'code' => 'ENG-BE-DEV',
                'department_id' => $engineeringDept->id,
                'description' => 'Backend developer focusing on server-side logic and APIs',
                'requirements' => 'Bachelor\'s degree in Computer Science, 3+ years experience, strong backend skills',
                'responsibilities' => 'Develop APIs, database design, server optimization, security implementation',
                'level' => 'mid',
                'type' => 'full-time',
                'status' => 'active',
                'min_salary' => 65000,
                'max_salary' => 80000,
                'currency' => 'USD',
                'headcount' => 2,
                'filled_count' => 0,
                'open_date' => now(),
                'benefits' => 'Health insurance, 401k, flexible hours, remote work',
                'skills_required' => 'Python, Java, Node.js, SQL, MongoDB, Redis, Docker',
            ],
            [
                'title' => 'QA Engineer',
                'code' => 'ENG-QA',
                'department_id' => $engineeringDept->id,
                'description' => 'Quality Assurance Engineer ensuring software quality',
                'requirements' => 'Bachelor\'s degree in Computer Science, 2+ years experience, attention to detail',
                'responsibilities' => 'Test planning, automated testing, bug reporting, quality metrics',
                'level' => 'mid',
                'type' => 'full-time',
                'status' => 'active',
                'min_salary' => 55000,
                'max_salary' => 70000,
                'currency' => 'USD',
                'headcount' => 1,
                'filled_count' => 0,
                'open_date' => now(),
                'benefits' => 'Health insurance, 401k, flexible hours, remote work',
                'skills_required' => 'Testing methodologies, Selenium, JUnit, TestNG, SQL, API testing',
            ],
            [
                'title' => 'DevOps Engineer',
                'code' => 'ENG-DEVOPS',
                'department_id' => $engineeringDept->id,
                'description' => 'DevOps Engineer managing infrastructure and deployment',
                'requirements' => 'Bachelor\'s degree in Computer Science, 4+ years experience, infrastructure knowledge',
                'responsibilities' => 'CI/CD pipelines, cloud infrastructure, monitoring, security, automation',
                'level' => 'senior',
                'type' => 'full-time',
                'status' => 'active',
                'min_salary' => 75000,
                'max_salary' => 95000,
                'currency' => 'USD',
                'headcount' => 1,
                'filled_count' => 0,
                'open_date' => now(),
                'benefits' => 'Health insurance, 401k, flexible hours, remote work',
                'skills_required' => 'Docker, Kubernetes, AWS, Jenkins, Terraform, Linux, Python',
            ],
        ];

        foreach ($positions as $positionData) {
            $position = Position::create($positionData);
            $this->command->info("Created position: {$position->title} ({$position->code})");
        }

        $this->command->info('Engineering positions seeded successfully!');
    }
}
































