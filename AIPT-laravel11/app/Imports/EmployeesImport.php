<?php

namespace App\Imports;

use Modules\HR\Entities\Employee;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Branch;

use Carbon\Carbon;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EmployeesImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        // Skip if required fields are missing
        if (empty($row['first_name']) || empty($row['email'])) {
            return null;
        }

        // Validate hire_date
        $hireDate = $row['hire_date'] ?? null;
        if ($hireDate) {
            try {
                // Try to parse the date. If it fails, it will throw an exception.
                $hireDate = Carbon::parse($hireDate)->toDateString();
            } catch (\Exception $e) {
                // If parsing fails, skip this row by returning null.
                return null;
            }
        } else {
            $hireDate = now()->toDateString();
        }

        // Check if employee already exists by email
        $employee = Employee::where('email', $row['email'])->first();

        // Handle department (ensure it's not null)
        $deptName = !empty($row['department']) ? $row['department'] : 'General';
        $department = Department::firstOrCreate(
            ['name' => $deptName],
            ['code' => strtoupper(substr($deptName, 0, 3)) . rand(100, 999)]
        );

        // Handle position (ensure it's not null)
        $posTitle = !empty($row['position']) ? $row['position'] : 'Staff';
        $position = Position::firstOrCreate(
            ['title' => $posTitle],
            [
                'code' => strtoupper(substr($posTitle, 0, 3)) . rand(100, 999),
                'department_id' => $department->id,
                'status' => 'active'
            ]
        );

        // Handle branch (optional but good to have)
        $branch = Branch::firstOrCreate(
            ['name' => 'Main Branch'],
            ['code' => 'MAIN', 'is_active' => true]
        );

        // Prepare data for update or create
        $data = [
            'first_name' => $row['first_name'],
            'last_name' => $row['last_name'] ?? '',
            'email' => $row['email'],
            'phone' => $row['phone'] ?? null,
            'hire_date' => $hireDate,
            'employment_status' => $row['employment_status'] ?? 'active',
            'department_id' => $department->id,
            'position_id' => $position->id,
            'branch_id' => $branch->id,
            'base_salary' => $row['base_salary'] ?? 0,
            'hr_role' => $row['hr_role'] ?? 'employee',
        ];

        // Handle image download from URL
        if (!empty($row['image'])) {
            try {
                $response = Http::get($row['image']);
                if ($response->successful()) {
                    $imageContents = $response->body();
                    $imageName = Str::random(20) . '.jpg'; // Assume jpg for simplicity
                    Storage::disk('public')->put('employee_images/' . $imageName, $imageContents);
                    $data['image'] = $imageName;
                }
            } catch (\Exception $e) {
                // Could log the error, but for now, we just skip image processing
            }
        }

        // Handle employee_id: generate if missing for new records or preserve existing
        if ($employee) {
            // Updating existing employee, keep its ID unless provided in row
            if (!empty($row['employee_id'])) {
                $data['employee_id'] = $row['employee_id'];
            }
            $employee->update($data);
            return $employee;
        } else {
            // Creating new employee
            if (empty($row['employee_id'])) {
                $timestamp = substr(time(), -6);
                $random = strtoupper(substr(md5(uniqid()), 0, 3));
                $data['employee_id'] = 'EMP' . $timestamp . $random;
            } else {
                $data['employee_id'] = $row['employee_id'];
            }
            return Employee::create($data);
        }
    }
}
