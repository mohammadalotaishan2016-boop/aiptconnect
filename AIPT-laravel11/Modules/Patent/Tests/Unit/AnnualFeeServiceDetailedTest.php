<?php

namespace Modules\Patent\Tests\Unit;

use Modules\Patent\Tests\TestCase;
use Modules\Patent\Services\AnnualFeeService;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Modules\Patent\Database\Factories\AnnualFeeDeadlineFactory;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AnnualFeeServiceDetailedTest extends TestCase
{
    use RefreshDatabase;

    protected $annualFeeService;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Force testing database configuration
        config(['database.default' => 'testing']);
        config(['database.connections.testing.database' => 'aipt_testing']);
        
        $this->annualFeeService = new AnnualFeeService();
    }

    /** @test */
    public function it_can_calculate_annual_fees_correctly()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
            'annual_fee_year' => 2025,
        ]);

        $calculatedFees = $this->annualFeeService->calculateAnnualFees($patent);

        $this->assertEquals(1000.00, $calculatedFees);
    }

    /** @test */
    public function it_can_calculate_annual_fees_with_inflation()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
            'annual_fee_year' => 2024,
        ]);

        $inflationRate = 0.05; // 5% inflation
        $calculatedFees = $this->annualFeeService->calculateAnnualFees($patent, $inflationRate);

        $expectedFees = 1000.00 * (1 + $inflationRate);
        $this->assertEquals($expectedFees, $calculatedFees);
    }

    /** @test */
    public function it_can_calculate_annual_fees_with_late_fees()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
            'annual_fee_year' => 2025,
        ]);

        $lateFeeRate = 0.10; // 10% late fee
        $calculatedFees = $this->annualFeeService->calculateAnnualFees($patent, 0, $lateFeeRate);

        $expectedFees = 1000.00 * (1 + $lateFeeRate);
        $this->assertEquals($expectedFees, $calculatedFees);
    }

    /** @test */
    public function it_can_calculate_annual_fees_with_both_inflation_and_late_fees()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
            'annual_fee_year' => 2025,
        ]);

        $inflationRate = 0.05; // 5% inflation
        $lateFeeRate = 0.10; // 10% late fee
        $calculatedFees = $this->annualFeeService->calculateAnnualFees($patent, $inflationRate, $lateFeeRate);

        $expectedFees = 1000.00 * (1 + $inflationRate) * (1 + $lateFeeRate);
        $this->assertEquals($expectedFees, $calculatedFees);
    }

    /** @test */
    public function it_can_create_annual_fee_deadline()
    {
        $patent = PatentTicketFactory::new()->create();

        $deadlineData = [
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1500.00,
            'description' => 'Annual maintenance fee for 2025',
        ];

        $deadline = $this->annualFeeService->createDeadline($patent, $deadlineData);

        $this->assertInstanceOf(AnnualFeeDeadline::class, $deadline);
        $this->assertEquals($patent->id, $deadline->patent_id);
        $this->assertEquals(1500.00, $deadline->amount);
        $this->assertEquals('pending', $deadline->status);
    }

    /** @test */
    public function it_can_create_multiple_annual_fee_deadlines()
    {
        $patent = PatentTicketFactory::new()->create();

        $deadlinesData = [
            [
                'deadline_date' => Carbon::now()->addMonths(6),
                'amount' => 1000.00,
                'description' => 'Annual fee for 2025',
            ],
            [
                'deadline_date' => Carbon::now()->addMonths(18),
                'amount' => 1000.00,
                'description' => 'Annual fee for 2026',
            ],
        ];

        $deadlines = $this->annualFeeService->createMultipleDeadlines($patent, $deadlinesData);

        $this->assertCount(2, $deadlines);
        $this->assertInstanceOf(AnnualFeeDeadline::class, $deadlines->first());
    }

    /** @test */
    public function it_can_identify_overdue_deadlines()
    {
        $patent = PatentTicketFactory::new()->create();

        // Create overdue deadline
        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->subDays(30),
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        // Create current deadline
        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addDays(30),
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        $overdueDeadlines = $this->annualFeeService->getOverdueDeadlines();

        $this->assertCount(1, $overdueDeadlines);
        $this->assertTrue($overdueDeadlines->first()->deadline_date->isPast());
    }

    /** @test */
    public function it_can_identify_deadlines_due_soon()
    {
        $patent = PatentTicketFactory::new()->create();

        // Create deadline due soon
        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addDays(15),
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        // Create deadline not due soon
        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(3),
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        $dueSoonDeadlines = $this->annualFeeService->getDeadlinesDueSoon(30); // 30 days

        $this->assertCount(1, $dueSoonDeadlines);
        $this->assertTrue((int) $dueSoonDeadlines->first()->deadline_date->diffInDays(Carbon::now(), true) <= 30);
    }

    /** @test */
    public function it_can_calculate_total_pending_amount()
    {
        $patent = PatentTicketFactory::new()->create();

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1500.00,
            'status' => 'pending',
        ]);

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 2000.00,
            'status' => 'paid',
        ]);

        $totalPending = $this->annualFeeService->getTotalPendingAmount();

        $this->assertEquals(2500.00, $totalPending);
    }

    /** @test */
    public function it_can_calculate_total_pending_amount_by_patent()
    {
        $patent1 = PatentTicketFactory::new()->create();
        $patent2 = PatentTicketFactory::new()->create();

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent1->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent2->id,
            'amount' => 1500.00,
            'status' => 'pending',
        ]);

        $patent1Pending = $this->annualFeeService->getTotalPendingAmountByPatent($patent1->id);
        $patent2Pending = $this->annualFeeService->getTotalPendingAmountByPatent($patent2->id);

        $this->assertEquals(1000.00, $patent1Pending);
        $this->assertEquals(1500.00, $patent2Pending);
    }

    /** @test */
    public function it_can_mark_deadline_as_paid()
    {
        $patent = PatentTicketFactory::new()->create();

        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        $this->annualFeeService->markAsPaid($deadline, 'Payment received via bank transfer');

        $this->assertEquals('paid', $deadline->fresh()->status);
        $this->assertNotNull($deadline->fresh()->paid_date);
        $this->assertEquals('Payment received via bank transfer', $deadline->fresh()->description);
    }

    /** @test */
    public function it_can_mark_deadline_as_overdue()
    {
        $patent = PatentTicketFactory::new()->create();

        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        $this->annualFeeService->markAsOverdue($deadline);

        $this->assertEquals('overdue', $deadline->fresh()->status);
    }

    /** @test */
    public function it_can_cancel_deadline()
    {
        $patent = PatentTicketFactory::new()->create();

        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        $this->annualFeeService->cancelDeadline($deadline, 'Patent abandoned');

        $this->assertEquals('cancelled', $deadline->fresh()->status);
        $this->assertEquals('Patent abandoned', $deadline->fresh()->description);
    }

    /** @test */
    public function it_can_waive_deadline()
    {
        $patent = PatentTicketFactory::new()->create();

        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        $this->annualFeeService->waiveDeadline($deadline, 'Small entity status');

        $this->assertEquals('waived', $deadline->fresh()->status);
        $this->assertEquals('Small entity status', $deadline->fresh()->description);
    }

    /** @test */
    public function it_can_generate_annual_fee_report()
    {
        $patent = PatentTicketFactory::new()->create();

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
            'deadline_date' => Carbon::now()->addDays(30),
        ]);

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1500.00,
            'status' => 'paid',
            'deadline_date' => Carbon::now()->subDays(30),
        ]);

        $report = $this->annualFeeService->generateReport();

        $this->assertArrayHasKey('total_pending', $report);
        $this->assertArrayHasKey('total_paid', $report);
        $this->assertArrayHasKey('total_overdue', $report);
        $this->assertArrayHasKey('deadlines_due_soon', $report);
    }

    /** @test */
    public function it_can_generate_annual_fee_report_by_date_range()
    {
        $patent = PatentTicketFactory::new()->create();

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
            'deadline_date' => Carbon::now()->addDays(30),
        ]);

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1500.00,
            'status' => 'paid',
            'deadline_date' => Carbon::now()->subDays(30),
        ]);

        $startDate = Carbon::now()->subDays(60);
        $endDate = Carbon::now()->addDays(60);

        $report = $this->annualFeeService->generateReportByDateRange($startDate, $endDate);

        $this->assertArrayHasKey('total_pending', $report);
        $this->assertArrayHasKey('total_paid', $report);
    }

    /** @test */
    public function it_can_send_annual_fee_notifications()
    {
        $patent = PatentTicketFactory::new()->create();

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
            'deadline_date' => Carbon::now()->addDays(15),
        ]);

        $notificationsSent = $this->annualFeeService->sendNotifications();

        $this->assertGreaterThan(0, $notificationsSent);
    }

    /** @test */
    public function it_can_handle_installment_plans()
    {
        $patent = PatentTicketFactory::new()->create();

        $installmentData = [
            'total_amount' => 3000.00,
            'installment_count' => 3,
            'start_date' => Carbon::now()->addDays(30),
        ];

        $installments = $this->annualFeeService->createInstallmentPlan($patent, $installmentData);

        $this->assertCount(3, $installments);
        $this->assertEquals(1000.00, $installments->first()->amount);
    }

    /** @test */
    public function it_can_handle_currency_conversion()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
            'currency' => 'USD',
        ]);

        $convertedAmount = $this->annualFeeService->convertCurrency(1000.00, 'USD', 'EUR', 0.85);

        $this->assertEquals(850.00, $convertedAmount);
    }

    /** @test */
    public function it_can_handle_discount_calculations()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
        ]);

        $discountedAmount = $this->annualFeeService->applyDiscount(1000.00, 0.10); // 10% discount

        $this->assertEquals(900.00, $discountedAmount);
    }

    /** @test */
    public function it_can_handle_penalty_calculations()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
        ]);

        $penaltyAmount = $this->annualFeeService->calculatePenalty(1000.00, 30); // 30 days late

        $this->assertGreaterThan(1000.00, $penaltyAmount);
    }

    /** @test */
    public function it_can_handle_bulk_payment_processing()
    {
        $patent = PatentTicketFactory::new()->create();

        $deadlines = AnnualFeeDeadlineFactory::new()->count(3)->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        $deadlineIds = $deadlines->pluck('id')->toArray();

        $processedCount = $this->annualFeeService->processBulkPayment($deadlineIds, 'Bulk payment processed');

        $this->assertEquals(3, $processedCount);

        foreach ($deadlineIds as $deadlineId) {
            $this->assertEquals('paid', AnnualFeeDeadline::find($deadlineId)->status);
        }
    }

    /** @test */
    public function it_can_handle_annual_fee_reminders()
    {
        $patent = PatentTicketFactory::new()->create();

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
            'deadline_date' => Carbon::now()->addDays(7),
        ]);

        $remindersSent = $this->annualFeeService->sendReminders();

        $this->assertGreaterThan(0, $remindersSent);
    }

    /** @test */
    public function it_can_handle_annual_fee_statistics()
    {
        $patent = PatentTicketFactory::new()->create();

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1000.00,
            'status' => 'pending',
        ]);

        AnnualFeeDeadlineFactory::new()->create([
            'patent_id' => $patent->id,
            'amount' => 1500.00,
            'status' => 'paid',
        ]);

        $statistics = $this->annualFeeService->getStatistics();

        $this->assertArrayHasKey('total_pending', $statistics);
        $this->assertArrayHasKey('total_paid', $statistics);
        $this->assertArrayHasKey('total_overdue', $statistics);
        $this->assertArrayHasKey('average_amount', $statistics);
    }
}
