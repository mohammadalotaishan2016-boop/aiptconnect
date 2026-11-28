<?php

namespace Modules\Patent\Tests\Unit;

use Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Database\Factories\AnnualFeeDeadlineFactory;
use Carbon\Carbon;

class AnnualFeeDeadlineTest extends TestCase
{
    // use RefreshDatabase; // Not needed - handled by TestCase

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'Modules/Patent/Database/Migrations']);
    }

    /** @test */
    public function it_can_create_an_annual_fee_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();

        $this->assertInstanceOf(AnnualFeeDeadline::class, $deadline);
        $this->assertDatabaseHas('pt_annual_fee_deadlines', [
            'id' => $deadline->id,
            'patent_id' => $deadline->patent_id,
        ]);
    }

    /** @test */
    public function it_can_create_a_pending_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->pending()->create();

        $this->assertEquals('pending', $deadline->status);
        $this->assertEquals('pending', $deadline->client_confirmation_status);
        $this->assertNull($deadline->paid_date);
        $this->assertNull($deadline->paid_amount);
    }

    /** @test */
    public function it_can_create_a_paid_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->paid()->create();

        $this->assertEquals('paid', $deadline->status);
        $this->assertEquals('confirmed', $deadline->client_confirmation_status);
        $this->assertNotNull($deadline->paid_date);
        $this->assertNotNull($deadline->paid_amount);
    }

    /** @test */
    public function it_can_create_an_overdue_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->overdue()->create();

        $this->assertEquals('overdue', $deadline->status);
        $this->assertTrue($deadline->due_date->isPast());
        $this->assertGreaterThan(0, $deadline->late_fees);
    }

    /** @test */
    public function it_can_create_a_waived_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->waived()->create();

        $this->assertEquals('waived', $deadline->status);
        $this->assertEquals('rejected', $deadline->client_confirmation_status);
        $this->assertNull($deadline->paid_date);
        $this->assertNull($deadline->paid_amount);
    }

    /** @test */
    public function it_can_create_a_deadline_needing_confirmation()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->needsConfirmation()->create();

        $this->assertEquals('pending', $deadline->status);
        $this->assertEquals('pending', $deadline->client_confirmation_status);
        $this->assertTrue($deadline->due_date->isFuture());
        $this->assertLessThanOrEqual(30, (int) $deadline->due_date->diffInDays(now(), true));
    }

    /** @test */
    public function it_can_create_a_deadline_with_late_fees()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->withLateFees()->create();

        $this->assertGreaterThan(0, $deadline->late_fees);
        $this->assertTrue($deadline->due_date->isPast());
        $this->assertEquals(
            $deadline->fee_amount + $deadline->late_fees,
            $deadline->total_amount_due
        );
    }

    /** @test */
    public function it_can_create_a_high_priority_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->highPriority()->create();

        $this->assertEquals('pending', $deadline->status);
        $this->assertTrue($deadline->due_date->isFuture());
        $this->assertLessThanOrEqual(7, (int) $deadline->due_date->diffInDays(now(), true));
    }

    /** @test */
    public function it_can_create_a_critical_deadline()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->critical()->create();

        $this->assertEquals('overdue', $deadline->status);
        $this->assertEquals('rejected', $deadline->client_confirmation_status);
        $this->assertTrue($deadline->due_date->isPast());
    }

    /** @test */
    public function it_casts_date_fields_correctly()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => '2024-06-15',
            'paid_date' => '2024-01-15',
        ]);

        $this->assertInstanceOf(Carbon::class, $deadline->due_date);
        $this->assertInstanceOf(Carbon::class, $deadline->paid_date);
        $this->assertEquals('2024-06-15', $deadline->due_date->format('Y-m-d'));
        $this->assertEquals('2024-01-15', $deadline->paid_date->format('Y-m-d'));
    }

    /** @test */
    public function it_casts_decimal_fields_correctly()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => 1500.50,
            'paid_amount' => 1500.50,
            'late_fees' => 150.00,
            'total_amount_due' => 1650.50,
        ]);

        $this->assertEquals(1500.50, $deadline->fee_amount);
        $this->assertEquals(1500.50, $deadline->paid_amount);
        $this->assertEquals(150.00, $deadline->late_fees);
        $this->assertEquals(1650.50, $deadline->total_amount_due);
    }

    /** @test */
    public function it_casts_integer_fields_correctly()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'fee_year' => 5,
            'reminder_sent_count' => 3,
        ]);

        $this->assertIsInt($deadline->fee_year);
        $this->assertIsInt($deadline->reminder_sent_count);
        $this->assertEquals(5, $deadline->fee_year);
        $this->assertEquals(3, $deadline->reminder_sent_count);
    }

    /** @test */
    public function it_casts_boolean_fields_correctly()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();

        $this->assertIsBool($deadline->is_system_change ?? false);
    }

    /** @test */
    public function it_has_patent_relationship()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        $this->assertTrue(method_exists($deadline, 'patent'));
    }

    /** @test */
    public function it_has_country_relationship()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        $this->assertTrue(method_exists($deadline, 'country'));
    }

    /** @test */
    public function it_has_payments_relationship()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        $this->assertTrue(method_exists($deadline, 'payments'));
    }

    /** @test */
    public function it_has_notifications_relationship()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        $this->assertTrue(method_exists($deadline, 'notifications'));
    }

    /** @test */
    public function it_has_waivers_relationship()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        $this->assertTrue(method_exists($deadline, 'waivers'));
    }

    /** @test */
    public function it_has_installments_relationship()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create();
        
        $this->assertTrue(method_exists($deadline, 'installments'));
    }

    /** @test */
    public function it_detects_overdue_deadlines()
    {
        $overdueDeadline = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'overdue',
        ]);

        $pendingOverdueDeadline = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'pending',
            'due_date' => Carbon::now()->subDays(5),
        ]);

        $paidDeadline = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'paid',
            'due_date' => Carbon::now()->subDays(5),
        ]);

        $this->assertTrue($overdueDeadline->isOverdue());
        $this->assertTrue($pendingOverdueDeadline->isOverdue());
        $this->assertFalse($paidDeadline->isOverdue());
    }

    /** @test */
    public function it_calculates_days_overdue_correctly()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'overdue',
            'due_date' => Carbon::now()->subDays(10),
        ]);

        $this->assertEquals(10, $deadline->days_overdue);
    }

    /** @test */
    public function it_returns_zero_days_overdue_for_non_overdue_deadlines()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'status' => 'paid',
            'due_date' => Carbon::now()->subDays(10),
        ]);

        $this->assertEquals(0, $deadline->days_overdue);
    }

    /** @test */
    public function it_returns_correct_status_color()
    {
        $statusColors = [
            'pending' => 'warning',
            'paid' => 'success',
            'overdue' => 'danger',
            'waived' => 'secondary',
        ];

        foreach ($statusColors as $status => $expectedColor) {
            $deadline = AnnualFeeDeadlineFactory::new()->create(['status' => $status]);
            $this->assertEquals($expectedColor, $deadline->status_color);
        }
    }

    /** @test */
    public function it_returns_correct_client_confirmation_color()
    {
        $confirmationColors = [
            'pending' => 'warning',
            'confirmed' => 'success',
            'rejected' => 'danger',
            'under_review' => 'info',
        ];

        foreach ($confirmationColors as $status => $expectedColor) {
            $deadline = AnnualFeeDeadlineFactory::new()->create([
                'client_confirmation_status' => $status
            ]);
            $this->assertEquals($expectedColor, $deadline->client_confirmation_color);
        }
    }

    /** @test */
    public function it_detects_deadlines_needing_client_confirmation()
    {
        $needsConfirmation = AnnualFeeDeadlineFactory::new()->create([
            'client_confirmation_status' => 'pending',
            'status' => 'pending',
            'due_date' => Carbon::now()->addDays(15),
        ]);

        $notNeedingConfirmation = AnnualFeeDeadlineFactory::new()->create([
            'client_confirmation_status' => 'confirmed',
            'status' => 'pending',
            'due_date' => Carbon::now()->addDays(15),
        ]);

        $this->assertTrue($needsConfirmation->needsClientConfirmation());
        $this->assertFalse($notNeedingConfirmation->needsClientConfirmation());
    }

    /** @test */
    public function it_detects_when_reminder_should_be_sent()
    {
        $reminderDays = [30, 15, 7, 3, 1];
        
        foreach ($reminderDays as $days) {
            $deadline = AnnualFeeDeadlineFactory::new()->create([
                'due_date' => Carbon::now()->addDays((int) $days),
                'reminder_sent_count' => 0,
            ]);

            $this->assertTrue($deadline->shouldSendReminder());
        }
    }

    /** @test */
    public function it_does_not_send_reminder_when_already_sent_maximum()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => Carbon::now()->addDays(7),
            'reminder_sent_count' => 5, // Maximum reminders
        ]);

        $this->assertFalse($deadline->shouldSendReminder());
    }

    /** @test */
    public function it_calculates_late_fees_correctly()
    {
        $baseAmount = 1000.00;

        // Test 10% for first 30 days
        $deadline1 = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => $baseAmount,
            'due_date' => Carbon::now()->subDays(15),
        ]);
        $this->assertEquals(100.00, $deadline1->calculateLateFees());

        // Test 25% for 31-90 days
        $deadline2 = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => $baseAmount,
            'due_date' => Carbon::now()->subDays(60),
        ]);
        $this->assertEquals(250.00, $deadline2->calculateLateFees());

        // Test 50% for 91-180 days
        $deadline3 = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => $baseAmount,
            'due_date' => Carbon::now()->subDays(120),
        ]);
        $this->assertEquals(500.00, $deadline3->calculateLateFees());

        // Test 100% for over 180 days
        $deadline4 = AnnualFeeDeadlineFactory::new()->create([
            'fee_amount' => $baseAmount,
            'due_date' => Carbon::now()->subDays(200),
        ]);
        $this->assertEquals(1000.00, $deadline4->calculateLateFees());
    }

    /** @test */
    public function it_returns_zero_late_fees_for_non_overdue_deadlines()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => Carbon::now()->addDays(10),
        ]);

        $this->assertEquals(0.00, $deadline->calculateLateFees());
    }

    /** @test */
    public function it_returns_correct_next_action()
    {
        $paidDeadline = AnnualFeeDeadlineFactory::new()->create(['status' => 'paid']);
        $this->assertEquals('Completed', $paidDeadline->next_action);

        $waivedDeadline = AnnualFeeDeadlineFactory::new()->create(['status' => 'waived']);
        $this->assertEquals('Waived', $waivedDeadline->next_action);

        $pendingConfirmationDeadline = AnnualFeeDeadlineFactory::new()->create([
            'client_confirmation_status' => 'pending',
        ]);
        $this->assertEquals('Awaiting Client Confirmation', $pendingConfirmationDeadline->next_action);

        $overdueDeadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => Carbon::now()->subDays(10),
        ]);
        $this->assertEquals('Urgent: Overdue Payment Required', $overdueDeadline->next_action);
    }

    /** @test */
    public function it_returns_correct_priority()
    {
        $paidDeadline = AnnualFeeDeadlineFactory::new()->create(['status' => 'paid']);
        $this->assertEquals('low', $paidDeadline->priority);

        $waivedDeadline = AnnualFeeDeadlineFactory::new()->create(['status' => 'waived']);
        $this->assertEquals('low', $waivedDeadline->priority);

        $overdueDeadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => Carbon::now()->subDays(10),
        ]);
        $this->assertEquals('critical', $overdueDeadline->priority);

        $rejectedConfirmationDeadline = AnnualFeeDeadlineFactory::new()->create([
            'client_confirmation_status' => 'rejected',
        ]);
        $this->assertEquals('high', $rejectedConfirmationDeadline->priority);

        $urgentDeadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => Carbon::now()->addDays(3),
        ]);
        $this->assertEquals('high', $urgentDeadline->priority);

        $mediumPriorityDeadline = AnnualFeeDeadlineFactory::new()->create([
            'due_date' => Carbon::now()->addDays(15),
        ]);
        $this->assertEquals('medium', $mediumPriorityDeadline->priority);
    }

    /** @test */
    public function it_detects_when_installments_can_be_created()
    {
        $eligibleDeadline = AnnualFeeDeadlineFactory::new()->create([
            'total_amount_due' => 1500.00,
            'status' => 'pending',
            'due_date' => Carbon::now()->addDays(30),
        ]);

        $ineligibleDeadline = AnnualFeeDeadlineFactory::new()->create([
            'total_amount_due' => 500.00,
            'status' => 'pending',
            'due_date' => Carbon::now()->addDays(30),
        ]);

        $this->assertTrue($eligibleDeadline->canHaveInstallments());
        $this->assertFalse($ineligibleDeadline->canHaveInstallments());
    }

    /** @test */
    public function it_generates_recommended_installments()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'total_amount_due' => 3000.00,
            'due_date' => Carbon::now()->addDays(120),
        ]);

        $installments = $deadline->getRecommendedInstallments();

        $this->assertCount(3, $installments);
        $this->assertEquals(1, $installments[0]['number']);
        $this->assertEquals(1200.00, $installments[0]['amount']); // 40%
        $this->assertEquals(2, $installments[1]['number']);
        $this->assertEquals(900.00, $installments[1]['amount']); // 30%
        $this->assertEquals(3, $installments[2]['number']);
        $this->assertEquals(900.00, $installments[2]['amount']); // 30%
    }

    /** @test */
    public function it_returns_empty_installments_for_ineligible_deadlines()
    {
        $deadline = AnnualFeeDeadlineFactory::new()->create([
            'total_amount_due' => 500.00,
        ]);

        $installments = $deadline->getRecommendedInstallments();

        $this->assertEmpty($installments);
    }
}
