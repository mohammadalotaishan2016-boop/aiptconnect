<?php

namespace Modules\HR\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\HR\Entities\Document;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Contract;
use Carbon\Carbon;

class DocumentSeeder extends Seeder
{
    public function run(): void
    {
        echo "📄 Seeding Documents...\n";

        $employees = Employee::where('employment_status', 'active')->limit(30)->get();
        $contracts = Contract::limit(20)->get();
        $created = 0;

        // Employee documents
        foreach ($employees as $employee) {
            $docCount = rand(2, 4);
            
            for ($i = 0; $i < $docCount; $i++) {
                $categories = ['policy', 'certificate', 'agreement', 'compliance', 'training'];
                $category = $categories[array_rand($categories)];
                
                $effectiveDate = Carbon::now()->subDays(rand(10, 90));
                $expiryDate = Carbon::now()->addDays(rand(30, 365));

                Document::create([
                    'title' => ucfirst($category) . ' Document - ' . $employee->first_name,
                    'description' => 'Employee ' . $category . ' documentation',
                    'file_name' => strtolower($category) . '_' . time() . '_' . uniqid() . '.pdf',
                    'file_path' => 'documents/' . $category . '/' . time() . '.pdf',
                    'file_size' => rand(100000, 2000000),
                    'file_type' => 'application/pdf',
                    'category' => $category,
                    'status' => 'active',
                    'access_level' => ['hr_only', 'confidential', 'public'][rand(0, 2)],
                    'uploaded_by' => $employee->id,
                    'documentable_id' => $employee->id,
                    'documentable_type' => 'Modules\HR\Entities\Employee',
                    'effective_date' => $effectiveDate,
                    'expiry_date' => $expiryDate,
                    'version' => '1.0',
                    'requires_acknowledgment' => rand(0, 1) == 1,
                    'is_confidential' => rand(0, 1) == 1,
                ]);

                $created++;
            }
        }

        // Contract documents
        foreach ($contracts as $contract) {
            Document::create([
                'title' => 'Contract Document - ' . $contract->contract_number,
                'description' => 'Employment contract and related documents',
                'file_name' => 'contract_' . $contract->contract_number . '.pdf',
                'file_path' => 'documents/contracts/' . $contract->contract_number . '.pdf',
                'file_size' => rand(200000, 1000000),
                'file_type' => 'application/pdf',
                'category' => 'contract',
                'status' => 'active',
                'access_level' => 'confidential',
                'uploaded_by' => $contract->employee_id,
                'documentable_id' => $contract->id,
                'documentable_type' => 'Modules\HR\Entities\Contract',
                'effective_date' => $contract->start_date,
                'expiry_date' => $contract->end_date,
                'version' => '1.0',
                'requires_acknowledgment' => true,
                'is_confidential' => true,
            ]);

            $created++;
        }

        echo "   Total: {$created} documents created\n\n";
    }
}



