<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Department;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department as HRDepartment;
use Modules\HR\Entities\Position;
use Illuminate\Support\Str;
use Carbon\Carbon;

class GenerateEmployeesForUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $this->command->info('Starting to generate employees for all users...');

        // First, ensure we have HR departments and positions
        $this->createHRDepartmentsAndPositions();

        // Get all users from the users table
        $users = User::all();
        
        if ($users->isEmpty()) {
            $this->command->warn('No users found in the users table. Please run CreateUsersSeeder first.');
            return;
        }

        $this->command->info("Found {$users->count()} users to process...");

        $createdCount = 0;
        $skippedCount = 0;

        foreach ($users as $user) {
            try {
                // Check if employee already exists for this user
                $existingEmployee = Employee::where('user_id', $user->id)->first();
                
                if ($existingEmployee) {
                    $this->command->info("Employee already exists for user: {$user->name} (ID: {$user->id}) - Skipping");
                    $skippedCount++;
                    continue;
                }

                // Determine HR role based on user's manager_id
                $hrRole = $this->determineHRRole($user);
                
                // Get or create department and position
                $department = $this->getOrCreateDepartment($user);
                $position = $this->getOrCreatePosition($user, $department);
                
                // Get manager employee record if applicable
                $managerEmployee = null;
                if ($user->manger_id && $user->manger_id != $user->id) {
                    $managerEmployee = Employee::where('user_id', $user->manger_id)->first();
                }

                // Create employee record
                $employee = Employee::create([
                    'user_id' => $user->id,
                    'employee_id' => $this->generateEmployeeId($user),
                    'first_name' => $this->extractFirstName($user->name),
                    'last_name' => $this->extractLastName($user->name),
                    'middle_name' => null,
                    'email' => $user->email,
                    'phone' => null,
                    'emergency_contact' => null,
                    'emergency_phone' => null,
                    'date_of_birth' => null,
                    'gender' => $this->mapGender($user->gender),
                    'nationality' => null,
                    'passport_number' => null,
                    'passport_expiry' => null,
                    'address' => null,
                    'city' => null,
                    'state' => null,
                    'country' => null,
                    'postal_code' => null,
                    'department_id' => $department->id,
                    'position_id' => $position->id,
                    'manager_id' => $managerEmployee ? $managerEmployee->id : null,
                    'hr_role' => $hrRole,
                    'employment_status' => $user->status ? 'active' : 'inactive',
                    'employment_type' => 'full_time',
                    'hire_date' => $user->created_at ? $user->created_at->toDateString() : now()->toDateString(),
                    'probation_end_date' => null,
                    'contract_end_date' => null,
                    'termination_date' => null,
                    'termination_reason' => null,
                    'base_salary' => $this->generateBaseSalary($hrRole),
                    'currency' => 'USD',
                    'hourly_rate' => $this->generateHourlyRate($hrRole),
                    'working_hours_per_week' => 40,
                    'pay_frequency' => 'monthly',
                    'bank_name' => null,
                    'bank_account_number' => null,
                    'bank_routing_number' => null,
                    'tax_id' => null,
                    'social_security_number' => null,
                    'marital_status' => null,
                    'spouse_name' => null,
                    'dependents_count' => 0,
                    'skills' => null,
                    'certifications' => null,
                    'languages' => null,
                    'notes' => "Auto-generated employee record for user: {$user->name}",
                    'custom_fields' => json_encode([
                        'username' => $user->username,
                        'original_department_id' => $user->department_id,
                        'original_manager_id' => $user->manger_id,
                        'original_role_id' => $user->role_id,
                        'generated_at' => now()->toISOString()
                    ]),
                ]);

                $createdCount++;
                $this->command->info("✓ Created employee for user: {$user->name} (ID: {$user->id}) - Role: {$hrRole}");

            } catch (\Exception $e) {
                $this->command->error("✗ Failed to create employee for user: {$user->name} (ID: {$user->id}) - Error: {$e->getMessage()}");
            }
        }

        $this->command->info("Employee generation completed!");
        $this->command->info("✓ Created: {$createdCount} employees");
        $this->command->info("✓ Skipped: {$skippedCount} employees (already existed)");
        $this->command->info("✓ Total processed: " . ($createdCount + $skippedCount) . " users");
    }

    /**
     * Determine HR role based on user's manager_id
     */
    private function determineHRRole(User $user): string
    {
        // User ID 1 is system admin
        if ($user->id == 1) {
            return 'hr_team';
        }
        
        // Users with manager_id = 1 are managers
        if ($user->manger_id == 1) {
            return 'manager';
        }
        
        // All other users are regular employees
        return 'employee';
    }

    /**
     * Create HR departments and positions if they don't exist
     */
    private function createHRDepartmentsAndPositions()
    {
        // Create HR departments based on existing departments
        $departments = Department::all();
        
        foreach ($departments as $dept) {
            // Generate unique code by adding a number if needed
            $baseCode = strtoupper(substr($dept->department_name, 0, 3));
            $code = $baseCode;
            $counter = 1;
            
            while (HRDepartment::where('code', $code)->exists()) {
                $code = $baseCode . $counter;
                $counter++;
            }
            
            HRDepartment::firstOrCreate(
                ['name' => $dept->department_name],
                [
                    'name' => $dept->department_name,
                    'code' => $code,
                    'description' => "HR Department for {$dept->department_name}",
                    'location' => 'Main Office',
                    'status' => 'active',
                    'manager_id' => null,
                    'budget' => 0,
                    'headcount' => 0,
                    'founded_date' => now()->toDateString(),
                ]
            );
        }

        // Create default positions for each department
        $hrDepartments = HRDepartment::all();
        
        foreach ($hrDepartments as $hrDept) {
            // Manager position
            $managerCode = strtoupper(substr($hrDept->name, 0, 3)) . "_MGR";
            $counter = 1;
            while (Position::where('code', $managerCode)->exists()) {
                $managerCode = strtoupper(substr($hrDept->name, 0, 3)) . "_MGR" . $counter;
                $counter++;
            }
            
            Position::firstOrCreate(
                ['title' => "{$hrDept->name} Manager", 'department_id' => $hrDept->id],
                [
                    'title' => "{$hrDept->name} Manager",
                    'code' => $managerCode,
                    'description' => "Manager position for {$hrDept->name} department",
                    'department_id' => $hrDept->id,
                    'status' => 'active',
                    'type' => 'full_time',
                    'level' => 'manager',
                    'min_salary' => 5000,
                    'max_salary' => 8000,
                    'requirements' => "Experience in {$hrDept->name} management",
                ]
            );

            // Senior position
            $seniorCode = strtoupper(substr($hrDept->name, 0, 3)) . "_SEN";
            $counter = 1;
            while (Position::where('code', $seniorCode)->exists()) {
                $seniorCode = strtoupper(substr($hrDept->name, 0, 3)) . "_SEN" . $counter;
                $counter++;
            }
            
            Position::firstOrCreate(
                ['title' => "Senior {$hrDept->name} Specialist", 'department_id' => $hrDept->id],
                [
                    'title' => "Senior {$hrDept->name} Specialist",
                    'code' => $seniorCode,
                    'description' => "Senior specialist position for {$hrDept->name} department",
                    'department_id' => $hrDept->id,
                    'status' => 'active',
                    'type' => 'full_time',
                    'level' => 'senior',
                    'min_salary' => 3500,
                    'max_salary' => 6000,
                    'requirements' => "Senior level experience in {$hrDept->name}",
                ]
            );

            // Entry position
            $entryCode = strtoupper(substr($hrDept->name, 0, 3)) . "_SPEC";
            $counter = 1;
            while (Position::where('code', $entryCode)->exists()) {
                $entryCode = strtoupper(substr($hrDept->name, 0, 3)) . "_SPEC" . $counter;
                $counter++;
            }
            
            Position::firstOrCreate(
                ['title' => "{$hrDept->name} Specialist", 'department_id' => $hrDept->id],
                [
                    'title' => "{$hrDept->name} Specialist",
                    'code' => $entryCode,
                    'description' => "Specialist position for {$hrDept->name} department",
                    'department_id' => $hrDept->id,
                    'status' => 'active',
                    'type' => 'full_time',
                    'level' => 'entry',
                    'min_salary' => 2500,
                    'max_salary' => 4500,
                    'requirements' => "Entry level position in {$hrDept->name}",
                ]
            );
        }

        // Create special positions
        Position::firstOrCreate(
            ['title' => 'System Administrator'],
            [
                'title' => 'System Administrator',
                'code' => 'SYS_ADMIN',
                'description' => 'System administrator with full permissions',
                'department_id' => HRDepartment::where('name', 'IT')->first()->id ?? 1,
                'status' => 'active',
                'type' => 'full_time',
                'level' => 'executive',
                'min_salary' => 8000,
                'max_salary' => 12000,
                'requirements' => 'Full system access and administration',
            ]
        );

        $this->command->info('HR departments and positions created/verified');
    }

    /**
     * Get or create department for user
     */
    private function getOrCreateDepartment(User $user): HRDepartment
    {
        if ($user->department_id) {
            $originalDept = Department::find($user->department_id);
            if ($originalDept) {
                return HRDepartment::where('name', $originalDept->department_name)->first();
            }
        }
        
        // Default to IT department if no department found
        return HRDepartment::where('name', 'IT')->first() ?? HRDepartment::first();
    }

    /**
     * Get or create position for user
     */
    private function getOrCreatePosition(User $user, HRDepartment $department): Position
    {
        $hrRole = $this->determineHRRole($user);
        
        if ($hrRole === 'hr_team' || $user->id == 1) {
            return Position::where('title', 'System Administrator')->first() 
                   ?? Position::where('level', 'executive')->first() 
                   ?? Position::first();
        }
        
        if ($hrRole === 'manager') {
            return Position::where('title', "{$department->name} Manager")
                   ->where('department_id', $department->id)
                   ->first() 
                   ?? Position::where('level', 'manager')->first() 
                   ?? Position::first();
        }
        
        // For regular employees, assign based on department
        return Position::where('department_id', $department->id)
               ->where('level', 'entry')
               ->first() 
               ?? Position::first();
    }

    /**
     * Generate unique employee ID
     */
    private function generateEmployeeId(User $user): string
    {
        $prefix = 'EMP';
        $year = date('Y');
        $month = date('m');
        $sequence = str_pad($user->id, 4, '0', STR_PAD_LEFT);
        
        return "{$prefix}{$year}{$month}{$sequence}";
    }

    /**
     * Extract first name from full name
     */
    private function extractFirstName(string $fullName): string
    {
        $parts = explode(' ', trim($fullName));
        return $parts[0] ?? $fullName;
    }

    /**
     * Extract last name from full name
     */
    private function extractLastName(string $fullName): string
    {
        $parts = explode(' ', trim($fullName));
        return count($parts) > 1 ? end($parts) : '';
    }

    /**
     * Map gender from user table to HR employee table
     */
    private function mapGender(?string $gender): ?string
    {
        if (!$gender) return null;
        
        $mapping = [
            'male' => 'male',
            'female' => 'female',
            'm' => 'male',
            'f' => 'female',
            'M' => 'male',
            'F' => 'female',
        ];
        
        return $mapping[strtolower($gender)] ?? 'prefer_not_to_say';
    }

    /**
     * Generate base salary based on HR role
     */
    private function generateBaseSalary(string $hrRole): float
    {
        $baseSalaries = [
            'hr_team' => 8000.00,
            'manager' => 6000.00,
            'employee' => 3500.00,
        ];
        
        return $baseSalaries[$hrRole] ?? 3500.00;
    }

    /**
     * Generate hourly rate based on HR role
     */
    private function generateHourlyRate(string $hrRole): float
    {
        $baseSalary = $this->generateBaseSalary($hrRole);
        $monthlyHours = 160; // 40 hours/week * 4 weeks
        
        return round($baseSalary / $monthlyHours, 2);
    }
}
