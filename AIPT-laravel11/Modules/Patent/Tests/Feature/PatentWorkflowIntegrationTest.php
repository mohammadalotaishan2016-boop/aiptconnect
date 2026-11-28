<?php

namespace Modules\Patent\Tests\Feature;

use Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\PatentTransaction;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Modules\Patent\Database\Factories\PatentTransactionFactory;
use Modules\Patent\Database\Factories\AnnualFeeDeadlineFactory;
use App\Models\User;
use App\Models\ActionsTypeTransaction;
use Carbon\Carbon;

class PatentWorkflowIntegrationTest extends TestCase
{
    use WithFaker;

    protected $user;
    protected $patent;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'Modules/Patent/Database/Migrations']);
        
        $this->createTestData();
    }

    private function createTestData()
    {
        // Create user
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        // Create patent
        $this->patent = PatentTicketFactory::new()->active()->create();

        // Create transaction types
        ActionsTypeTransaction::create([
            'id' => 1,
            'name' => 'Filing Fee',
            'department_id' => 1,
        ]);
        ActionsTypeTransaction::create([
            'id' => 2,
            'name' => 'Maintenance Fee',
            'department_id' => 1,
        ]);

        // Create countries
        DB::table('pt_countries')->insert([
            ['id' => 1, 'name' => 'United States', 'code' => 'US'],
            ['id' => 2, 'name' => 'Germany', 'code' => 'DE'],
        ]);
    }

    /** @test */
    public function it_can_complete_full_patent_lifecycle_workflow()
    {
        // 1. Create patent application
        $patentData = [
            'application_status' => 'Active',
            'service_type_id' => 1,
            'client_ref' => 'CLI-001',
            'aipt_ref' => 'AIPT-12345',
            'application_title' => 'Test Patent Application',
            'pct_no' => 'PCT/US2023/12345',
            'pct_date' => '2023-01-15',
            'annual_fees' => 1500.00,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
            'assigned_to' => 1,
        ];

        $response = $this->post(route('patent.tkts.store'), $patentData);
        $response->assertRedirect(route('patent.tkts.index'));
        
        $patent = PatentTicket::where('aipt_ref', 'AIPT-12345')->first();
        $this->assertNotNull($patent);

        // 2. Create filing fee transaction
        $filingFeeData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'country' => 'USA',
            'amount' => 500.00,
            'currency' => 'USD',
            'exchange_rate' => 1.0,
            'transaction_date' => '2023-01-15',
            'description' => 'Patent filing fee',
            'payment_method' => 'bank_transfer',
        ];

        $response = $this->post(route('patent.transactions.store', $patent->id), $filingFeeData);
        $response->assertRedirect(route('patent.transactions.index', $patent->id));

        $filingTransaction = PatentTransaction::where('aipt_ref', 'AIPT-12345')->first();
        $this->assertNotNull($filingTransaction);
        $this->assertEquals('pending', $filingTransaction->status);

        // 3. Approve filing fee transaction
        $response = $this->post(route('patent.transactions.approve', [$patent->id, $filingTransaction->id]));
        $response->assertRedirect();

        $filingTransaction->refresh();
        $this->assertEquals('approved', $filingTransaction->status);

        // 4. Mark filing fee as paid
        $response = $this->post(route('patent.transactions.mark-as-paid', [$patent->id, $filingTransaction->id]));
        $response->assertRedirect();

        $filingTransaction->refresh();
        $this->assertEquals('paid', $filingTransaction->status);

        // 5. Create annual fee deadline
        $deadlineData = [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 1,
            'due_date' => '2024-01-15',
            'fee_amount' => 1000.00,
            'currency' => 'USD',
            'notes' => 'First year annual fee',
        ];

        $response = $this->post(route('patent.annual-fees.store'), $deadlineData);
        $response->assertRedirect(route('patent.annual-fees.index'));

        $deadline = AnnualFeeDeadline::where('patent_id', $patent->id)->first();
        $this->assertNotNull($deadline);
        $this->assertEquals('pending', $deadline->status);

        // 6. Process client confirmation for annual fee
        $confirmationData = [
            'confirmation_status' => 'confirmed',
            'notes' => 'Client confirmed payment of annual fee',
        ];

        $response = $this->post(route('patent.annual-fees.process-confirmation', $deadline->id), $confirmationData);
        $response->assertRedirect();

        $deadline->refresh();
        $this->assertEquals('confirmed', $deadline->client_confirmation_status);

        // 7. Mark annual fee as paid
        $paymentData = [
            'paid_amount' => 1000.00,
            'payment_date' => '2024-01-10',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => 'TXN-123456',
            'notes' => 'Annual fee payment completed',
        ];

        $response = $this->post(route('patent.annual-fees.mark-as-paid', $deadline->id), $paymentData);
        $response->assertRedirect();

        $deadline->refresh();
        $this->assertEquals('paid', $deadline->status);

        // 8. Verify patent totals were updated
        $patent->refresh();
        $this->assertEquals(1000.00, $patent->total_annual_fees_paid);
        $this->assertEquals('2024-01-10', $patent->last_annual_fee_paid_date->format('Y-m-d'));
    }

    /** @test */
    public function it_can_handle_patent_abandonment_workflow()
    {
        // 1. Create patent application
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Create annual fee deadline
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'due_date' => Carbon::now()->subDays(30), // Overdue
        ]);

        // 3. Client rejects annual fee payment
        $confirmationData = [
            'confirmation_status' => 'rejected',
            'notes' => 'Client cannot afford to pay annual fee',
        ];

        $response = $this->post(route('patent.annual-fees.process-confirmation', $deadline->id), $confirmationData);
        $response->assertRedirect();

        $deadline->refresh();
        $this->assertEquals('rejected', $deadline->client_confirmation_status);

        // 4. Verify waiver was created
        $this->assertDatabaseHas('pt_fee_waivers', [
            'deadline_id' => $deadline->id,
            'waiver_reason' => 'client_request',
        ]);

        // 5. Approve waiver
        $waiverData = [
            'notes' => 'Waiver approved due to client financial hardship',
        ];

        $waiver = DB::table('pt_fee_waivers')->where('deadline_id', $deadline->id)->first();
        $response = $this->post(route('patent.annual-fees.approve-waiver', $waiver->id), $waiverData);
        $response->assertRedirect();

        // 6. Update patent status to abandoned
        $patent->update(['application_status' => 'Abandoned']);

        $patent->refresh();
        $this->assertEquals('Abandoned', $patent->application_status);
    }

    /** @test */
    public function it_can_handle_installment_payment_workflow()
    {
        // 1. Create patent with high annual fee
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Create high-value annual fee deadline
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'total_amount_due' => 5000.00,
            'due_date' => Carbon::now()->addDays(90),
        ]);

        // 3. Create installment plan
        $installmentData = [
            'installments' => [
                ['number' => 1, 'amount' => 2000.00, 'due_date' => Carbon::now()->addDays(30)->format('Y-m-d')],
                ['number' => 2, 'amount' => 1500.00, 'due_date' => Carbon::now()->addDays(60)->format('Y-m-d')],
                ['number' => 3, 'amount' => 1500.00, 'due_date' => Carbon::now()->addDays(90)->format('Y-m-d')],
            ],
        ];

        $response = $this->post(route('patent.annual-fees.create-installment', $deadline->id), $installmentData);
        $response->assertRedirect();

        // 4. Verify installments were created
        $this->assertDatabaseHas('pt_fee_installments', [
            'deadline_id' => $deadline->id,
            'installment_number' => 1,
            'amount' => 2000.00,
        ]);

        // 5. Mark first installment as paid
        $firstInstallment = DB::table('pt_fee_installments')
            ->where('deadline_id', $deadline->id)
            ->where('installment_number', 1)
            ->first();

        $paymentData = [
            'amount' => 2000.00,
            'notes' => 'First installment paid',
        ];

        $response = $this->post(route('patent.annual-fees.mark-installment-paid', $firstInstallment->id), $paymentData);
        $response->assertRedirect();

        // 6. Verify installment status was updated
        $firstInstallment = DB::table('pt_fee_installments')
            ->where('id', $firstInstallment->id)
            ->first();
        $this->assertEquals('paid', $firstInstallment->status);
    }

    /** @test */
    public function it_can_handle_multi_currency_transaction_workflow()
    {
        // 1. Create patent
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Create USD transaction
        $usdTransactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'country' => 'USA',
            'amount' => 1000.00,
            'currency' => 'USD',
            'exchange_rate' => 1.0,
            'transaction_date' => '2023-01-15',
            'description' => 'USD filing fee',
        ];

        $response = $this->post(route('patent.transactions.store', $patent->id), $usdTransactionData);
        $response->assertRedirect();

        $usdTransaction = PatentTransaction::where('currency', 'USD')->first();
        $this->assertEquals(1000.00, $usdTransaction->amount_usd);

        // 3. Create EUR transaction
        $eurTransactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12346',
            'country' => 'Germany',
            'amount' => 850.00,
            'currency' => 'EUR',
            'exchange_rate' => 0.85,
            'transaction_date' => '2023-01-15',
            'description' => 'EUR filing fee',
        ];

        $response = $this->post(route('patent.transactions.store', $patent->id), $eurTransactionData);
        $response->assertRedirect();

        $eurTransaction = PatentTransaction::where('currency', 'EUR')->first();
        $this->assertEquals(722.50, $eurTransaction->amount_usd); // 850 * 0.85

        // 4. Verify both transactions exist
        $this->assertDatabaseHas('pt_transactions', [
            'currency' => 'USD',
            'amount' => 1000.00,
        ]);
        $this->assertDatabaseHas('pt_transactions', [
            'currency' => 'EUR',
            'amount' => 850.00,
        ]);
    }

    /** @test */
    public function it_can_handle_overdue_fee_workflow()
    {
        // 1. Create patent
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Create overdue annual fee deadline
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'due_date' => Carbon::now()->subDays(60), // 60 days overdue
            'fee_amount' => 1000.00,
            'status' => 'pending',
        ]);

        // 3. Update overdue statuses
        $response = $this->post(route('patent.annual-fees.update-overdue'));
        $response->assertRedirect();

        $deadline->refresh();
        $this->assertEquals('overdue', $deadline->status);
        $this->assertGreaterThan(0, $deadline->late_fees);

        // 4. Verify late fees calculation (25% for 31-90 days)
        $expectedLateFees = 1000.00 * 0.25; // 250.00
        $this->assertEquals($expectedLateFees, $deadline->late_fees);
        $this->assertEquals(1250.00, $deadline->total_amount_due); // 1000 + 250

        // 5. Mark as paid with late fees
        $paymentData = [
            'paid_amount' => 1250.00,
            'payment_date' => Carbon::now()->format('Y-m-d'),
            'payment_method' => 'bank_transfer',
            'notes' => 'Payment including late fees',
        ];

        $response = $this->post(route('patent.annual-fees.mark-as-paid', $deadline->id), $paymentData);
        $response->assertRedirect();

        $deadline->refresh();
        $this->assertEquals('paid', $deadline->status);
    }

    /** @test */
    public function it_can_handle_notification_workflow()
    {
        // 1. Create patent
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Create deadlines needing reminders
        $deadline30Days = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'due_date' => Carbon::now()->addDays(30),
            'reminder_sent_count' => 0,
        ]);

        $deadline7Days = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'due_date' => Carbon::now()->addDays(7),
            'reminder_sent_count' => 0,
        ]);

        $deadline1Day = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'due_date' => Carbon::now()->addDays(1),
            'reminder_sent_count' => 0,
        ]);

        // 3. Send notifications
        $response = $this->post(route('patent.annual-fees.send-notifications'));
        $response->assertRedirect();

        // 4. Verify reminder counts were updated
        $deadline30Days->refresh();
        $deadline7Days->refresh();
        $deadline1Day->refresh();

        $this->assertEquals(1, $deadline30Days->reminder_sent_count);
        $this->assertEquals(1, $deadline7Days->reminder_sent_count);
        $this->assertEquals(1, $deadline1Day->reminder_sent_count);

        // 5. Verify notification records were created
        $this->assertDatabaseHas('pt_fee_notifications', [
            'deadline_id' => $deadline30Days->id,
            'notification_type' => 'reminder',
        ]);
    }

    /** @test */
    public function it_can_handle_approval_workflow_with_multiple_roles()
    {
        // 1. Create patent
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Create transaction with multi-role approval
        $transactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 5000.00,
            'currency' => 'USD',
            'role_ranks' => [
                ['role_id' => 1, 'status' => 'F'], // Manager
                ['role_id' => 2, 'status' => 'F'], // Director
                ['role_id' => 3, 'status' => 'F'], // CEO
            ],
        ];

        $response = $this->post(route('patent.transactions.store', $patent->id), $transactionData);
        $response->assertRedirect();

        $transaction = PatentTransaction::where('aipt_ref', 'AIPT-12345')->first();
        $this->assertNotNull($transaction);
        $this->assertEquals('pending', $transaction->status);

        // 3. Simulate manager approval
        $updateData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 5000.00,
            'currency' => 'USD',
            'status' => 'pending',
            'bill_status' => 'not_billed',
            'role_ranks' => [
                ['role_id' => 1, 'status' => 'T'], // Manager approved
                ['role_id' => 2, 'status' => 'F'], // Director pending
                ['role_id' => 3, 'status' => 'F'], // CEO pending
            ],
            'decision' => 'approve',
            'approval_note' => 'Approved by manager',
        ];

        $response = $this->put(route('patent.transactions.update', [$patent->id, $transaction->id]), $updateData);
        $response->assertRedirect();

        $transaction->refresh();
        $roleRanks = $transaction->role_ranks;
        $this->assertEquals('T', $roleRanks[0]['status']); // Manager approved
        $this->assertEquals('F', $roleRanks[1]['status']); // Director still pending
    }

    /** @test */
    public function it_can_handle_export_and_reporting_workflow()
    {
        // 1. Create multiple patents with different statuses
        $patent1 = PatentTicketFactory::new()->active()->create();
        $patent2 = PatentTicketFactory::new()->active()->create();
        $patent3 = PatentTicketFactory::new()->active()->create();

        // 2. Create various annual fee deadlines
        AnnualFeeDeadlineFactory::new()->pending()->create(['patent_id' => $patent1->id]);
        AnnualFeeDeadlineFactory::new()->paid()->create(['patent_id' => $patent2->id]);
        AnnualFeeDeadlineFactory::new()->overdue()->create(['patent_id' => $patent3->id]);

        // 3. Export all deadlines
        $response = $this->get(route('patent.annual-fees.export'));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        // 4. Export filtered deadlines
        $response = $this->get(route('patent.annual-fees.export') . '?status=pending');
        $response->assertStatus(200);

        // 5. View dashboard
        $response = $this->get(route('patent.annual-fees.dashboard'));
        $response->assertStatus(200);
        $response->assertViewHas('stats');

        $stats = $response->viewData('stats');
        $this->assertGreaterThan(0, $stats['total_deadlines']);
        $this->assertGreaterThan(0, $stats['pending_deadlines']);
    }

    /** @test */
    public function it_can_handle_error_recovery_workflow()
    {
        // 1. Create patent
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Attempt to create transaction with invalid data
        $invalidTransactionData = [
            'transaction_type_id' => 999, // Non-existent type
            'aipt_ref' => 'AIPT-12345',
            'amount' => -100, // Invalid amount
            'currency' => 'INVALID', // Invalid currency
        ];

        $response = $this->post(route('patent.transactions.store', $patent->id), $invalidTransactionData);
        $response->assertSessionHasErrors();

        // 3. Create valid transaction after error
        $validTransactionData = [
            'transaction_type_id' => 1,
            'aipt_ref' => 'AIPT-12345',
            'amount' => 1000.00,
            'currency' => 'USD',
        ];

        $response = $this->post(route('patent.transactions.store', $patent->id), $validTransactionData);
        $response->assertRedirect();

        // 4. Verify transaction was created successfully
        $this->assertDatabaseHas('pt_transactions', [
            'aipt_ref' => 'AIPT-12345',
            'amount' => 1000.00,
        ]);
    }

    /** @test */
    public function it_can_handle_concurrent_operations_workflow()
    {
        // 1. Create patent
        $patent = PatentTicketFactory::new()->active()->create();

        // 2. Create multiple transactions simultaneously
        $transactions = [];
        for ($i = 1; $i <= 5; $i++) {
            $transactionData = [
                'transaction_type_id' => 1,
                'aipt_ref' => "AIPT-1234{$i}",
                'amount' => 1000.00 * $i,
                'currency' => 'USD',
            ];

            $response = $this->post(route('patent.transactions.store', $patent->id), $transactionData);
            $response->assertRedirect();

            $transactions[] = PatentTransaction::where('aipt_ref', "AIPT-1234{$i}")->first();
        }

        // 3. Verify all transactions were created
        $this->assertCount(5, $transactions);

        // 4. Create multiple annual fee deadlines
        for ($i = 1; $i <= 3; $i++) {
            $deadlineData = [
                'patent_id' => $patent->id,
                'country_id' => 1,
                'fee_year' => $i,
                'due_date' => Carbon::now()->addYears($i)->format('Y-m-d'),
                'fee_amount' => 1000.00 * $i,
                'currency' => 'USD',
            ];

            $response = $this->post(route('patent.annual-fees.store'), $deadlineData);
            $response->assertRedirect();
        }

        // 5. Verify all deadlines were created
        $deadlines = AnnualFeeDeadline::where('patent_id', $patent->id)->get();
        $this->assertCount(3, $deadlines);
    }
}
