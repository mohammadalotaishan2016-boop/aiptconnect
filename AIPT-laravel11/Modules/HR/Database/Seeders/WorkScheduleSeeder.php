<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\WorkSchedule;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class WorkScheduleSeeder extends Seeder
{
    public function run(): void
    {
        echo "📅 Seeding Work Schedules...\n";

        $schedules = [
            [
                'name' => 'Standard Office Hours',
                'type' => 'fixed',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'working_days' => json_encode(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']),
                'hours_per_week' => 40,
            ],
            [
                'name' => 'Early Shift',
                'type' => 'fixed',
                'start_time' => '07:00:00',
                'end_time' => '15:00:00',
                'working_days' => json_encode(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']),
                'hours_per_week' => 40,
            ],
            [
                'name' => 'Late Shift',
                'type' => 'fixed',
                'start_time' => '13:00:00',
                'end_time' => '21:00:00',
                'working_days' => json_encode(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']),
                'hours_per_week' => 40,
            ],
            [
                'name' => 'Flexible Hours',
                'type' => 'flexible',
                'start_time' => '08:00:00',
                'end_time' => '18:00:00',
                'working_days' => json_encode(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']),
                'hours_per_week' => 40,
            ],
            [
                'name' => 'Part-Time Morning',
                'type' => 'part_time',
                'start_time' => '09:00:00',
                'end_time' => '13:00:00',
                'working_days' => json_encode(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday']),
                'hours_per_week' => 20,
            ],
        ];

        $employees = Employee::where('employment_status', 'active')->get();
        $created = 0;

        foreach ($schedules as $scheduleData) {
            $schedule = WorkSchedule::create([
                'name' => $scheduleData['name'],
                'description' => 'Work schedule: ' . $scheduleData['name'],
                'type' => $scheduleData['type'],
                'start_time' => $scheduleData['start_time'],
                'end_time' => $scheduleData['end_time'],
                'working_days' => $scheduleData['working_days'],
                'break_duration' => 60, // 1 hour lunch
                'hours_per_day' => 8,
                'hours_per_week' => $scheduleData['hours_per_week'],
                'is_active' => true,
                'effective_from' => Carbon::now()->subMonths(6),
            ]);

            // Assign to some employees
            $assignCount = 0;
            $maxAssignments = $scheduleData['type'] === 'fixed' ? 20 : 5;
            
            foreach ($employees->random(min($maxAssignments, $employees->count())) as $employee) {
                $schedule->employees()->attach($employee->id, [
                    'assigned_date' => Carbon::now()->subMonths(rand(1, 6)),
                    'is_active' => true,
                ]);
                $assignCount++;
            }

            echo "   ✅ Created: {$schedule->name} ({$assignCount} assignments)\n";
            $created++;
        }

        echo "   Total: {$created} work schedules created\n\n";
    }
}



