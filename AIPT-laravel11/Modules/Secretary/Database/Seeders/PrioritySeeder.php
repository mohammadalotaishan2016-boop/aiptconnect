<?php

namespace Modules\Secretary\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Secretary\Entities\Priority;

class PrioritySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $priorities = [
            [
                'name' => 'Low',
                'description' => 'Low priority issues that can be addressed when time permits',
                'color' => 'secondary',
                'response_time_hours' => 72,
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Medium',
                'description' => 'Medium priority issues that require attention within a reasonable timeframe',
                'color' => 'warning',
                'response_time_hours' => 24,
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'High',
                'description' => 'High priority issues that need prompt attention',
                'color' => 'danger',
                'response_time_hours' => 8,
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Urgent',
                'description' => 'Urgent issues requiring immediate attention and resolution',
                'color' => 'dark',
                'response_time_hours' => 2,
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Critical',
                'description' => 'Critical issues that require immediate escalation and resolution',
                'color' => 'danger',
                'response_time_hours' => 1,
                'sort_order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($priorities as $priorityData) {
            Priority::updateOrCreate(
                ['name' => $priorityData['name']],
                $priorityData
            );
        }
    }
}
