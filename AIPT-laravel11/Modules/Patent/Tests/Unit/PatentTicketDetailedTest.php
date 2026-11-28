<?php

namespace Modules\Patent\Tests\Unit;

use Modules\Patent\Tests\TestCase;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\Country;
use Modules\Patent\Entities\ServiceType;
use Modules\Patent\Entities\AnnualFeeDeadline;
use Modules\Patent\Entities\ApplicationChange;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Modules\Patent\Database\Factories\CountryFactory;
use Modules\Patent\Database\Factories\ServiceTypeFactory;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PatentTicketDetailedTest extends TestCase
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
    public function it_can_create_patent_ticket_with_all_required_fields()
    {
        $country = CountryFactory::new()->create();
        $serviceType = ServiceTypeFactory::new()->create();

        $patentData = [
            'application_status' => 'Active',
            'service_type_id' => $serviceType->id,
            'client_ref' => 'CLIENT-001',
            'aipt_ref' => 'AIPT-001',
            'application_title' => 'Innovative Patent Application',
            'pct_no' => 'PCT/US2024/001234',
            'pct_date' => Carbon::now()->subDays(30),
            'annual_fees' => 1500.00,
            'next_annual_fee_date' => Carbon::now()->addYear(),
            'annual_fee_year' => 2025,
            'annual_fee_status' => 'pending',
            'total_annual_fees_paid' => 0.00,
            'last_annual_fee_paid_date' => null,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
            'attachment' => 'https://example.com/patent-doc.pdf',
            'added_by' => 1,
        ];

        $patent = PatentTicket::create($patentData);

        $this->assertInstanceOf(PatentTicket::class, $patent);
        $this->assertEquals('Active', $patent->application_status);
        $this->assertEquals('CLIENT-001', $patent->client_ref);
        $this->assertEquals('AIPT-001', $patent->aipt_ref);
        $this->assertEquals(1500.00, $patent->annual_fees);
        $this->assertDatabaseHas('pt_patent_tkts', ['aipt_ref' => 'AIPT-001']);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        PatentTicket::create([
            'application_status' => 'Active',
            // Missing required fields
        ]);
    }

    /** @test */
    public function it_handles_different_application_statuses()
    {
        $statuses = ['Active', 'Pending', 'Approved', 'Rejected', 'Abandoned', 'Granted'];
        
        foreach ($statuses as $status) {
            $patent = PatentTicketFactory::new()->create(['application_status' => $status]);
            $this->assertEquals($status, $patent->application_status);
        }
    }

    /** @test */
    public function it_handles_different_annual_fee_statuses()
    {
        $statuses = ['pending', 'paid', 'overdue', 'waived', 'cancelled'];
        
        foreach ($statuses as $status) {
            $patent = PatentTicketFactory::new()->create(['annual_fee_status' => $status]);
            $this->assertEquals($status, $patent->annual_fee_status);
        }
    }

    /** @test */
    public function it_calculates_annual_fee_balance_correctly()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 2000.00,
            'total_annual_fees_paid' => 500.00,
        ]);

        $expectedBalance = 2000.00 - 500.00;
        $this->assertEquals($expectedBalance, $patent->annual_fees - $patent->total_annual_fees_paid);
    }

    /** @test */
    public function it_handles_null_optional_fields()
    {
        $patent = PatentTicketFactory::new()->create([
            'pct_no' => null,
            'pct_date' => null,
            'next_annual_fee_date' => null,
            'last_annual_fee_paid_date' => null,
            'attachment' => null,
        ]);

        $this->assertNull($patent->pct_no);
        $this->assertNull($patent->pct_date);
        $this->assertNull($patent->next_annual_fee_date);
        $this->assertNull($patent->last_annual_fee_paid_date);
        $this->assertNull($patent->attachment);
    }

    /** @test */
    public function it_has_country_relationship()
    {
        $country = CountryFactory::new()->create(['name' => 'United States', 'code' => 'US']);
        $patent = PatentTicketFactory::new()->create(['country_id' => $country->id]);

        $this->assertInstanceOf(Country::class, $patent->country);
        $this->assertEquals('United States', $patent->country->name);
    }

    /** @test */
    public function it_has_service_type_relationship()
    {
        $serviceType = ServiceTypeFactory::new()->create(['service_name' => 'Patent Filing']);
        $patent = PatentTicketFactory::new()->create(['service_type_id' => $serviceType->id]);

        $this->assertInstanceOf(ServiceType::class, $patent->serviceType);
        $this->assertEquals('Patent Filing', $patent->serviceType->service_name);
    }

    /** @test */
    public function it_has_transactions_relationship()
    {
        $patent = PatentTicketFactory::new()->create();
        
        // Create multiple transactions for this patent
        $patent->transactions()->create([
            'reference_no' => 'TXN-001',
            'transaction_type_id' => 1,
            'amount' => 500.00,
            'currency' => 'USD',
            'amount_usd' => 500.00,
            'created_by' => 1,
        ]);

        $patent->transactions()->create([
            'reference_no' => 'TXN-002',
            'transaction_type_id' => 2,
            'amount' => 300.00,
            'currency' => 'USD',
            'amount_usd' => 300.00,
            'created_by' => 1,
        ]);

        $this->assertCount(2, $patent->transactions);
        $this->assertEquals(800.00, $patent->transactions->sum('amount'));
    }

    /** @test */
    public function it_has_annual_fee_deadlines_relationship()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $deadline = $patent->annualFeeDeadlines()->create([
            'deadline_date' => Carbon::now()->addMonths(6),
            'amount' => 1000.00,
            'status' => 'pending',
            'added_by' => 1,
        ]);

        $this->assertCount(1, $patent->annualFeeDeadlines);
        $this->assertEquals(1000.00, $patent->annualFeeDeadlines->first()->amount);
    }

    /** @test */
    public function it_has_application_changes_relationship()
    {
        $patent = PatentTicketFactory::new()->create();
        
        $change = $patent->applicationChanges()->create([
            'change_type' => 'status_update',
            'old_value' => 'Pending',
            'new_value' => 'Active',
            'description' => 'Application status updated',
            'added_by' => 1,
        ]);

        $this->assertCount(1, $patent->applicationChanges);
        $this->assertEquals('status_update', $patent->applicationChanges->first()->change_type);
    }

    /** @test */
    public function it_can_scope_by_application_status()
    {
        PatentTicketFactory::new()->create(['application_status' => 'Active']);
        PatentTicketFactory::new()->create(['application_status' => 'Pending']);
        PatentTicketFactory::new()->create(['application_status' => 'Active']);

        $activePatents = PatentTicket::where('application_status', 'Active')->get();
        $this->assertCount(2, $activePatents);
    }

    /** @test */
    public function it_can_scope_by_annual_fee_status()
    {
        PatentTicketFactory::new()->create(['annual_fee_status' => 'pending']);
        PatentTicketFactory::new()->create(['annual_fee_status' => 'paid']);
        PatentTicketFactory::new()->create(['annual_fee_status' => 'pending']);

        $pendingFees = PatentTicket::where('annual_fee_status', 'pending')->get();
        $this->assertCount(2, $pendingFees);
    }

    /** @test */
    public function it_can_scope_by_service_type()
    {
        $serviceType1 = ServiceTypeFactory::new()->create();
        $serviceType2 = ServiceTypeFactory::new()->create();

        PatentTicketFactory::new()->create(['service_type_id' => $serviceType1->id]);
        PatentTicketFactory::new()->create(['service_type_id' => $serviceType2->id]);
        PatentTicketFactory::new()->create(['service_type_id' => $serviceType1->id]);

        $patentsByService = PatentTicket::where('service_type_id', $serviceType1->id)->get();
        $this->assertCount(2, $patentsByService);
    }

    /** @test */
    public function it_can_scope_by_date_range()
    {
        $oldPatent = PatentTicketFactory::new()->create(['created_at' => Carbon::now()->subYear()]);
        $recentPatent = PatentTicketFactory::new()->create(['created_at' => Carbon::now()->subDays(30)]);
        $newPatent = PatentTicketFactory::new()->create(['created_at' => Carbon::now()]);

        $recentPatents = PatentTicket::whereBetween('created_at', [
            Carbon::now()->subMonths(2),
            Carbon::now()
        ])->get();

        $this->assertCount(2, $recentPatents);
    }

    /** @test */
    public function it_can_scope_by_annual_fee_amount()
    {
        PatentTicketFactory::new()->create(['annual_fees' => 500.00]);
        PatentTicketFactory::new()->create(['annual_fees' => 1500.00]);
        PatentTicketFactory::new()->create(['annual_fees' => 2500.00]);

        $highValuePatents = PatentTicket::where('annual_fees', '>', 1000.00)->get();
        $this->assertCount(2, $highValuePatents);
    }

    /** @test */
    public function it_can_search_by_application_title()
    {
        PatentTicketFactory::new()->create(['application_title' => 'Mobile Application Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Web Application Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Database System Patent']);

        $mobilePatents = PatentTicket::where('application_title', 'LIKE', '%Mobile%')->get();
        $this->assertCount(1, $mobilePatents);
        $this->assertEquals('Mobile Application Patent', $mobilePatents->first()->application_title);
    }

    /** @test */
    public function it_can_search_by_client_reference()
    {
        PatentTicketFactory::new()->create(['client_ref' => 'CLIENT-ABC-001']);
        PatentTicketFactory::new()->create(['client_ref' => 'CLIENT-XYZ-002']);
        PatentTicketFactory::new()->create(['client_ref' => 'CLIENT-ABC-003']);

        $abcPatents = PatentTicket::where('client_ref', 'LIKE', 'CLIENT-ABC%')->get();
        $this->assertCount(2, $abcPatents);
    }

    /** @test */
    public function it_can_search_by_aipt_reference()
    {
        PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-2024-001']);
        PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-2024-002']);
        PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-2023-001']);

        $currentYearPatents = PatentTicket::where('aipt_ref', 'LIKE', 'AIPT-2024%')->get();
        $this->assertCount(2, $currentYearPatents);
    }

    /** @test */
    public function it_can_filter_overdue_annual_fees()
    {
        $overduePatent = PatentTicketFactory::new()->create([
            'annual_fee_status' => 'overdue',
            'next_annual_fee_date' => Carbon::now()->subDays(30),
        ]);

        $currentPatent = PatentTicketFactory::new()->create([
            'annual_fee_status' => 'pending',
            'next_annual_fee_date' => Carbon::now()->addDays(30),
        ]);

        $overduePatents = PatentTicket::where('annual_fee_status', 'overdue')->get();
        $this->assertCount(1, $overduePatents);
        $this->assertTrue($overduePatents->first()->next_annual_fee_date->isPast());
    }

    /** @test */
    public function it_can_filter_patents_due_soon()
    {
        $dueSoonPatent = PatentTicketFactory::new()->create([
            'next_annual_fee_date' => Carbon::now()->addDays(15),
        ]);

        $notDuePatent = PatentTicketFactory::new()->create([
            'next_annual_fee_date' => Carbon::now()->addMonths(3),
        ]);

        $dueSoonPatents = PatentTicket::whereBetween('next_annual_fee_date', [
            Carbon::now(),
            Carbon::now()->addDays(30)
        ])->get();

        $this->assertCount(1, $dueSoonPatents);
    }

    /** @test */
    public function it_can_calculate_total_annual_fees_by_status()
    {
        PatentTicketFactory::new()->create([
            'annual_fee_status' => 'pending',
            'annual_fees' => 1000.00,
        ]);
        PatentTicketFactory::new()->create([
            'annual_fee_status' => 'pending',
            'annual_fees' => 1500.00,
        ]);
        PatentTicketFactory::new()->create([
            'annual_fee_status' => 'paid',
            'annual_fees' => 2000.00,
        ]);

        $pendingTotal = PatentTicket::where('annual_fee_status', 'pending')->sum('annual_fees');
        $this->assertEquals(2500.00, $pendingTotal);
    }

    /** @test */
    public function it_can_get_patents_by_associate()
    {
        PatentTicketFactory::new()->create(['associate_id' => 1]);
        PatentTicketFactory::new()->create(['associate_id' => 2]);
        PatentTicketFactory::new()->create(['associate_id' => 1]);

        $associate1Patents = PatentTicket::where('associate_id', 1)->get();
        $this->assertCount(2, $associate1Patents);
    }

    /** @test */
    public function it_can_get_patents_by_procedure()
    {
        PatentTicketFactory::new()->create(['procedure_id' => 1]);
        PatentTicketFactory::new()->create(['procedure_id' => 2]);
        PatentTicketFactory::new()->create(['procedure_id' => 1]);

        $procedure1Patents = PatentTicket::where('procedure_id', 1)->get();
        $this->assertCount(2, $procedure1Patents);
    }

    /** @test */
    public function it_can_get_patents_by_method()
    {
        PatentTicketFactory::new()->create(['methode_id' => 1]);
        PatentTicketFactory::new()->create(['methode_id' => 2]);
        PatentTicketFactory::new()->create(['methode_id' => 1]);

        $method1Patents = PatentTicket::where('methode_id', 1)->get();
        $this->assertCount(2, $method1Patents);
    }

    /** @test */
    public function it_can_handle_pct_application_data()
    {
        $pctData = [
            'pct_no' => 'PCT/US2024/123456',
            'pct_date' => Carbon::parse('2024-01-15'),
        ];

        $patent = PatentTicketFactory::new()->create($pctData);

        $this->assertEquals('PCT/US2024/123456', $patent->pct_no);
        $this->assertInstanceOf(Carbon::class, $patent->pct_date);
        $this->assertEquals('2024-01-15', $patent->pct_date->format('Y-m-d'));
    }

    /** @test */
    public function it_can_handle_annual_fee_payment_tracking()
    {
        $patent = PatentTicketFactory::new()->create([
            'annual_fees' => 2000.00,
            'total_annual_fees_paid' => 0.00,
            'last_annual_fee_paid_date' => null,
        ]);

        // Simulate payment
        $patent->update([
            'total_annual_fees_paid' => 500.00,
            'last_annual_fee_paid_date' => Carbon::now(),
        ]);

        $this->assertEquals(500.00, $patent->total_annual_fees_paid);
        $this->assertNotNull($patent->last_annual_fee_paid_date);
        $this->assertEquals(1500.00, $patent->annual_fees - $patent->total_annual_fees_paid);
    }

    /** @test */
    public function it_can_handle_attachment_management()
    {
        $attachmentUrl = 'https://example.com/patent-documents/patent-001.pdf';
        
        $patent = PatentTicketFactory::new()->create([
            'attachment' => $attachmentUrl,
        ]);

        $this->assertEquals($attachmentUrl, $patent->attachment);
        $this->assertTrue(filter_var($patent->attachment, FILTER_VALIDATE_URL) !== false);
    }

    /** @test */
    public function it_can_handle_different_annual_fee_years()
    {
        $years = [2023, 2024, 2025, 2026];
        
        foreach ($years as $year) {
            $patent = PatentTicketFactory::new()->create(['annual_fee_year' => $year]);
            $this->assertEquals($year, $patent->annual_fee_year);
        }
    }

    /** @test */
    public function it_can_handle_soft_deletes_if_implemented()
    {
        $patent = PatentTicketFactory::new()->create();
        $patentId = $patent->id;

        // Check if soft deletes are implemented
        if (in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses(PatentTicket::class))) {
            $patent->delete();
            $this->assertSoftDeleted('pt_patent_tkts', ['id' => $patentId]);
        } else {
            $this->markTestSkipped('Soft deletes not implemented for PatentTicket model');
        }
    }

    /** @test */
    public function it_can_handle_bulk_operations()
    {
        $patentsData = [];
        for ($i = 1; $i <= 10; $i++) {
            $patentsData[] = [
                'application_status' => 'Active',
                'service_type_id' => 1,
                'client_ref' => "CLIENT-BULK-{$i}",
                'aipt_ref' => "AIPT-BULK-{$i}",
                'application_title' => "Bulk Patent {$i}",
                'annual_fees' => 1000.00 + ($i * 100),
                'annual_fee_year' => 2025,
                'annual_fee_status' => 'pending',
                'total_annual_fees_paid' => 0.00,
                'associate_id' => 1,
                'procedure_id' => 1,
                'methode_id' => 1,
                'added_by' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        PatentTicket::insert($patentsData);

        $bulkPatents = PatentTicket::where('aipt_ref', 'LIKE', 'AIPT-BULK%')->get();
        $this->assertCount(10, $bulkPatents);
    }

    /** @test */
    public function it_can_handle_relationship_loading()
    {
        $country = CountryFactory::new()->create();
        $serviceType = ServiceTypeFactory::new()->create();
        
        $patent = PatentTicketFactory::new()->create([
            'country_id' => $country->id,
            'service_type_id' => $serviceType->id,
        ]);

        // Test eager loading
        $patentWithRelations = PatentTicket::with(['country', 'serviceType'])
            ->where('id', $patent->id)
            ->first();

        $this->assertTrue($patentWithRelations->relationLoaded('country'));
        $this->assertTrue($patentWithRelations->relationLoaded('serviceType'));
        $this->assertEquals($country->name, $patentWithRelations->country->name);
        $this->assertEquals($serviceType->service_name, $patentWithRelations->serviceType->service_name);
    }
}
