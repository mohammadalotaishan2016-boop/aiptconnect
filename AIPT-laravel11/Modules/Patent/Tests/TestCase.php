<?php

namespace Modules\Patent\Tests;

use Tests\TestCase as BaseTestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - we handle migrations manually
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Force testing database configuration
        config(['database.default' => 'testing']);
        config(['database.connections.testing.database' => 'aipt_testing']);
        
        // Run essential migrations only
        $this->runEssentialMigrations();
        
        // Seed test data
        $this->seedTestData();
    }

    protected function tearDown(): void
    {
        // Clean up test data between tests
        $this->cleanupTestData();
        
        parent::tearDown();
    }

    /**
     * Run essential migrations for testing
     */
    protected function runEssentialMigrations()
    {
        // Skip problematic migrations and only run our test migrations
        Artisan::call('migrate', [
            '--database' => 'testing',
            '--force' => true,
            '--path' => 'Modules/Patent/Database/TestMigrations'
        ]);
    }

    /**
     * Seed test data for Patent module
     */
    protected function seedTestData()
    {
        // Create test countries
        $this->createTestCountries();
        
        // Create test service types
        $this->createTestServiceTypes();
        
        // Create test procedures
        $this->createTestProcedures();
        
        // Create test methods
        $this->createTestMethods();
        
        // Create test associates
        $this->createTestAssociates();
        
        // Create test transaction types
        $this->createTestTransactionTypes();
        
        // Create test roles
        $this->createTestRoles();
    }

    /**
     * Create test countries
     */
    protected function createTestCountries()
    {
        $countries = [
            ['id' => 1, 'name' => 'United States', 'code' => 'US'],
            ['id' => 2, 'name' => 'Germany', 'code' => 'DE'],
            ['id' => 3, 'name' => 'Japan', 'code' => 'JP'],
            ['id' => 4, 'name' => 'United Kingdom', 'code' => 'GB'],
            ['id' => 5, 'name' => 'France', 'code' => 'FR'],
            ['id' => 6, 'name' => 'China', 'code' => 'CN'],
            ['id' => 7, 'name' => 'Canada', 'code' => 'CA'],
            ['id' => 8, 'name' => 'Australia', 'code' => 'AU'],
            ['id' => 9, 'name' => 'Brazil', 'code' => 'BR'],
            ['id' => 10, 'name' => 'India', 'code' => 'IN'],
        ];

        foreach ($countries as $country) {
            if (!DB::table('pt_countries')->where('id', $country['id'])->exists()) {
                DB::table('pt_countries')->insert(array_merge($country, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Create test service types
     */
    protected function createTestServiceTypes()
    {
        $serviceTypes = [
            ['id' => 1, 'service_name' => 'Patent Filing', 'table_type' => 'pt_patent_tkts'],
            ['id' => 2, 'service_name' => 'Patent Prosecution', 'table_type' => 'pt_patent_tkts'],
            ['id' => 3, 'service_name' => 'Patent Maintenance', 'table_type' => 'pt_patent_tkts'],
            ['id' => 4, 'service_name' => 'Patent Search', 'table_type' => 'pt_patent_tkts'],
            ['id' => 5, 'service_name' => 'Patent Analysis', 'table_type' => 'pt_patent_tkts'],
        ];

        foreach ($serviceTypes as $serviceType) {
            if (!DB::table('pt_service_types')->where('id', $serviceType['id'])->exists()) {
                DB::table('pt_service_types')->insert(array_merge($serviceType, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Create test procedures
     */
    protected function createTestProcedures()
    {
        $procedures = [
            ['id' => 1, 'procedure_name' => 'Direct Filing'],
            ['id' => 2, 'procedure_name' => 'PCT Filing'],
            ['id' => 3, 'procedure_name' => 'National Phase'],
            ['id' => 4, 'procedure_name' => 'Continuation'],
            ['id' => 5, 'procedure_name' => 'Divisional'],
        ];

        foreach ($procedures as $procedure) {
            if (!DB::table('pt_procedures')->where('id', $procedure['id'])->exists()) {
                DB::table('pt_procedures')->insert(array_merge($procedure, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Create test methods
     */
    protected function createTestMethods()
    {
        $methods = [
            ['id' => 1, 'methode_name' => 'Online Filing'],
            ['id' => 2, 'methode_name' => 'Paper Filing'],
            ['id' => 3, 'methode_name' => 'Express Filing'],
        ];

        foreach ($methods as $method) {
            if (!DB::table('pt_methodes')->where('id', $method['id'])->exists()) {
                DB::table('pt_methodes')->insert(array_merge($method, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Create test associates
     */
    protected function createTestAssociates()
    {
        $associates = [
            ['id' => 1, 'associate_name' => 'Associate 1'],
            ['id' => 2, 'associate_name' => 'Associate 2'],
            ['id' => 3, 'associate_name' => 'Associate 3'],
            ['id' => 4, 'associate_name' => 'Associate 4'],
            ['id' => 5, 'associate_name' => 'Associate 5'],
        ];

        foreach ($associates as $associate) {
            if (!DB::table('pt_associates')->where('id', $associate['id'])->exists()) {
                DB::table('pt_associates')->insert(array_merge($associate, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Create test transaction types
     */
    protected function createTestTransactionTypes()
    {
        $transactionTypes = [
            ['id' => 1, 'name' => 'Filing Fee', 'department_id' => 1],
            ['id' => 2, 'name' => 'Search Fee', 'department_id' => 1],
            ['id' => 3, 'name' => 'Examination Fee', 'department_id' => 1],
            ['id' => 4, 'name' => 'Maintenance Fee', 'department_id' => 1],
            ['id' => 5, 'name' => 'Publication Fee', 'department_id' => 1],
            ['id' => 6, 'name' => 'Grant Fee', 'department_id' => 1],
            ['id' => 7, 'name' => 'Renewal Fee', 'department_id' => 1],
            ['id' => 8, 'name' => 'Extension Fee', 'department_id' => 1],
            ['id' => 9, 'name' => 'Appeal Fee', 'department_id' => 1],
            ['id' => 10, 'name' => 'Legal Fee', 'department_id' => 1],
        ];

        foreach ($transactionTypes as $transactionType) {
            if (!DB::table('actions_type_transactions')->where('id', $transactionType['id'])->exists()) {
                DB::table('actions_type_transactions')->insert(array_merge($transactionType, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Create test roles
     */
    protected function createTestRoles()
    {
        $roles = [
            ['id' => 1, 'name' => 'Manager', 'guard_name' => 'web'],
            ['id' => 2, 'name' => 'Director', 'guard_name' => 'web'],
            ['id' => 3, 'name' => 'CEO', 'guard_name' => 'web'],
            ['id' => 4, 'name' => 'Clerk', 'guard_name' => 'web'],
            ['id' => 5, 'name' => 'Analyst', 'guard_name' => 'web'],
        ];

        foreach ($roles as $role) {
            if (!DB::table('roles')->where('id', $role['id'])->exists()) {
                DB::table('roles')->insert(array_merge($role, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    /**
     * Create annual fee rules for testing
     */
    protected function createAnnualFeeRules()
    {
        $rules = [
            [
                'country_id' => 1, // USA
                'patent_type' => 'patent',
                'year_from' => 1,
                'year_to' => 20,
                'fee_amount' => 1000.00,
                'currency' => 'USD',
                'due_date_rule' => 'filing_date + 1 year',
                'is_active' => true,
            ],
            [
                'country_id' => 2, // Germany
                'patent_type' => 'patent',
                'year_from' => 1,
                'year_to' => 20,
                'fee_amount' => 850.00,
                'currency' => 'EUR',
                'due_date_rule' => 'filing_date + 1 year',
                'is_active' => true,
            ],
            [
                'country_id' => 3, // Japan
                'patent_type' => 'patent',
                'year_from' => 1,
                'year_to' => 20,
                'fee_amount' => 50000.00,
                'currency' => 'JPY',
                'due_date_rule' => 'filing_date + 1 year',
                'is_active' => true,
            ],
        ];

        foreach ($rules as $rule) {
            DB::table('pt_annual_fee_rules')->insert(array_merge($rule, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    /**
     * Clean up test data
     */
    protected function cleanupTestData()
    {
        // Clean up test data between tests
        DB::table('pt_transactions')->truncate();
        DB::table('pt_patent_tkts')->truncate();
        DB::table('pt_transaction_comments')->truncate();
        DB::table('pt_annual_fee_deadlines')->truncate();
        DB::table('pt_application_changes')->truncate();
    }

    /**
     * Create a test user with specific role
     */
    protected function createUserWithRole($roleId = 1, $attributes = [])
    {
        $defaultAttributes = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'role_id' => $roleId,
            'department_id' => 1,
        ];

        return \App\Models\User::create(array_merge($defaultAttributes, $attributes));
    }

    /**
     * Create a test patent with all required relationships
     */
    protected function createTestPatent($attributes = [])
    {
        $defaultAttributes = [
            'application_status' => 'Active',
            'service_type_id' => 1,
            'client_ref' => 'CLI-' . uniqid(),
            'aipt_ref' => 'AIPT-' . uniqid(),
            'application_title' => 'Test Patent Application',
            'pct_no' => 'PCT/US2023/' . rand(10000, 99999),
            'pct_date' => now()->subYear(),
            'annual_fees' => 1500.00,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
            'assigned_to' => 1,
            'added_by' => 1,
        ];

        return \Modules\Patent\Entities\PatentTicket::create(array_merge($defaultAttributes, $attributes));
    }

    /**
     * Create a test transaction with all required relationships
     */
    protected function createTestTransaction($patentId, $attributes = [])
    {
        $defaultAttributes = [
            'patent_id' => $patentId,
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-' . uniqid(),
            'country' => 'USA',
            'amount' => 1000.00,
            'currency' => 'USD',
            'exchange_rate' => 1.0,
            'amount_usd' => 1000.00,
            'transaction_date' => now(),
            'description' => 'Test transaction',
            'status' => 'pending',
            'bill_status' => 'not_billed',
            'created_by' => 1,
        ];

        return \Modules\Patent\Entities\PatentTransaction::create(array_merge($defaultAttributes, $attributes));
    }

    /**
     * Create a test annual fee deadline
     */
    protected function createTestAnnualFeeDeadline($patentId, $attributes = [])
    {
        $defaultAttributes = [
            'patent_id' => $patentId,
            'country_id' => 1,
            'fee_year' => 1,
            'due_date' => now()->addYear(),
            'fee_amount' => 1000.00,
            'currency' => 'USD',
            'status' => 'pending',
            'total_amount_due' => 1000.00,
            'client_confirmation_status' => 'pending',
            'added_by' => 1,
        ];

        return \Modules\Patent\Entities\AnnualFeeDeadline::create(array_merge($defaultAttributes, $attributes));
    }

    /**
     * Assert that a patent has the expected status
     */
    protected function assertPatentStatus($patentId, $expectedStatus)
    {
        $patent = \Modules\Patent\Entities\PatentTicket::find($patentId);
        $this->assertNotNull($patent);
        $this->assertEquals($expectedStatus, $patent->application_status);
    }

    /**
     * Assert that a transaction has the expected status
     */
    protected function assertTransactionStatus($transactionId, $expectedStatus)
    {
        $transaction = \Modules\Patent\Entities\PatentTransaction::find($transactionId);
        $this->assertNotNull($transaction);
        $this->assertEquals($expectedStatus, $transaction->status);
    }

    /**
     * Assert that an annual fee deadline has the expected status
     */
    protected function assertAnnualFeeDeadlineStatus($deadlineId, $expectedStatus)
    {
        $deadline = \Modules\Patent\Entities\AnnualFeeDeadline::find($deadlineId);
        $this->assertNotNull($deadline);
        $this->assertEquals($expectedStatus, $deadline->status);
    }

    /**
     * Get test data for a specific table
     */
    protected function getTestData($table)
    {
        return DB::table($table)->get();
    }

    /**
     * Count records in a specific table
     */
    protected function countRecords($table)
    {
        return DB::table($table)->count();
    }

    /**
     * Assert that a table has the expected number of records
     */
    protected function assertTableHasCount($table, $expectedCount)
    {
        $actualCount = $this->countRecords($table);
        $this->assertEquals($expectedCount, $actualCount, "Table {$table} should have {$expectedCount} records, but has {$actualCount}");
    }

    /**
     * Assert that a table has at least the expected number of records
     */
    protected function assertTableHasAtLeast($table, $minimumCount)
    {
        $actualCount = $this->countRecords($table);
        $this->assertGreaterThanOrEqual($minimumCount, $actualCount, "Table {$table} should have at least {$minimumCount} records, but has {$actualCount}");
    }
}
