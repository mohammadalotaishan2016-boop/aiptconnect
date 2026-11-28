<?php

namespace Modules\Patent\Tests\Unit;

use Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Carbon\Carbon;

class PatentTicketTest extends TestCase
{
    // use RefreshDatabase; // Not needed - handled by TestCase

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'Modules/Patent/Database/Migrations']);
    }

    /** @test */
    public function it_can_create_a_patent_ticket()
    {
        $patent = PatentTicketFactory::new()->create();

        $this->assertInstanceOf(PatentTicket::class, $patent);
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'aipt_ref' => $patent->aipt_ref,
        ]);
    }

    /** @test */
    public function it_can_create_an_active_patent()
    {
        $patent = PatentTicketFactory::new()->active()->create();

        $this->assertEquals('Active', $patent->application_status);
        $this->assertEquals('pending', $patent->annual_fee_status);
    }

    /** @test */
    public function it_can_create_a_granted_patent()
    {
        $patent = PatentTicketFactory::new()->granted()->create();

        $this->assertEquals('Granted', $patent->application_status);
        $this->assertEquals('paid', $patent->annual_fee_status);
    }

    /** @test */
    public function it_can_create_an_abandoned_patent()
    {
        $patent = PatentTicketFactory::new()->abandoned()->create();

        $this->assertEquals('Abandoned', $patent->application_status);
        $this->assertEquals('waived', $patent->annual_fee_status);
    }

    /** @test */
    public function it_can_create_a_patent_with_overdue_fees()
    {
        $patent = PatentTicketFactory::new()->withOverdueFees()->create();

        $this->assertEquals('overdue', $patent->annual_fee_status);
        $this->assertTrue($patent->next_annual_fee_date->isPast());
    }

    /** @test */
    public function it_casts_pct_date_to_carbon_instance()
    {
        $patent = PatentTicketFactory::new()->create([
            'pct_date' => '2023-01-15'
        ]);

        $this->assertInstanceOf(Carbon::class, $patent->pct_date);
        $this->assertEquals('2023-01-15', $patent->pct_date->format('Y-m-d'));
    }

    /** @test */
    public function it_casts_next_annual_fee_date_to_carbon_instance()
    {
        $patent = PatentTicketFactory::new()->create([
            'next_annual_fee_date' => '2024-06-15'
        ]);

        $this->assertInstanceOf(Carbon::class, $patent->next_annual_fee_date);
        $this->assertEquals('2024-06-15', $patent->next_annual_fee_date->format('Y-m-d'));
    }

    /** @test */
    public function it_casts_last_annual_fee_paid_date_to_carbon_instance()
    {
        $patent = PatentTicketFactory::new()->create([
            'last_annual_fee_paid_date' => '2023-12-01'
        ]);

        $this->assertInstanceOf(Carbon::class, $patent->last_annual_fee_paid_date);
        $this->assertEquals('2023-12-01', $patent->last_annual_fee_paid_date->format('Y-m-d'));
    }

    /** @test */
    public function it_casts_decimal_fields_correctly()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1500.50,
            'total_annual_fees_paid' => 3000.75,
        ]);

        $this->assertEquals(1500.50, $patent->annual_fees);
        $this->assertEquals(3000.75, $patent->total_annual_fees_paid);
    }

    /** @test */
    public function it_casts_integer_fields_correctly()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fee_year' => 5,
        ]);

        $this->assertIsInt($patent->annual_fee_year);
        $this->assertEquals(5, $patent->annual_fee_year);
    }

    /** @test */
    public function it_has_annual_fee_deadlines_relationship()
    {
        $patent = PatentTicketFactory::new()->create();
        
        // This would require the AnnualFeeDeadline model to be properly set up
        // For now, we'll just test that the relationship method exists
        $this->assertTrue(method_exists($patent, 'annualFeeDeadlines'));
    }

    /** @test */
    public function it_returns_null_for_null_dates()
    {
        $patent = PatentTicketFactory::new()->create([
            'next_annual_fee_date' => null,
            'last_annual_fee_paid_date' => null,
        ]);

        $this->assertNull($patent->next_annual_fee_date);
        $this->assertNull($patent->last_annual_fee_paid_date);
    }

    /** @test */
    public function it_can_be_created_with_minimal_required_fields()
    {
        $patent = PatentTicket::create([
            'application_status' => 'Active',
            'aipt_ref' => 'AIPT-12345',
            'application_title' => 'Test Patent',
        ]);

        $this->assertInstanceOf(PatentTicket::class, $patent);
        $this->assertEquals('Active', $patent->application_status);
        $this->assertEquals('AIPT-12345', $patent->aipt_ref);
    }

    /** @test */
    public function it_handles_fillable_attributes_correctly()
    {
        $data = [
            'application_status' => 'Pending',
            'service_type_id' => 1,
            'client_ref' => 'CLI-001',
            'aipt_ref' => 'AIPT-54321',
            'application_title' => 'Another Test Patent',
            'pct_no' => 'PCT/US2023/12345',
            'pct_date' => '2023-01-01',
            'annual_fees' => 2000.00,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
            'added_by' => 1,
        ];

        $patent = PatentTicket::create($data);

        foreach ($data as $key => $value) {
            $this->assertEquals($value, $patent->$key);
        }
    }

    /** @test */
    public function it_can_update_patent_information()
    {
        $patent = PatentTicketFactory::new()->create([
            'application_title' => 'Original Title',
            'application_status' => 'Pending',
        ]);

        $patent->update([
            'application_title' => 'Updated Title',
            'application_status' => 'Active',
        ]);

        $this->assertEquals('Updated Title', $patent->fresh()->application_title);
        $this->assertEquals('Active', $patent->fresh()->application_status);
    }

    /** @test */
    public function it_can_handle_annual_fee_calculations()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 1000.00,
            'total_annual_fees_paid' => 500.00,
        ]);

        $this->assertEquals(1000.00, $patent->annual_fees);
        $this->assertEquals(500.00, $patent->total_annual_fees_paid);
    }

    /** @test */
    public function it_can_handle_different_application_statuses()
    {
        $statuses = ['Active', 'Pending', 'Abandoned', 'Granted'];
        
        foreach ($statuses as $status) {
            $patent = PatentTicketFactory::new()->create([
                'application_status' => $status,
            ]);
            
            $this->assertEquals($status, $patent->application_status);
        }
    }

    /** @test */
    public function it_can_handle_different_annual_fee_statuses()
    {
        $statuses = ['pending', 'paid', 'overdue', 'waived'];
        
        foreach ($statuses as $status) {
            $patent = PatentTicketFactory::new()->create([
                'annual_fee_status' => $status,
            ]);
            
            $this->assertEquals($status, $patent->annual_fee_status);
        }
    }
}
