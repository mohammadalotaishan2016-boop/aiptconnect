<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Department;

class PositionSeeder extends Seeder
{
    public function run(): void
    {
        echo "💼 Seeding Positions...\n";

        $departments = Department::all()->keyBy('code');

        $positions = [
            // HR Department
            ['name' => 'HR Director', 'department_id' => $departments['HR']->id, 'level' => 'executive', 'min_salary' => 80000, 'max_salary' => 120000],
            ['name' => 'HR Manager', 'department_id' => $departments['HR']->id, 'level' => 'manager', 'min_salary' => 50000, 'max_salary' => 75000],
            ['name' => 'HR Specialist', 'department_id' => $departments['HR']->id, 'level' => 'specialist', 'min_salary' => 35000, 'max_salary' => 50000],
            ['name' => 'Recruitment Officer', 'department_id' => $departments['HR']->id, 'level' => 'specialist', 'min_salary' => 30000, 'max_salary' => 45000],
            
            // IT Department
            ['name' => 'IT Director', 'department_id' => $departments['IT']->id, 'level' => 'executive', 'min_salary' => 100000, 'max_salary' => 150000],
            ['name' => 'Senior Software Engineer', 'department_id' => $departments['IT']->id, 'level' => 'senior', 'min_salary' => 60000, 'max_salary' => 90000],
            ['name' => 'Software Engineer', 'department_id' => $departments['IT']->id, 'level' => 'specialist', 'min_salary' => 40000, 'max_salary' => 60000],
            ['name' => 'System Administrator', 'department_id' => $departments['IT']->id, 'level' => 'specialist', 'min_salary' => 35000, 'max_salary' => 55000],
            ['name' => 'IT Support Specialist', 'department_id' => $departments['IT']->id, 'level' => 'junior', 'min_salary' => 25000, 'max_salary' => 40000],
            
            // Finance Department
            ['name' => 'Finance Director', 'department_id' => $departments['FIN']->id, 'level' => 'executive', 'min_salary' => 90000, 'max_salary' => 130000],
            ['name' => 'Accountant', 'department_id' => $departments['FIN']->id, 'level' => 'specialist', 'min_salary' => 35000, 'max_salary' => 55000],
            ['name' => 'Financial Analyst', 'department_id' => $departments['FIN']->id, 'level' => 'specialist', 'min_salary' => 40000, 'max_salary' => 60000],
            ['name' => 'Accounts Payable Clerk', 'department_id' => $departments['FIN']->id, 'level' => 'junior', 'min_salary' => 25000, 'max_salary' => 38000],
            
            // Legal Department
            ['name' => 'Legal Director', 'department_id' => $departments['LEG']->id, 'level' => 'executive', 'min_salary' => 95000, 'max_salary' => 140000],
            ['name' => 'Senior Attorney', 'department_id' => $departments['LEG']->id, 'level' => 'senior', 'min_salary' => 70000, 'max_salary' => 100000],
            ['name' => 'Attorney', 'department_id' => $departments['LEG']->id, 'level' => 'specialist', 'min_salary' => 50000, 'max_salary' => 75000],
            ['name' => 'Legal Assistant', 'department_id' => $departments['LEG']->id, 'level' => 'junior', 'min_salary' => 28000, 'max_salary' => 42000],
            
            // Patent Services
            ['name' => 'Patent Director', 'department_id' => $departments['PAT']->id, 'level' => 'executive', 'min_salary' => 85000, 'max_salary' => 125000],
            ['name' => 'Patent Agent', 'department_id' => $departments['PAT']->id, 'level' => 'specialist', 'min_salary' => 55000, 'max_salary' => 80000],
            ['name' => 'Patent Examiner', 'department_id' => $departments['PAT']->id, 'level' => 'specialist', 'min_salary' => 45000, 'max_salary' => 65000],
            ['name' => 'Patent Coordinator', 'department_id' => $departments['PAT']->id, 'level' => 'junior', 'min_salary' => 30000, 'max_salary' => 45000],
            
            // Trademark Services
            ['name' => 'Trademark Manager', 'department_id' => $departments['TM']->id, 'level' => 'manager', 'min_salary' => 60000, 'max_salary' => 85000],
            ['name' => 'Trademark Specialist', 'department_id' => $departments['TM']->id, 'level' => 'specialist', 'min_salary' => 45000, 'max_salary' => 65000],
            ['name' => 'Trademark Assistant', 'department_id' => $departments['TM']->id, 'level' => 'junior', 'min_salary' => 28000, 'max_salary' => 42000],
            
            // Marketing
            ['name' => 'Marketing Director', 'department_id' => $departments['MKT']->id, 'level' => 'executive', 'min_salary' => 80000, 'max_salary' => 115000],
            ['name' => 'Marketing Manager', 'department_id' => $departments['MKT']->id, 'level' => 'manager', 'min_salary' => 50000, 'max_salary' => 75000],
            ['name' => 'Marketing Specialist', 'department_id' => $departments['MKT']->id, 'level' => 'specialist', 'min_salary' => 35000, 'max_salary' => 55000],
            
            // Administration
            ['name' => 'Administrative Manager', 'department_id' => $departments['ADM']->id, 'level' => 'manager', 'min_salary' => 45000, 'max_salary' => 65000],
            ['name' => 'Office Manager', 'department_id' => $departments['ADM']->id, 'level' => 'specialist', 'min_salary' => 35000, 'max_salary' => 50000],
            ['name' => 'Administrative Assistant', 'department_id' => $departments['ADM']->id, 'level' => 'junior', 'min_salary' => 22000, 'max_salary' => 35000],
            ['name' => 'Receptionist', 'department_id' => $departments['ADM']->id, 'level' => 'entry', 'min_salary' => 18000, 'max_salary' => 28000],
        ];

        foreach ($positions as $position) {
            $position['is_active'] = true;
            $position['description'] = 'Position in ' . Department::find($position['department_id'])->name;
            Position::create($position);
            echo "   ✅ Created: {$position['name']}\n";
        }

        echo "   Total: " . count($positions) . " positions created\n\n";
    }
}



