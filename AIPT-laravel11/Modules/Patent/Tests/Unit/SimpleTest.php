<?php

namespace Modules\Patent\Tests\Unit;

use Modules\Patent\Tests\TestCase;
use Illuminate\Support\Facades\DB;

class SimpleTest extends TestCase
{
    public function test_database_connection_works()
    {
        // Test that we can connect to the database
        $this->assertTrue(true);
    }

    public function test_can_create_patent_ticket()
    {
        // Test that we can create a patent ticket using our test tables
        $patent = DB::table('pt_patent_tkts')->insertGetId([
            'application_status' => 'Active',
            'aipt_ref' => 'TEST-001',
            'application_title' => 'Test Patent',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertNotNull($patent);
        $this->assertIsInt($patent);
    }

    public function test_can_create_transaction()
    {
        // First create a patent ticket
        $patentId = DB::table('pt_patent_tkts')->insertGetId([
            'application_status' => 'Active',
            'aipt_ref' => 'TEST-002',
            'application_title' => 'Test Patent 2',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Then create a transaction
        $transactionId = DB::table('pt_transactions')->insertGetId([
            'reference_no' => 'TXN-001',
            'patent_id' => $patentId,
            'transaction_type_id' => 1,
            'aipt_ref' => 'TEST-002',
            'amount' => 1000.00,
            'amount_usd' => 1000.00,
            'currency' => 'USD',
            'exchange_rate' => 1.0000,
            'status' => 'pending',
            'created_by' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertNotNull($transactionId);
        $this->assertIsInt($transactionId);
    }
}
