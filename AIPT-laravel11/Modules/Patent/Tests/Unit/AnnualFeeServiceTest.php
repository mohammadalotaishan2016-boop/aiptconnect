<?php

namespace Modules\Patent\Tests\Unit;

use Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Illuminate\Support\Facades\DB;
use Modules\Patent\Services\AnnualFeeService;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Database\Factories\AnnualFeeDeadlineFactory;
use Modules\Patent\Database\Factories\PatentTicketFactory;

class AnnualFeeServiceTest extends TestCase
{
    // use RefreshDatabase; // Not needed - handled by TestCase

    protected $annualFeeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'Modules/Patent/Database/Migrations']);
        $this->annualFeeService = new AnnualFeeService();
    }

    /** @test */
    public function it_can_generate_deadlines_for_all_patents()
    {
        // Create test patents
        $patent1 = PatentTicketFactory::new()->active()->create();
        $patent2 = PatentTicketFactory::new()->active()->create();

        // Create country FK records
        DB::table('pt_country_fks')->insert([
            ['table_id' => $patent1->id, 'table_type' => 'pt_patent_tkts', 'country_id' => 1],
            ['table_id' => $patent2->id, 'table_type' => 'pt_patent_tkts', 'country_id' => 2],
        ]);

        // Create fee rules
        DB::table('pt_annual_fee_rules')->insert([
            [
                'country_id' => 1,
                'patent_type' => 'patent',
                'year_from' => 1,
                'fee_amount' => 1000.00,
                'currency' => 'USD',
                'due_date_rule' => 'filing_date + 1 year',
                'is_active' => true,
            ],
            [
                'country_id' => 2,
                'patent_type' => 'patent',
                'year_from' => 1,
                'fee_amount' => 1500.00,
                'currency' => 'EUR',
                'due_date_rule' => 'filing_date + 1 year',
                'is_active' => true,
            ],
        ]);

        $results = $this->annualFeeService->generateDeadlinesForAllPatents();

        $this->assertEquals(2, $results['total_patents']);
        $this->assertGreaterThan(0, $results['deadlines_created']);
        $this->assertEmpty($results['errors']);
    }

    /** @test */
    public function it_handles_errors_gracefully_when_generating_deadlines()
    {
        // Create a patent without proper country FK
        $patent = PatentTicketFactory::new()->active()->create();

        $results = $this->annualFeeService->generateDeadlinesForAllPatents();

        $this->assertEquals(1, $results['total_patents']);
        $this->assertEquals(0, $results['deadlines_created']);
        $this->assertNotEmpty($results['errors']);
    }

    /** @test */
    public function it_can_generate_deadlines_for_specific_patent()
    {
        $patent = PatentTicketFactory::new()->active()->create();

        // Create country FK record
        DB::table('pt_country_fks')->insert([
            ['table_id' => $patent->id, 'table_type' => 'pt_patent_tkts', 'country_id' => 1],
        ]);

        // Create fee rule
        DB::table('pt_annual_fee_rules')->insert([
            [
                'country_id' => 1,
                'patent_type' => 'patent',
                'year_from' => 1,
                'fee_amount' => 1000.00,
                'currency' => 'USD',
                'due_date_rule' => 'filing_date + 1 year',
                'is_active' => true,
            ],
        ]);

        $deadlinesCreated = $this->annualFeeService->generateDeadlinesForPatent($patent);

        $this->assertEquals(1, $deadlinesCreated);
        $this->assertDatabaseHas('pt_annual_fee_deadlines', [
            'patent_id' => $patent->id,
            'country_id' => 1,
            'fee_year' => 1,
        ]);
    }

    /** @test */
    public function it_does_not_create_duplicate_deadlines()
    {
        $patent = PatentTicketFactory::new()->active()->create();

        // Create country FK record
        DB::table('pt_country_fks')->insert([
            ['table_id' => $patent->id, 'table_type' => 'pt_patent_tkts', 'country_id' => 1],
        ]);

        // Create fee rule
        DB::table('pt_annual_fee_rules')->insert([
            [
                'country_id' => 1,
                'patent_type' => 'patent',
                'year_from' => 1,
                'fee_amount' => 1000.00,
                'currency' => 'USD',
                'due_date_rule' => 'filing_date + 1 year',
                'is_active' => true,
            ],
        ]);

        // Generate deadlines twice
        $firstRun = $this->annualFeeService->generateDeadlinesForPatent($patent);
        $secondRun = $this->annualFeeService->generateDeadlinesForPatent($patent);

        $this->assertEquals(1, $firstRun);
        $this->assertEquals(0, $secondRun); // Should not create duplicates
    }

    /** @test */
    public function it_can_send_notifications()
    {
        // Create deadlines that need reminders
        $deadline1 = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => now()->addDays(7),
            'reminder_sent_count' => 0,
        ]);

        $deadline2 = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => now()->addDays(3),
            'reminder_sent_count' => 0,
        ]);

        $deadline3 = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => now()->addDays(30),
            'reminder_sent_count' => 0,
        ]);

        $results = $this->annualFeeService->sendNotifications();

        $this->assertGreaterThan(0, $results['notifications_sent']);
        $this->assertEmpty($results['errors']);

        // Check that reminder counts were updated
        $this->assertEquals(1, $deadline1->fresh()->reminder_sent_count);
        $this->assertEquals(1, $deadline2->fresh()->reminder_sent_count);
        $this->assertEquals(0, $deadline3->fresh()->reminder_sent_count); // Not due for reminder yet
    }

    /** @test */
    public function it_can_process_client_confirmation()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'client_confirmation_status' => 'pending',
        ]);

        $success = $this->annualFeeService->processClientConfirmation(
            $deadline->id,
            'confirmed',
            'Client confirmed payment'
        );

        $this->assertTrue($success);
        
        $deadline->refresh();
        $this->assertEquals('confirmed', $deadline->client_confirmation_status);
        $this->assertNotNull($deadline->client_confirmation_date);
        $this->assertEquals('Client confirmed payment', $deadline->client_confirmation_notes);
    }

    /** @test */
    public function it_creates_waiver_request_when_client_rejects()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'client_confirmation_status' => 'pending',
            'total_amount_due' => 1000.00,
        ]);

        $success = $this->annualFeeService->processClientConfirmation(
            $deadline->id,
            'rejected',
            'Client cannot afford payment'
        );

        $this->assertTrue($success);
        
        $deadline->refresh();
        $this->assertEquals('rejected', $deadline->client_confirmation_status);

        // Check that waiver was created
        $this->assertDatabaseHas('pt_fee_waivers', [
            'deadline_id' => $deadline->id,
            'waiver_reason' => 'client_request',
            'waiver_amount' => 1000.00,
            'notes' => 'Client cannot afford payment',
        ]);
    }

    /** @test */
    public function it_can_create_installment_plan()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'total_amount_due' => 3000.00,
            'status' => 'pending',
            'due_date' => now()->addDays(90),
        ]);

        $installments = [
            ['number' => 1, 'amount' => 1200.00, 'due_date' => now()->addDays(30)],
            ['number' => 2, 'amount' => 900.00, 'due_date' => now()->addDays(60)],
            ['number' => 3, 'amount' => 900.00, 'due_date' => now()->addDays(90)],
        ];

        $success = $this->annualFeeService->createInstallmentPlan($deadline->id, $installments);

        $this->assertTrue($success);
        
        $this->assertDatabaseHas('pt_fee_installments', [
            'deadline_id' => $deadline->id,
            'installment_number' => 1,
            'amount' => 1200.00,
        ]);
    }

    /** @test */
    public function it_prevents_installment_plan_for_ineligible_deadlines()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'total_amount_due' => 500.00, // Too low for installments
            'status' => 'pending',
        ]);

        $installments = [
            ['number' => 1, 'amount' => 250.00, 'due_date' => now()->addDays(30)],
            ['number' => 2, 'amount' => 250.00, 'due_date' => now()->addDays(60)],
        ];

        $success = $this->annualFeeService->createInstallmentPlan($deadline->id, $installments);

        $this->assertFalse($success);
    }

    /** @test */
    public function it_can_get_dashboard_statistics()
    {
        // Create test deadlines
        AnnualFeeDeadlineFactory::new()->pending()->create();
        AnnualFeeDeadlineFactory::new()->paid()->create();
        AnnualFeeDeadlineFactory::new()->overdue()->create();
        AnnualFeeDeadlineFactory::new()->waived()->create();
        AnnualFeeDeadlineFactory::new()->create([
            'client_confirmation_status' => 'pending',
        ]);

        $stats = $this->annualFeeService->getDashboardStats();

        $this->assertEquals(5, $stats['total_deadlines']);
        $this->assertEquals(1, $stats['pending_deadlines']);
        $this->assertEquals(1, $stats['overdue_deadlines']);
        $this->assertEquals(1, $stats['paid_deadlines']);
        $this->assertEquals(1, $stats['waived_deadlines']);
        $this->assertEquals(1, $stats['pending_confirmation']);
        $this->assertGreaterThan(0, $stats['total_amount_due']);
        $this->assertIsArray($stats['recent_deadlines']);
    }

    /** @test */
    public function it_can_update_overdue_statuses()
    {
        // Create pending deadlines that are overdue
        $overdueDeadline1 = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'pending',
            'due_date' => now()->subDays(10),
            'fee_amount' => 1000.00,
        ]);

        $overdueDeadline2 = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'pending',
            'due_date' => now()->subDays(30),
            'fee_amount' => 2000.00,
        ]);

        // Create a pending deadline that is not overdue
        $currentDeadline = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'pending',
            'due_date' => now()->addDays(10),
        ]);

        $updated = $this->annualFeeService->updateOverdueStatuses();

        $this->assertEquals(2, $updated);

        // Check that overdue deadlines were updated
        $overdueDeadline1->refresh();
        $overdueDeadline2->refresh();
        $currentDeadline->refresh();

        $this->assertEquals('overdue', $overdueDeadline1->status);
        $this->assertEquals('overdue', $overdueDeadline2->status);
        $this->assertEquals('pending', $currentDeadline->status);

        // Check that late fees were calculated
        $this->assertGreaterThan(0, $overdueDeadline1->late_fees);
        $this->assertGreaterThan(0, $overdueDeadline2->late_fees);
    }

    /** @test */
    public function it_handles_errors_gracefully_in_send_notifications()
    {
        // Create a deadline that will cause an error
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => now()->addDays(7),
            'reminder_sent_count' => 0,
        ]);

        // Mock the sendReminderNotification method to throw an exception
        $this->partialMock(AnnualFeeService::class, function ($mock) {
            $mock->shouldReceive('sendReminderNotification')
                ->andThrow(new \Exception('Test error'));
        });

        $results = $this->annualFeeService->sendNotifications();

        $this->assertEquals(0, $results['notifications_sent']);
        $this->assertNotEmpty($results['errors']);
    }

    /** @test */
    public function it_handles_errors_gracefully_in_process_client_confirmation()
    {
        $success = $this->annualFeeService->processClientConfirmation(
            999, // Non-existent deadline ID
            'confirmed',
            'Test notes'
        );

        $this->assertFalse($success);
    }

    /** @test */
    public function it_handles_errors_gracefully_in_create_installment_plan()
    {
        $success = $this->annualFeeService->createInstallmentPlan(
            999, // Non-existent deadline ID
            []
        );

        $this->assertFalse($success);
    }

    /** @test */
    public function it_calculates_due_dates_correctly()
    {
        $patent = PatentTicketFactory::new()->create([
            'pct_date' => '2023-01-15',
        ]);

        $rule = (object) [
            'due_date_rule' => 'filing_date + 1 year + 6 months',
        ];

        // Use reflection to test private method
        $reflection = new \ReflectionClass($this->annualFeeService);
        $method = $reflection->getMethod('calculateDueDate');
        $method->setAccessible(true);

        $dueDate = $method->invoke($this->annualFeeService, $patent, $rule);

        $this->assertEquals('2024-07-15', $dueDate->format('Y-m-d'));
    }

    /** @test */
    public function it_handles_different_due_date_rules()
    {
        $patent = PatentTicketFactory::new()->create([
            'pct_date' => '2023-01-15',
        ]);

        $rules = [
            'filing_date + 2 years',
            'filing_date + 1 year + 3 months',
            'filing_date + 6 months + 15 days',
        ];

        $expectedDates = [
            '2025-01-15',
            '2024-04-15',
            '2023-07-30',
        ];

        $reflection = new \ReflectionClass($this->annualFeeService);
        $method = $reflection->getMethod('calculateDueDate');
        $method->setAccessible(true);

        foreach ($rules as $index => $rule) {
            $ruleObj = (object) ['due_date_rule' => $rule];
            $dueDate = $method->invoke($this->annualFeeService, $patent, $ruleObj);
            $this->assertEquals($expectedDates[$index], $dueDate->format('Y-m-d'));
        }
    }
}
