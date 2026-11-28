<?php

namespace Modules\Patent\Tests\Unit;

use Modules\Patent\Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Modules\Patent\Entities\PatentTransaction;
use Modules\Patent\Database\Factories\PatentTransactionFactory;
use Carbon\Carbon;

class PatentTransactionTest extends TestCase
{
    // use RefreshDatabase; // Not needed - handled by TestCase

    /** @test */
    public function it_can_create_a_patent_transaction()
    {
        $transaction = PatentTransactionFactory::new()->create();

        $this->assertInstanceOf(PatentTransaction::class, $transaction);
        $this->assertDatabaseHas('pt_transactions', [
            'id' => $transaction->id,
            'aipt_ref' => $transaction->aipt_ref,
        ]);
    }

    /** @test */
    public function it_can_create_a_pending_transaction()
    {
        $transaction = PatentTransactionFactory::new()->pending()->create();

        $this->assertEquals('pending', $transaction->status);
        $this->assertEquals('not_billed', $transaction->bill_status);
        $this->assertNull($transaction->approved_by);
        $this->assertNull($transaction->approved_at);
    }

    /** @test */
    public function it_can_create_an_approved_transaction()
    {
        $transaction = PatentTransactionFactory::new()->approved()->create();

        $this->assertEquals('approved', $transaction->status);
        $this->assertEquals('billed', $transaction->bill_status);
        $this->assertNotNull($transaction->approved_by);
        $this->assertNotNull($transaction->approved_at);
    }

    /** @test */
    public function it_can_create_a_paid_transaction()
    {
        $transaction = PatentTransactionFactory::new()->paid()->create();

        $this->assertEquals('paid', $transaction->status);
        $this->assertEquals('paid', $transaction->bill_status);
        $this->assertNotNull($transaction->approved_by);
        $this->assertNotNull($transaction->approved_at);
    }

    /** @test */
    public function it_can_create_a_rejected_transaction()
    {
        $transaction = PatentTransactionFactory::new()->rejected()->create();

        $this->assertEquals('rejected', $transaction->status);
        $this->assertEquals('not_billed', $transaction->bill_status);
        $this->assertNotNull($transaction->approved_by);
        $this->assertNotNull($transaction->approved_at);
    }

    /** @test */
    public function it_can_create_an_overdue_transaction()
    {
        $transaction = PatentTransactionFactory::new()->overdue()->create();

        $this->assertEquals('overdue', $transaction->status);
        $this->assertTrue($transaction->deadline->isPast());
    }

    /** @test */
    public function it_can_create_a_high_amount_transaction()
    {
        $transaction = PatentTransactionFactory::new()->withHighAmount()->create();

        $this->assertGreaterThanOrEqual(10000, $transaction->amount);
        $this->assertGreaterThanOrEqual(10000, $transaction->amount_usd);
    }

    /** @test */
    public function it_casts_decimal_fields_correctly()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'amount' => 1500.50,
            'amount_usd' => 1500.50,
            'exchange_rate' => 1.0000,
        ]);

        $this->assertEquals(1500.50, $transaction->amount);
        $this->assertEquals(1500.50, $transaction->amount_usd);
        $this->assertEquals(1.0000, $transaction->exchange_rate);
    }

    /** @test */
    public function it_casts_date_fields_correctly()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'transaction_date' => '2023-01-15',
            'deadline' => '2023-06-15',
            'bill_deadline' => '2023-02-15',
        ]);

        $this->assertInstanceOf(Carbon::class, $transaction->transaction_date);
        $this->assertInstanceOf(Carbon::class, $transaction->deadline);
        $this->assertInstanceOf(Carbon::class, $transaction->bill_deadline);
    }

    /** @test */
    public function it_casts_boolean_fields_correctly()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'has_bills' => true,
        ]);

        $this->assertTrue($transaction->has_bills);
        $this->assertIsBool($transaction->has_bills);
    }

    /** @test */
    public function it_casts_array_fields_correctly()
    {
        $stages = ['draft', 'review', 'approval'];
        $roleRanks = [
            ['role_id' => 1, 'status' => 'T'],
            ['role_id' => 2, 'status' => 'F'],
        ];

        $transaction = PatentTransactionFactory::new()->create([
            'stages' => $stages,
            'role_ranks' => $roleRanks,
        ]);

        $this->assertEquals($stages, $transaction->stages);
        $this->assertEquals($roleRanks, $transaction->role_ranks);
        $this->assertIsArray($transaction->stages);
        $this->assertIsArray($transaction->role_ranks);
    }

    /** @test */
    public function it_generates_reference_number_automatically()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'reference_no' => null,
        ]);

        $this->assertNotNull($transaction->reference_no);
        $this->assertStringStartsWith('PT-TXN-', $transaction->reference_no);
    }

    /** @test */
    public function it_generates_sequential_reference_numbers()
    {
        $transaction1 = PatentTransactionFactory::new()->create();
        $transaction2 = PatentTransactionFactory::new()->create();

        $this->assertNotEquals($transaction1->reference_no, $transaction2->reference_no);
        
        // Extract numbers from reference
        $number1 = (int) substr($transaction1->reference_no, 7);
        $number2 = (int) substr($transaction2->reference_no, 7);
        
        $this->assertEquals($number1 + 1, $number2);
    }

    /** @test */
    public function it_sets_created_by_automatically()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'created_by' => null,
        ]);

        $this->assertNotNull($transaction->created_by);
    }

    /** @test */
    public function it_calculates_usd_amount_correctly()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'amount' => 1000.00,
            'currency' => 'EUR',
            'exchange_rate' => 0.85,
        ]);

        $this->assertEquals(850.00, $transaction->amount_usd);
    }

    /** @test */
    public function it_handles_usd_currency_correctly()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'amount' => 1000.00,
            'currency' => 'USD',
            'exchange_rate' => 1.0,
        ]);

        $this->assertEquals(1000.00, $transaction->amount_usd);
    }

    /** @test */
    public function it_has_patent_relationship()
    {
        $transaction = PatentTransactionFactory::new()->create();
        
        $this->assertTrue(method_exists($transaction, 'patent'));
    }

    /** @test */
    public function it_has_transaction_type_relationship()
    {
        $transaction = PatentTransactionFactory::new()->create();
        
        $this->assertTrue(method_exists($transaction, 'transactionType'));
    }

    /** @test */
    public function it_has_creator_relationship()
    {
        $transaction = PatentTransactionFactory::new()->create();
        
        $this->assertTrue(method_exists($transaction, 'creator'));
    }

    /** @test */
    public function it_has_approver_relationship()
    {
        $transaction = PatentTransactionFactory::new()->create();
        
        $this->assertTrue(method_exists($transaction, 'approver'));
    }

    /** @test */
    public function it_has_comments_relationship()
    {
        $transaction = PatentTransactionFactory::new()->create();
        
        $this->assertTrue(method_exists($transaction, 'comments'));
    }

    /** @test */
    public function it_can_scope_by_status()
    {
        PatentTransactionFactory::new()->pending()->create();
        PatentTransactionFactory::new()->approved()->create();
        PatentTransactionFactory::new()->paid()->create();

        $pendingTransactions = PatentTransaction::withStatus('pending')->get();
        $approvedTransactions = PatentTransaction::withStatus('approved')->get();

        $this->assertCount(1, $pendingTransactions);
        $this->assertCount(1, $approvedTransactions);
    }

    /** @test */
    public function it_can_scope_by_date_range()
    {
        PatentTransactionFactory::new()->create([
            'transaction_date' => '2023-01-15',
        ]);
        PatentTransactionFactory::new()->create([
            'transaction_date' => '2023-06-15',
        ]);
        PatentTransactionFactory::new()->create([
            'transaction_date' => '2023-12-15',
        ]);

        $transactions = PatentTransaction::withinDateRange('2023-01-01', '2023-06-30')->get();

        $this->assertCount(2, $transactions);
    }

    /** @test */
    public function it_can_scope_by_country()
    {
        PatentTransactionFactory::new()->create(['country' => 'USA']);
        PatentTransactionFactory::new()->create(['country' => 'Germany']);
        PatentTransactionFactory::new()->create(['country' => 'USA']);

        $usTransactions = PatentTransaction::fromCountry('USA')->get();

        $this->assertCount(2, $usTransactions);
    }

    /** @test */
    public function it_can_scope_by_value_range()
    {
        PatentTransactionFactory::new()->create(['amount_usd' => 500.00]);
        PatentTransactionFactory::new()->create(['amount_usd' => 1500.00]);
        PatentTransactionFactory::new()->create(['amount_usd' => 2500.00]);

        $transactions = PatentTransaction::withValueRange(1000.00, 2000.00)->get();

        $this->assertCount(1, $transactions);
    }

    /** @test */
    public function it_can_search_transactions()
    {
        PatentTransactionFactory::new()->create([
            'description' => 'Patent filing fee',
            'country' => 'USA',
        ]);
        PatentTransactionFactory::new()->create([
            'description' => 'Trademark registration',
            'country' => 'Germany',
        ]);

        $searchResults = PatentTransaction::search('filing')->get();

        $this->assertCount(1, $searchResults);
        $this->assertStringContainsString('filing', $searchResults->first()->description);
    }

    /** @test */
    public function it_returns_formatted_amount()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'amount' => 1500.50,
        ]);

        $this->assertEquals('1,500.50', $transaction->formatted_amount);
    }

    /** @test */
    public function it_returns_formatted_usd_amount()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'amount_usd' => 1500.50,
        ]);

        $this->assertEquals('$1,500.50', $transaction->formatted_amount_usd);
    }

    /** @test */
    public function it_returns_correct_status_badge()
    {
        $statusBadges = [
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            'paid' => 'info',
            'cancelled' => 'secondary',
        ];

        foreach ($statusBadges as $status => $expectedBadge) {
            $transaction = PatentTransactionFactory::new()->create(['status' => $status]);
            $this->assertEquals($expectedBadge, $transaction->status_badge);
        }
    }

    /** @test */
    public function it_returns_correct_bill_status_badge()
    {
        $billStatusBadges = [
            'not_billed' => 'secondary',
            'billed' => 'warning',
            'paid' => 'success',
        ];

        foreach ($billStatusBadges as $status => $expectedBadge) {
            $transaction = PatentTransactionFactory::new()->create(['bill_status' => $status]);
            $this->assertEquals($expectedBadge, $transaction->bill_status_badge);
        }
    }

    /** @test */
    public function it_detects_overdue_transactions()
    {
        $overdueTransaction = PatentTransactionFactory::new()->create([
            'deadline' => Carbon::now()->subDays(10),
            'status' => 'pending',
        ]);

        $paidTransaction = PatentTransactionFactory::new()->create([
            'deadline' => Carbon::now()->subDays(10),
            'status' => 'paid',
        ]);

        $this->assertTrue($overdueTransaction->is_overdue);
        $this->assertFalse($paidTransaction->is_overdue);
    }

    /** @test */
    public function it_calculates_days_until_deadline()
    {
        $deadline = Carbon::now()->addDays(15);
        $transaction = PatentTransactionFactory::new()->create([
            'deadline' => $deadline,
        ]);

        // Allow for small timing differences (within 1 day)
        $this->assertGreaterThanOrEqual(14, $transaction->days_until_deadline);
        $this->assertLessThanOrEqual(15, $transaction->days_until_deadline);
    }

    /** @test */
    public function it_returns_null_days_until_deadline_when_no_deadline()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'deadline' => null,
        ]);

        $this->assertNull($transaction->days_until_deadline);
    }

    /** @test */
    public function it_handles_negative_days_until_deadline()
    {
        $transaction = PatentTransactionFactory::new()->create([
            'deadline' => Carbon::now()->subDays(5),
        ]);

        $this->assertEquals(-5, $transaction->days_until_deadline);
    }
}
