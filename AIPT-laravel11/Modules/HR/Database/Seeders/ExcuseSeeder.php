<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Excuse;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class ExcuseSeeder extends Seeder
{
    public function run(): void
    {
        echo "📝 Seeding Excuses...\n";

        $employees = Employee::where('employment_status', 'active')->limit(20)->get();
        $excuseTypes = ['medical', 'personal', 'family_emergency', 'transportation', 'other'];
        $statuses = ['pending', 'approved', 'rejected'];
        $created = 0;

        foreach ($employees as $employee) {
            // Create 1-3 excuses per employee
            $excusesCount = rand(1, 3);
            
            for ($i = 0; $i < $excusesCount; $i++) {
                $date = Carbon::now()->subDays(rand(0, 90));
                $type = $excuseTypes[array_rand($excuseTypes)];
                $status = $statuses[array_rand($statuses)];
                $hours = rand(1, 8);

                Excuse::create([
                    'employee_id' => $employee->id,
                    'excuse_date' => $date,
                    'start_time' => $date->copy()->setTime(rand(8, 14), 0),
                    'end_time' => $date->copy()->setTime(rand(15, 18), 0),
                    'duration_hours' => $hours,
                    'excuse_type' => $type,
                    'reason' => $this->getReasonForType($type),
                    'status' => $status,
                    'approved_by' => $status !== 'pending' ? $employee->manager_id : null,
                    'approved_at' => $status !== 'pending' ? Carbon::now() : null,
                    'rejection_reason' => $status === 'rejected' ? 'Insufficient documentation provided' : null,
                    'has_supporting_document' => rand(0, 1) == 1,
                    'notes' => 'Excuse request for ' . $type,
                ]);

                $created++;
            }
        }

        echo "   Total: {$created} excuses created\n\n";
    }

    private function getReasonForType(string $type): string
    {
        return match($type) {
            'medical' => 'Doctor appointment for checkup',
            'personal' => 'Personal matters to attend to',
            'family_emergency' => 'Family member needed assistance',
            'transportation' => 'Car breakdown on the way to work',
            'other' => 'Urgent personal matter',
        };
    }
}



