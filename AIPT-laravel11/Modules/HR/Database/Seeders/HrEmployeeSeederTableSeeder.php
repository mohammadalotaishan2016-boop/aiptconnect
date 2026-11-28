<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Position;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class HrEmployeeSeederTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        Model::unguard();

        // Create test departments
        $engineeringDept = Department::firstOrCreate(
            ['name' => 'Engineering'],
            [
                'name' => 'Engineering',
                'code' => 'ENG',
                'description' => 'Software Engineering Department',
                'location' => 'Main Office',
                'status' => 'active',
            ]
        );

        $marketingDept = Department::firstOrCreate(
            ['name' => 'Marketing'],
            [
                'name' => 'Marketing',
                'code' => 'MKT',
                'description' => 'Marketing and Communications Department',
                'location' => 'Main Office',
                'status' => 'active',
            ]
        );

        $salesDept = Department::firstOrCreate(
            ['name' => 'Sales'],
            [
                'name' => 'Sales',
                'code' => 'SALES',
                'description' => 'Sales and Business Development Department',
                'location' => 'Main Office',
                'status' => 'active',
            ]
        );

        // Create test positions
        $seniorDevPosition = Position::firstOrCreate(
            ['title' => 'Senior Developer'],
            [
                'title' => 'Senior Developer',
                'code' => 'SEN_DEV',
                'description' => 'Senior Software Developer',
                'department_id' => $engineeringDept->id,
                'status' => 'active',
                'type' => 'full_time',
                'level' => 'senior',
            ]
        );

        $marketingManagerPosition = Position::firstOrCreate(
            ['title' => 'Marketing Manager'],
            [
                'title' => 'Marketing Manager',
                'code' => 'MKT_MGR',
                'description' => 'Marketing Department Manager',
                'department_id' => $marketingDept->id,
                'status' => 'active',
                'type' => 'full_time',
                'level' => 'manager',
            ]
        );

        $salesRepPosition = Position::firstOrCreate(
            ['title' => 'Sales Representative'],
            [
                'title' => 'Sales Representative',
                'code' => 'SALES_REP',
                'description' => 'Sales Representative',
                'department_id' => $salesDept->id,
                'status' => 'active',
                'type' => 'full_time',
                'level' => 'entry',
            ]
        );

        // Create test users if they don't exist
        $hrUser = User::firstOrCreate(
            ['email' => 'hr@example.com'],
            [
                'name' => 'HR Manager',
                'email' => 'hr@example.com',
                'password' => Hash::make('password'),
                'username' => 'hr_manager',
                'status' => 'active',
            ]
        );

        $managerUser = User::firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Department Manager',
                'email' => 'manager@example.com',
                'password' => Hash::make('password'),
                'username' => 'dept_manager',
                'status' => 'active',
            ]
        );

        $employeeUser = User::firstOrCreate(
            ['email' => 'employee@example.com'],
            [
                'name' => 'Regular Employee',
                'email' => 'employee@example.com',
                'password' => Hash::make('password'),
                'username' => 'regular_employee',
                'status' => 'active',
            ]
        );

        // Create HR Employee records
        Employee::firstOrCreate(
            ['user_id' => $hrUser->id],
            [
                'user_id' => $hrUser->id,
                'first_name' => 'HR',
                'last_name' => 'Manager',
                'email' => 'hr@example.com',
                'phone' => '+1234567890',
                'date_of_birth' => '1985-01-15',
                'gender' => 'female',
                'nationality' => 'US',
                'marital_status' => 'single',
                'department_id' => $engineeringDept->id,
                'position_id' => $seniorDevPosition->id,
                'hr_role' => 'hr_team',
                'employment_type' => 'full_time',
                'employment_status' => 'active',
                'hire_date' => '2023-01-15',
                'base_salary' => 75000.00,
                'currency' => 'USD',
                'pay_frequency' => 'monthly',
            ]
        );

        Employee::firstOrCreate(
            ['user_id' => $managerUser->id],
            [
                'user_id' => $managerUser->id,
                'first_name' => 'Department',
                'last_name' => 'Manager',
                'email' => 'manager@example.com',
                'phone' => '+1234567891',
                'date_of_birth' => '1980-03-20',
                'gender' => 'male',
                'nationality' => 'US',
                'marital_status' => 'married',
                'department_id' => $marketingDept->id,
                'position_id' => $marketingManagerPosition->id,
                'hr_role' => 'manager',
                'employment_type' => 'full_time',
                'employment_status' => 'active',
                'hire_date' => '2022-06-01',
                'base_salary' => 65000.00,
                'currency' => 'USD',
                'pay_frequency' => 'monthly',
            ]
        );

        Employee::firstOrCreate(
            ['user_id' => $employeeUser->id],
            [
                'user_id' => $employeeUser->id,
                'first_name' => 'Regular',
                'last_name' => 'Employee',
                'email' => 'employee@example.com',
                'phone' => '+1234567892',
                'date_of_birth' => '1990-07-10',
                'gender' => 'female',
                'nationality' => 'US',
                'marital_status' => 'single',
                'department_id' => $engineeringDept->id,
                'position_id' => $seniorDevPosition->id,
                'hr_role' => 'employee',
                'employment_type' => 'full_time',
                'employment_status' => 'active',
                'hire_date' => '2024-01-01',
                'base_salary' => 45000.00,
                'currency' => 'USD',
                'pay_frequency' => 'monthly',
            ]
        );

        // Update department managers
        $engineeringDept->update(['manager_id' => $hrUser->id]);
        $marketingDept->update(['manager_id' => $managerUser->id]);
        $salesDept->update(['manager_id' => $managerUser->id]);

        // $this->command->info('HR Employee test data seeded successfully!');
        // $this->command->info('Test accounts created:');
        // $this->command->info('- HR Manager: hr@example.com / password');
        // $this->command->info('- Department Manager: manager@example.com / password');
        // $this->command->info('- Regular Employee: employee@example.com / password');
    }
}
