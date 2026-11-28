<?php

namespace Modules\Tasks\Database\Seeders;

use Illuminate\Database\Seeder;

class TasksDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            TasksPermissionSeeder::class,
            TaskTemplateSeeder::class,
        ]);
    }
}
