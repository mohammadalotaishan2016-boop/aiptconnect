<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Branch;
use App\Models\User;
use Carbon\Carbon;

class EmployeeSeeder extends Seeder
{
    private $firstNames = ['Ahmed', 'Mohamed', 'Ali', 'Hassan', 'Omar', 'Khaled', 'Mahmoud', 'Youssef', 'Sara', 'Fatima', 'Nour', 'Mariam', 'Hana', 'Layla', 'Amira'];
    private $lastNames = ['Hassan', 'Ali', 'Ibrahim', 'Khalil', 'Mahmoud', 'Salem', 'Farid', 'Nasser', 'Kamal', 'Sayed'];

    public function run(): void
    {
        echo "👥 Seeding Employees...\n";

        $branches = Branch::all();
        $departments = Department::all();
        $positions = Position::all();

        // Create 50 employees
        for ($i = 1; $i <= 50; $i++) {
            $department = $departments->random();
            $position = $positions->where('department_id', $department->id)->random();
            $branch = $branches->random();
            
            $firstName = $this->firstNames[array_rand($this->firstNames)];
            $lastName = $this->lastNames[array_rand($this->lastNames)];
            $email = strtolower($firstName . '.' . $lastName . $i . '@company.com');
            
            $hireDate = Carbon::now()->subMonths(rand(1, 60));
            $dateOfBirth = Carbon::now()->subYears(rand(25, 55));
            
            $employee = Employee::create([
                'employee_number' => 'EMP' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => '+20 1' . rand(0, 5) . rand(1000000, 9999999),
                'date_of_birth' => $dateOfBirth,
                'gender' => rand(0, 1) ? 'male' : 'female',
                'marital_status' => ['single', 'married', 'divorced'][rand(0, 2)],
                'nationality' => 'Egyptian',
                'national_id' => rand(10000000000000, 99999999999999),
                
                // Employment
                'department_id' => $department->id,
                'position_id' => $position->id,
                'branch_id' => $branch->id,
                'hire_date' => $hireDate,
                'employment_type' => ['full-time', 'part-time', 'contract'][rand(0, 2)],
                'employment_status' => rand(0, 10) > 1 ? 'active' : 'inactive',
                'work_location' => ['onsite', 'remote', 'hybrid'][rand(0, 2)],
                
                // Compensation
                'base_salary' => rand($position->min_salary, $position->max_salary),
                'hourly_rate' => rand(150, 500),
                'salary_currency' => 'EGP',
                'payment_frequency' => 'monthly',
                'bank_name' => ['Bank of Egypt', 'National Bank', 'CIB', 'HSBC'][rand(0, 3)],
                'bank_account' => rand(1000000000, 9999999999),
                
                // Contact
                'address' => rand(100, 999) . ' Street Name, City',
                'city' => ['Cairo', 'Alexandria', 'Giza', 'Mansoura'][rand(0, 3)],
                'state' => 'Egypt',
                'postal_code' => rand(10000, 99999),
                'country' => 'Egypt',
                'emergency_contact_name' => $this->firstNames[array_rand($this->firstNames)] . ' ' . $this->lastNames[array_rand($this->lastNames)],
                'emergency_contact_phone' => '+20 1' . rand(0, 5) . rand(1000000, 9999999),
                'emergency_contact_relationship' => ['spouse', 'parent', 'sibling', 'friend'][rand(0, 3)],
                
                // Leave balances
                'annual_leave_balance' => rand(15, 30),
                'sick_leave_balance' => rand(10, 20),
                'vacation_days' => rand(21, 30),
                
                // Other
                'probation_end_date' => $hireDate->copy()->addMonths(3),
                'termination_date' => null,
                'notes' => 'Sample employee ' . $i,
            ]);

            if ($i % 10 == 0) {
                echo "   ✅ Created {$i} employees...\n";
            }
        }

        // Assign some managers
        $this->assignManagers();

        echo "   Total: 50 employees created\n\n";
    }

    private function assignManagers(): void
    {
        $departments = Department::with(['employees'])->get();

        foreach ($departments as $department) {
            $employees = $department->employees;
            
            if ($employees->count() > 0) {
                // Assign first employee as manager
                $manager = $employees->first();
                
                // Update other employees to report to this manager
                $employees->skip(1)->each(function ($employee) use ($manager) {
                    $employee->update([
                        'manager_id' => $manager->id,
                        'supervisor_id' => $manager->id,
                    ]);
                });
                
                echo "   👔 Assigned {$manager->first_name} {$manager->last_name} as manager for {$department->name}\n";
            }
        }
    }
}



