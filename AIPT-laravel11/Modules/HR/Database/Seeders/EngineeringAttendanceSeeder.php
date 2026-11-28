<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Attendance;
use Carbon\Carbon;

class EngineeringAttendanceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Seeding Engineering team attendance data...');

        // Get the Engineering department
        $engineeringDept = Department::where('name', 'Engineering')->first();
        if (!$engineeringDept) {
            $this->command->error('Engineering department not found!');
            return;
        }

        // Get all Engineering team employees
        $employees = Employee::where('department_id', $engineeringDept->id)
            ->where('employment_status', 'active')
            ->get();

        if ($employees->isEmpty()) {
            $this->command->error('No Engineering employees found!');
            return;
        }

        $this->command->info("Found {$employees->count()} Engineering employees");

        // Clear existing attendance records for Engineering team
        $employeeIds = $employees->pluck('id')->toArray();
        Attendance::whereIn('employee_id', $employeeIds)->forceDelete();
        $this->command->info('Cleared existing attendance records for Engineering team');

        // Generate attendance data for the last 3 months
        $startDate = Carbon::now()->subMonths(3)->startOfMonth();
        $endDate = Carbon::now()->endOfDay();
        
        $currentDate = $startDate->copy();
        $recordsCreated = 0;

        while ($currentDate <= $endDate) {
            // Skip weekends (Saturday = 6, Sunday = 0)
            if ($currentDate->isWeekend()) {
                $currentDate->addDay();
                continue;
            }

            foreach ($employees as $employee) {
                // Generate realistic attendance patterns
                $attendance = $this->generateAttendanceRecord($employee, $currentDate);
                
                if ($attendance) {
                    Attendance::create($attendance);
                    $recordsCreated++;
                }
            }

            $currentDate->addDay();
        }

        $this->command->info("Created {$recordsCreated} attendance records for Engineering team");
        $this->command->info('Engineering team attendance data seeded successfully!');
    }

    /**
     * Generate a realistic attendance record for an employee on a specific date
     */
    private function generateAttendanceRecord($employee, $date)
    {
        // Determine attendance status based on realistic patterns
        $status = $this->determineAttendanceStatus($employee, $date);
        
        if ($status === 'absent') {
            return [
                'employee_id' => $employee->id,
                'date' => $date->format('Y-m-d'),
                'check_in_time' => null,
                'check_out_time' => null,
                'break_start_time' => null,
                'break_end_time' => null,
                'total_working_hours' => 0,
                'break_duration' => 0,
                'overtime_hours' => 0,
                'status' => 'absent',
                'notes' => 'No show',
                'location' => 'Office',
                'ip_address' => '192.168.1.' . rand(100, 200),
                'device_info' => 'Desktop PC',
                'check_in_method' => 'Manual',
                'check_out_method' => 'Manual',
                'is_approved' => false,
                'approved_by' => 1,
                'approved_at' => now(),
                'approval_notes' => 'Auto-approved',
                'metadata' => json_encode(['source' => 'seeder']),
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Generate realistic check-in/check-out times
        $checkInTime = $this->generateCheckInTime($status);
        $checkOutTime = $this->generateCheckOutTime($checkInTime, $status);
        $breakStartTime = $this->generateBreakStartTime($checkInTime);
        $breakEndTime = $this->generateBreakEndTime($breakStartTime);
        
        // Calculate working hours
        $totalWorkingHours = $this->calculateWorkingHours($checkInTime, $checkOutTime, $breakStartTime, $breakEndTime);
        $breakDuration = $this->calculateBreakDuration($breakStartTime, $breakEndTime);
        $overtimeHours = $this->calculateOvertimeHours($totalWorkingHours);

        return [
            'employee_id' => $employee->id,
            'date' => $date->format('Y-m-d'),
            'check_in_time' => $checkInTime->format('H:i:s'),
            'check_out_time' => $checkOutTime->format('H:i:s'),
            'break_start_time' => $breakStartTime ? $breakStartTime->format('H:i:s') : null,
            'break_end_time' => $breakEndTime ? $breakEndTime->format('H:i:s') : null,
            'total_working_hours' => $totalWorkingHours,
            'break_duration' => $breakDuration,
            'overtime_hours' => $overtimeHours,
            'status' => $status,
            'notes' => $this->generateAttendanceNotes($status, $checkInTime),
            'location' => 'Office',
            'ip_address' => '192.168.1.' . rand(100, 200),
            'device_info' => 'Desktop PC',
            'check_in_method' => 'Manual',
            'check_out_method' => 'Manual',
            'is_approved' => true,
            'approved_by' => 1, // System admin
            'approved_at' => now(),
            'approval_notes' => 'Auto-approved',
            'metadata' => json_encode(['source' => 'seeder']),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Determine attendance status based on realistic patterns
     */
    private function determineAttendanceStatus($employee, $date)
    {
        // 95% chance of being present on weekdays
        if (rand(1, 100) <= 95) {
            // 15% chance of being late
            return rand(1, 100) <= 15 ? 'late' : 'present';
        }
        
        return 'absent';
    }

    /**
     * Generate realistic check-in time
     */
    private function generateCheckInTime($status)
    {
        $baseTime = Carbon::parse('08:00:00');
        
        switch ($status) {
            case 'present':
                // Normal check-in: 7:45 AM to 8:15 AM
                return $baseTime->copy()->addMinutes(rand(-15, 15));
            case 'late':
                // Late check-in: 8:16 AM to 9:30 AM
                return $baseTime->copy()->addMinutes(rand(16, 90));
            default:
                return $baseTime->copy()->addMinutes(rand(-15, 15));
        }
    }

    /**
     * Generate realistic check-out time
     */
    private function generateCheckOutTime($checkInTime, $status)
    {
        $baseWorkday = 8; // 8 hours
        $baseTime = Carbon::parse('17:00:00');
        
        // Add some variation to work hours
        $workHours = $baseWorkday + rand(-30, 60) / 60; // -30 min to +1 hour
        
        return $checkInTime->copy()->addHours((int) $workHours);
    }

    /**
     * Generate break start time
     */
    private function generateBreakStartTime($checkInTime)
    {
        // Break starts 3-4 hours after check-in
        $breakStart = $checkInTime->copy()->addHours(rand(3, 4));
        return $breakStart;
    }

    /**
     * Generate break end time
     */
    private function generateBreakEndTime($breakStartTime)
    {
        // Break duration: 30-60 minutes
        $breakDuration = rand(30, 60);
        return $breakStartTime->copy()->addMinutes((int) $breakDuration);
    }

    /**
     * Calculate total working hours
     */
    private function calculateWorkingHours($checkIn, $checkOut, $breakStart, $breakEnd)
    {
        $totalMinutes = (int) $checkIn->diffInMinutes($checkOut, true);
        
        if ($breakStart && $breakEnd) {
            $breakMinutes = (int) $breakStart->diffInMinutes($breakEnd, true);
            $totalMinutes -= $breakMinutes;
        }
        
        return round($totalMinutes / 60, 2);
    }

    /**
     * Calculate break duration
     */
    private function calculateBreakDuration($breakStart, $breakEnd)
    {
        if (!$breakStart || !$breakEnd) {
            return 0;
        }
        
        return round((int) $breakStart->diffInMinutes($breakEnd, true) / 60, 2);
    }

    /**
     * Calculate overtime hours
     */
    private function calculateOvertimeHours($totalWorkingHours)
    {
        $standardHours = 8;
        $overtime = $totalWorkingHours - $standardHours;
        
        return $overtime > 0 ? round($overtime, 2) : 0;
    }

    /**
     * Generate attendance notes
     */
    private function generateAttendanceNotes($status, $checkInTime)
    {
        switch ($status) {
            case 'late':
                $lateMinutes = (int) Carbon::parse('08:00:00')->diffInMinutes($checkInTime, true);
                return "Arrived {$lateMinutes} minutes late";
            case 'present':
                return "On time";
            case 'absent':
                return "No show";
            default:
                return null;
        }
    }
}
