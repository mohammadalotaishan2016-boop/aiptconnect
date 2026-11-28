<?php

namespace Modules\Patent\Tests\Unit;

use Modules\Patent\Tests\TestCase;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AnnualFeeDeadlineDetailedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Force testing database configuration
        config(['database.default' => 'testing']);
        config(['database.connections.testing.database' => 'aipt_testing']);
    }

    /** @test */
    public function it_can_create_annual_fee_deadline_with_all_required_fields()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadlineData = [
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1500.00,
            'status' => 'pending',
            'description' => 'Annual maintenance fee for 2025',
            'added_by' => 1,
        ];

        $deadline = AnnualFeeDeadline::create($deadlineData);

        $this->assertInstanceOf(AnnualFeeDeadline::class, $deadline);
        $this->assertEquals($patent->id, $deadline->patent_id);
        $this->assertEquals(1500.00, $deadline->amount);
        $this->assertEquals('pending', $deadline->status);
        $this->assertDatabaseHas('pt_annual_fee_deadlines', ['patent_id' => $patent->id]);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        AnnualFeeDeadline::create([
            'amount' => 1500.00,
            // Missing required fields
        ]);
    }

    /** @test */
    public function it_handles_different_deadline_statuses()
    {
        $patent = PatentTicketFactory::new()->create();
        $statuses = ['pending', 'paid', 'overdue', 'cancelled', 'waived'];
        
        foreach ($statuses as $status) {
            $deadline = AnnualFeeDeadline::create([
                'patent_id' => $patent->id,
                'deadline_date' => Carbon::now()->addMonths(6),
                'amount' => 1000.00,
                'status' => $status,
                'added_by' => 1,
            ]);
            $this->assertEquals($status, $deadline->status);
        }
    }

    /** @test */
    public function it_handles_different_amount_values()
    {
        $patent = PatentTicketFactory::new()->create();
        $amounts = [100.00, 500.00, 1000.00, 2500.00, 5000.00];
        
        foreach ($amounts as $amount) {
            $deadline = AnnualFeeDeadline::create([
                'patent_id' => $patent->id,
                'deadline_date' => Carbon::now()->addMonths(6),
                'amount' => $amount,
                'status' => 'pending',
                'added_by' => 1,
            ]);
            $this->assertEquals($amount, $deadline->amount);
        }
    }

    /** @test */
    public function it_handles_null_optional_fields()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'description' => null,
            'paid_date' => null,
            'added_by' => 1,
        ]);

        $this->assertNull($deadline->description);
        $this->assertNull($deadline->paid_date);
    }

    /** @test */
    public function it_has_patent_relationship()
    {
        $patent = PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-001']);
        
        $deadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $this->assertInstanceOf(PatentTicket::class, $deadline->patent);
        $this->assertEquals('AIPT-001', $deadline->patent->aipt_ref);
    }

    /** @test */
    public function it_can_scope_by_status()
    {
        $patent = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(12),
            'amount' => 1000.00,
            'status' => 'paid',
            'added_by' => 1,
        ]);

        $pendingDeadlines = AnnualFeeDeadline::where('status', 'pending')->get();
        $this->assertCount(1, $pendingDeadlines);
    }

    /** @test */
    public function it_can_scope_by_deadline_date_range()
    {
        $patent = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addDays(30),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $upcomingDeadlines = AnnualFeeDeadline::whereBetween('deadline_date', [
            Carbon::now(),
            Carbon::now()->addDays(60)
        ])->get();

        $this->assertCount(1, $upcomingDeadlines);
    }

    /** @test */
    public function it_can_scope_by_amount_range()
    {
        $patent = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 500.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(12),
            'amount' => 2000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $highValueDeadlines = AnnualFeeDeadline::where('amount', '>', 1000.00)->get();
        $this->assertCount(1, $highValueDeadlines);
    }

    /** @test */
    public function it_can_identify_overdue_deadlines()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $overdueDeadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->subDays(30),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        $currentDeadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addDays(30),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $overdueDeadlines = AnnualFeeDeadline::where('deadline_date', '<', Carbon::now())
            ->where('status', 'pending')
            ->get();

        $this->assertCount(1, $overdueDeadlines);
        $this->assertTrue($overdueDeadlines->first()->deadline_date->isPast());
    }

    /** @test */
    public function it_can_identify_deadlines_due_soon()
    {
        $patent = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addDays(15),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(3),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $dueSoonDeadlines = AnnualFeeDeadline::whereBetween('deadline_date', [
            Carbon::now(),
            Carbon::now()->addDays(30)
        ])->where('status', 'pending')->get();

        $this->assertCount(1, $dueSoonDeadlines);
    }

    /** @test */
    public function it_can_calculate_total_amount_by_status()
    {
        $patent = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(12),
            'amount' => 1500.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(18),
            'amount' => 2000.00,
            'status' => 'paid',
            'added_by' => 1,
        ]);

        $pendingTotal = AnnualFeeDeadline::where('status', 'pending')->sum('amount');
        $this->assertEquals(2500.00, $pendingTotal);
    }

    /** @test */
    public function it_can_handle_payment_tracking()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        // Simulate payment
        $deadline->update([
            'status' => 'paid',
            'paid_date' => Carbon::now(),
            'description' => 'Payment received via bank transfer',
        ]);

        $this->assertEquals('paid', $deadline->status);
        $this->assertNotNull($deadline->paid_date);
        $this->assertEquals('Payment received via bank transfer', $deadline->description);
    }

    /** @test */
    public function it_can_handle_deadline_cancellation()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        // Cancel deadline
        $deadline->update([
            'status' => 'cancelled',
            'description' => 'Deadline cancelled due to patent abandonment',
        ]);

        $this->assertEquals('cancelled', $deadline->status);
        $this->assertEquals('Deadline cancelled due to patent abandonment', $deadline->description);
    }

    /** @test */
    public function it_can_handle_deadline_waiving()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        // Waive deadline
        $deadline->update([
            'status' => 'waived',
            'description' => 'Fee waived due to small entity status',
        ]);

        $this->assertEquals('waived', $deadline->status);
        $this->assertEquals('Fee waived due to small entity status', $deadline->description);
    }

    /** @test */
    public function it_can_get_deadlines_by_patent()
    {
        $patent1 = PatentTicketFactory::new()->create();
        $patent2 = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent1->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent1->id,
            'deadline_date' => Carbon::now()->addMonths(12),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent2->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1500.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $patent1Deadlines = AnnualFeeDeadline::where('patent_id', $patent1->id)->get();
        $this->assertCount(2, $patent1Deadlines);
    }

    /** @test */
    public function it_can_handle_multiple_deadlines_for_same_patent()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadlines = [
            [
                'deadline_date' => Carbon::now()->addMonths(6),
                'amount' => 1000.00,
                'status' => 'pending',
            ],
            [
                'deadline_date' => Carbon::now()->addMonths(12),
                'amount' => 1000.00,
                'status' => 'pending',
            ],
            [
                'deadline_date' => Carbon::now()->addMonths(18),
                'amount' => 1000.00,
                'status' => 'pending',
            ],
        ];

        foreach ($deadlines as $deadlineData) {
            AnnualFeeDeadline::create(array_merge($deadlineData, [
                'patent_id' => $patent->id,
                'added_by' => 1,
            ]));
        }

        $patentDeadlines = AnnualFeeDeadline::where('patent_id', $patent->id)
            ->orderBy('deadline_date')
            ->get();

        $this->assertCount(3, $patentDeadlines);
        $this->assertTrue($patentDeadlines->first()->deadline_date->lt($patentDeadlines->last()->deadline_date));
    }

    /** @test */
    public function it_can_handle_deadline_date_calculations()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::parse('2025-06-15'),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $this->assertInstanceOf(Carbon::class, $deadline->deadline_date);
        $this->assertEquals('2025-06-15', $deadline->deadline_date->format('Y-m-d'));
        $this->assertTrue($deadline->deadline_date->isFuture());
    }

    /** @test */
    public function it_can_handle_deadline_notifications()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadline = AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addDays(30),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        // Check if deadline is approaching (within 30 days)
        $isApproaching = (int) $deadline->deadline_date->diffInDays(Carbon::now(), true) <= 30;
        $this->assertTrue($isApproaching);
    }

    /** @test */
    public function it_can_handle_bulk_deadline_creation()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadlinesData = [];
        for ($i = 1; $i <= 5; $i++) {
            $deadlinesData[] = [
                'patent_id' => $patent->id,
                'deadline_date' => Carbon::now()->addMonths((int) ($i * 6)),
                'amount' => 1000.00 + ($i * 100),
                'status' => 'pending',
                'added_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        AnnualFeeDeadline::insert($deadlinesData);

        $patentDeadlines = AnnualFeeDeadline::where('patent_id', $patent->id)->get();
        $this->assertCount(5, $patentDeadlines);
    }

    /** @test */
    public function it_can_handle_deadline_search()
    {
        $patent = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'description' => 'Annual maintenance fee for 2025',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(12),
            'amount' => 1000.00,
            'status' => 'pending',
            'description' => 'Renewal fee for 2026',
            'added_by' => 1,
        ]);

        $maintenanceDeadlines = AnnualFeeDeadline::where('description', 'LIKE', '%maintenance%')->get();
        $this->assertCount(1, $maintenanceDeadlines);
    }

    /** @test */
    public function it_can_handle_deadline_statistics()
    {
        $patent = PatentTicketFactory::new()->create();
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->addMonths(12),
            'amount' => 1500.00,
            'status' => 'paid',
            'added_by' => 1,
        ]);
        
        AnnualFeeDeadline::create([
            'patent_id' => $patent->id,
            'deadline_date' => Carbon::now()->subDays(30),
            'amount' => 2000.00,
            'status' => 'overdue',
            'added_by' => 1,
        ]);

        $totalAmount = AnnualFeeDeadline::sum('amount');
        $averageAmount = AnnualFeeDeadline::avg('amount');
        $maxAmount = AnnualFeeDeadline::max('amount');

        $this->assertEquals(4500.00, $totalAmount);
        $this->assertEquals(1500.00, $averageAmount);
        $this->assertEquals(2000.00, $maxAmount);
    }
}
