<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HRDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        echo "\n=== Seeding HR Module ===\n\n";

        // Run seeders in order (respecting dependencies)
        $this->call([
            BranchSeeder::class,
            DepartmentSeeder::class,
            PositionSeeder::class,
            EmployeeSeeder::class,
            ContractSeeder::class,
            LeaveSeeder::class,
            AttendanceSeeder::class,
            PerformanceSeeder::class,
            TrainingSeeder::class,
            ExcuseSeeder::class,
            SalaryConfirmationSeeder::class,
            BenefitSeeder::class,
            WorkScheduleSeeder::class,
            DocumentSeeder::class,
            CompensationSeeder::class,
            OnboardingSeeder::class,
            RecruitmentSeeder::class,
        ]);

        echo "\n=== HR Module Seeding Complete ===\n";
    }
}
