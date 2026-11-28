<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\Excuse;
use Modules\HR\Entities\Attendance;
use Carbon\Carbon;

class ManagerTeamSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding manager team data...');

        // Get the Engineering department
        $engineeringDept = Department::where('name', 'Engineering')->first();
        if (!$engineeringDept) {
            $this->command->error('Engineering department not found!');
            return;
        }

        // Create team members (employees)
        $teamMembers = [
            [
                'username' => 'john.doe.eng',
                'first_name' => 'John',
                'last_name' => 'Doe',
                'email' => 'john.doe.eng@aipt.com',
                'position_title' => 'Senior Developer',
                'hire_date' => '2023-01-15',
                'salary' => 75000,
            ],
            [
                'username' => 'jane.smith.eng',
                'first_name' => 'Jane',
                'last_name' => 'Smith',
                'email' => 'jane.smith.eng@aipt.com',
                'position_title' => 'Frontend Developer',
                'hire_date' => '2023-03-20',
                'salary' => 65000,
            ],
            [
                'username' => 'mike.johnson.eng',
                'first_name' => 'Mike',
                'last_name' => 'Johnson',
                'email' => 'mike.johnson.eng@aipt.com',
                'position_title' => 'Backend Developer',
                'hire_date' => '2023-06-10',
                'salary' => 70000,
            ],
            [
                'username' => 'sarah.wilson.eng',
                'first_name' => 'Sarah',
                'last_name' => 'Wilson',
                'email' => 'sarah.wilson.eng@aipt.com',
                'position_title' => 'QA Engineer',
                'hire_date' => '2023-08-05',
                'salary' => 60000,
            ],
            [
                'username' => 'david.brown.eng',
                'first_name' => 'David',
                'last_name' => 'Brown',
                'email' => 'david.brown.eng@aipt.com',
                'position_title' => 'DevOps Engineer',
                'hire_date' => '2023-09-12',
                'salary' => 80000,
            ],
        ];

        $createdEmployees = [];

        foreach ($teamMembers as $memberData) {
            // Check if user already exists
            $user = User::where('email', $memberData['email'])->first();
            
            if (!$user) {
                // Create user if it doesn't exist
                $user = User::create([
                    'username' => $memberData['username'],
                    'email' => $memberData['email'],
                    'password' => Hash::make('password123'),
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->command->info("Created user: {$user->username}");
            } else {
                $this->command->info("User already exists: {$user->username}");
            }

            // Find the position by title
            $position = \Modules\HR\Entities\Position::where('title', $memberData['position_title'])->first();
            if (!$position) {
                $this->command->error("Position '{$memberData['position_title']}' not found!");
                continue;
            }

            // Check if employee already exists
            $employee = Employee::where('user_id', $user->id)->first();
            
            if (!$employee) {
                // Create HR employee record
                $employee = Employee::create([
                    'user_id' => $user->id,
                    'first_name' => $memberData['first_name'],
                    'last_name' => $memberData['last_name'],
                    'email' => $memberData['email'],
                    'phone' => '+1-555-' . str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT) . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                    'date_of_birth' => Carbon::now()->subYears(rand(25, 45))->format('Y-m-d'),
                    'gender' => ['male', 'female'][array_rand(['male', 'female'])],
                    'marital_status' => ['single', 'married', 'divorced'][array_rand(['single', 'married', 'divorced'])],
                    'nationality' => 'US',
                    'address' => rand(100, 9999) . ' Main St, City, State ' . rand(10000, 99999),
                    'emergency_contact' => 'Emergency Contact ' . $memberData['first_name'],
                    'emergency_phone' => '+1-555-' . str_pad(rand(100, 999), 3, '0', STR_PAD_LEFT) . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT),
                    'department_id' => $engineeringDept->id,
                    'position_id' => $position->id,
                    'manager_id' => 1, // System admin as manager
                    'hr_role' => 'employee',
                    'employment_status' => 'active',
                    'employment_type' => 'full-time',
                    'hire_date' => $memberData['hire_date'],
                    'base_salary' => $memberData['salary'],
                    'currency' => 'USD',
                    'working_hours_per_week' => 40,
                    'pay_frequency' => 'monthly',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->command->info("Created employee: {$employee->first_name} {$employee->last_name} ({$position->title})");
            } else {
                $this->command->info("Employee already exists: {$employee->first_name} {$employee->last_name}");
            }

            $createdEmployees[] = $employee;
        }

        // Create sample leave requests
        $this->createSampleLeaves($createdEmployees);

        // Create sample excuses
        $this->createSampleExcuses($createdEmployees);

        // Create sample attendance records
        $this->createSampleAttendance($createdEmployees);

        $this->command->info('Manager team data seeded successfully!');
    }

    private function createSampleLeaves($employees)
    {
        $leaveTypes = ['vacation', 'sick', 'personal', 'maternity', 'paternity'];
        $statuses = ['pending', 'approved', 'rejected'];

        foreach ($employees as $employee) {
            // Create 2-4 leave requests per employee
            $numLeaves = rand(2, 4);
            
            for ($i = 0; $i < $numLeaves; $i++) {
                $startDate = Carbon::now()->addDays(rand(1, 30));
                $totalDays = rand(1, 5);
                $endDate = $startDate->copy()->addDays((int) ($totalDays - 1));

                Leave::create([
                    'employee_id' => $employee->id,
                    'leave_type' => $leaveTypes[array_rand($leaveTypes)],
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'total_days' => $totalDays,
                    'reason' => 'Sample leave request for ' . $employee->first_name,
                    'status' => $statuses[array_rand($statuses)],
                    'manager_id' => 1, // System admin as manager
                    'created_by' => $employee->id, // Employee created the request
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->command->info('Created ' . (count($employees) * 3) . ' sample leave requests');
    }

    private function createSampleExcuses($employees)
    {
        $excuseTypes = ['late_arrival', 'early_departure', 'absence', 'other'];
        $statuses = ['pending', 'approved', 'rejected'];
        $priorities = ['low', 'normal', 'high'];

        foreach ($employees as $employee) {
            // Create 1-3 excuses per employee
            $numExcuses = rand(1, 3);
            
            for ($i = 0; $i < $numExcuses; $i++) {
                $excuseDate = Carbon::now()->subDays(rand(1, 30));
                
                Excuse::create([
                    'employee_id' => $employee->id,
                    'date' => $excuseDate,
                    'start_time' => '09:00',
                    'end_time' => '10:00',
                    'duration_hours' => rand(1, 4),
                    'type' => $excuseTypes[array_rand($excuseTypes)],
                    'reason' => 'Sample excuse for ' . $employee->first_name,
                    'manager_notes' => 'Additional details for the excuse request',
                    'status' => $statuses[array_rand($statuses)],
                    'is_emergency' => rand(0, 1),
                    'priority' => $priorities[array_rand($priorities)],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->command->info('Created ' . (count($employees) * 2) . ' sample excuses');
    }

    private function createSampleAttendance($employees)
    {
        // Create attendance records for the last 30 days
        for ($day = 30; $day >= 0; $day--) {
            $date = Carbon::now()->subDays((int) $day);
            
            foreach ($employees as $employee) {
                // Skip weekends
                if ($date->isWeekend()) {
                    continue;
                }

                $status = ['present', 'absent', 'late'][array_rand(['present', 'absent', 'late'])];
                $checkIn = null;
                $checkOut = null;

                if ($status === 'present' || $status === 'late') {
                    $checkIn = $status === 'late' ? 
                        Carbon::parse('09:00')->addMinutes(rand(15, 60)) : 
                        Carbon::parse('08:30')->addMinutes(rand(-15, 15));
                    
                    $checkOut = Carbon::parse('17:00')->addMinutes(rand(-30, 30));
                }

                Attendance::create([
                    'employee_id' => $employee->id,
                    'date' => $date,
                    'check_in_time' => $checkIn,
                    'check_out_time' => $checkOut,
                    'status' => $status,
                    'notes' => $status === 'absent' ? 'No show' : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $this->command->info('Created attendance records for the last 30 days');
    }
}
