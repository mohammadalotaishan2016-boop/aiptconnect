<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class LeaveSeeder extends Seeder
{
    public function run(): void
    {
        echo "🏖️ Seeding Leaves...\n";

        $employees = Employee::where('employment_status', 'active')->limit(30)->get();
        $leaveTypes = ['annual', 'sick', 'emergency', 'unpaid', 'maternity'];
        $statuses = ['pending', 'approved', 'rejected'];
        $created = 0;

        foreach ($employees as $employee) {
            // Create 2-4 leave requests per employee
            $leavesCount = rand(2, 4);
            
            for ($i = 0; $i < $leavesCount; $i++) {
                $leaveType = $leaveTypes[array_rand($leaveTypes)];
                $status = $statuses[array_rand($statuses)];
                
                // Random date in the past 6 months or future 3 months
                $startDate = Carbon::now()->addDays(rand(-180, 90));
                $days = rand(1, 10);
                $endDate = $startDate->copy()->addDays((int) $days);

                Leave::create([
                    'employee_id' => $employee->id,
                    'leave_type' => $leaveType,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'total_days' => $days,
                    'reason' => 'Leave request for ' . $leaveType . ' leave',
                    'status' => $status,
                    'approved_by' => $status !== 'pending' ? $employee->manager_id : null,
                    'approved_at' => $status !== 'pending' ? Carbon::now() : null,
                    'rejection_reason' => $status === 'rejected' ? 'Insufficient leave balance' : null,
                    'is_half_day' => rand(0, 10) > 8,
                ]);

                $created++;
            }
        }

        echo "   Total: {$created} leave requests created\n\n";
    }
}



