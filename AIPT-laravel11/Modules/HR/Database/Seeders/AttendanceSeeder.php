<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Attendance;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class AttendanceSeeder extends Seeder
{
    public function run(): void
    {
        echo "⏰ Seeding Attendance Records...\n";

        $employees = Employee::where('employment_status', 'active')->limit(20)->get();
        $created = 0;

        foreach ($employees as $employee) {
            // Create attendance for last 30 days
            for ($day = 29; $day >= 0; $day--) {
                $date = Carbon::now()->subDays((int) $day);
                
                // Skip weekends (Friday & Saturday)
                if ($date->isFriday() || $date->isSaturday()) {
                    continue;
                }

                // Random check-in between 8:00 and 9:30
                $checkIn = $date->copy()->setTime(rand(8, 9), rand(0, 59));
                
                // Random check-out between 16:30 and 18:00
                $checkOut = $checkIn->copy()->addHours(8)->addMinutes(rand(30, 90));
                
                // Calculate hours
                $regularHours = 8;
                $totalHours = (int) $checkOut->diffInHours($checkIn, true);
                $overtimeHours = max(0, $totalHours - $regularHours);
                $totalWorkingHours = $totalHours;

                // Random status
                $status = ['present', 'present', 'present', 'late', 'absent'][rand(0, 4)];
                
                if ($status === 'absent') {
                    $checkOut = null;
                    $totalWorkingHours = 0;
                    $overtimeHours = 0;
                }

                Attendance::create([
                    'employee_id' => $employee->id,
                    'date' => $date->format('Y-m-d'),
                    'check_in' => $status !== 'absent' ? $checkIn : null,
                    'check_out' => $checkOut,
                    'total_working_hours' => $totalWorkingHours,
                    'regular_hours' => $status !== 'absent' ? $regularHours : 0,
                    'overtime_hours' => $overtimeHours,
                    'status' => $status,
                    'notes' => $status === 'late' ? 'Arrived late' : null,
                ]);

                $created++;
            }
        }

        echo "   Total: {$created} attendance records created\n\n";
    }
}



