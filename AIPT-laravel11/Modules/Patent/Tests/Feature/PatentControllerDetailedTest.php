<?php

namespace Modules\Patent\Tests\Feature;

use Modules\Patent\Tests\TestCase;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\Country;
use Modules\Patent\Entities\ServiceType;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use Modules\Patent\Database\Factories\CountryFactory;
use Modules\Patent\Database\Factories\ServiceTypeFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class PatentControllerDetailedTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Force testing database configuration
        config(['database.default' => 'testing']);
        config(['database.connections.testing.database' => 'aipt_testing']);
    }

    /** @test */
    public function it_can_display_patent_index_page()
    {
        $response = $this->get(route('patent.index'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::patents.index');
        $response->assertSee('Patent Management');
    }

    /** @test */
    public function it_can_display_patent_create_form()
    {
        $response = $this->get(route('patent.create'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::patents.create');
        $response->assertSee('Create New Patent');
    }

    /** @test */
    public function it_can_store_new_patent()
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
            'pct_date' => '2024-01-15',
            'annual_fees' => 1500.00,
            'next_annual_fee_date' => '2025-01-15',
            'annual_fee_year' => 2025,
            'annual_fee_status' => 'pending',
            'total_annual_fees_paid' => 0.00,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
            'attachment' => 'https://example.com/patent-doc.pdf',
        ];

        $response = $this->post(route('patent.store'), $patentData);

        $response->assertRedirect(route('patent.index'));
        $this->assertDatabaseHas('pt_patent_tkts', ['aipt_ref' => 'AIPT-001']);
    }

    /** @test */
    public function it_validates_required_fields_when_storing()
    {
        $response = $this->post(route('patent.store'), []);

        $response->assertSessionHasErrors(['application_status', 'service_type_id', 'client_ref', 'aipt_ref']);
    }

    /** @test */
    public function it_can_display_patent_show_page()
    {
        $patent = PatentTicketFactory::new()->create();

        $response = $this->get(route('patent.show', $patent->id));

        $response->assertStatus(200);
        $response->assertViewIs('patent::patents.show');
        $response->assertSee($patent->application_title);
    }

    /** @test */
    public function it_can_display_patent_edit_form()
    {
        $patent = PatentTicketFactory::new()->create();

        $response = $this->get(route('patent.edit', $patent->id));

        $response->assertStatus(200);
        $response->assertViewIs('patent::patents.edit');
        $response->assertSee($patent->application_title);
    }

    /** @test */
    public function it_can_update_existing_patent()
    {
        $patent = PatentTicketFactory::new()->create(['application_title' => 'Original Title']);

        $updateData = [
            'application_title' => 'Updated Patent Title',
            'annual_fees' => 2000.00,
            'application_status' => 'Approved',
        ];

        $response = $this->put(route('patent.update', $patent->id), $updateData);

        $response->assertRedirect(route('patent.show', $patent->id));
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'application_title' => 'Updated Patent Title',
            'annual_fees' => 2000.00,
            'application_status' => 'Approved',
        ]);
    }

    /** @test */
    public function it_can_delete_patent()
    {
        $patent = PatentTicketFactory::new()->create();

        $response = $this->delete(route('patent.destroy', $patent->id));

        $response->assertRedirect(route('patent.index'));
        $this->assertDatabaseMissing('pt_patent_tkts', ['id' => $patent->id]);
    }

    /** @test */
    public function it_can_filter_patents_by_status()
    {
        PatentTicketFactory::new()->create(['application_status' => 'Active']);
        PatentTicketFactory::new()->create(['application_status' => 'Pending']);
        PatentTicketFactory::new()->create(['application_status' => 'Active']);

        $response = $this->get(route('patent.index', ['status' => 'Active']));

        $response->assertStatus(200);
        $response->assertSee('Active');
        $response->assertDontSee('Pending');
    }

    /** @test */
    public function it_can_filter_patents_by_annual_fee_status()
    {
        PatentTicketFactory::new()->create(['annual_fee_status' => 'pending']);
        PatentTicketFactory::new()->create(['annual_fee_status' => 'paid']);
        PatentTicketFactory::new()->create(['annual_fee_status' => 'pending']);

        $response = $this->get(route('patent.index', ['annual_fee_status' => 'pending']));

        $response->assertStatus(200);
        $response->assertSee('pending');
        $response->assertDontSee('paid');
    }

    /** @test */
    public function it_can_search_patents_by_title()
    {
        PatentTicketFactory::new()->create(['application_title' => 'Mobile Application Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Web Application Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Database System Patent']);

        $response = $this->get(route('patent.index', ['search' => 'Mobile']));

        $response->assertStatus(200);
        $response->assertSee('Mobile Application Patent');
        $response->assertDontSee('Web Application Patent');
    }

    /** @test */
    public function it_can_search_patents_by_client_ref()
    {
        PatentTicketFactory::new()->create(['client_ref' => 'CLIENT-ABC-001']);
        PatentTicketFactory::new()->create(['client_ref' => 'CLIENT-XYZ-002']);
        PatentTicketFactory::new()->create(['client_ref' => 'CLIENT-ABC-003']);

        $response = $this->get(route('patent.index', ['search' => 'CLIENT-ABC']));

        $response->assertStatus(200);
        $response->assertSee('CLIENT-ABC-001');
        $response->assertSee('CLIENT-ABC-003');
        $response->assertDontSee('CLIENT-XYZ-002');
    }

    /** @test */
    public function it_can_search_patents_by_aipt_ref()
    {
        PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-2024-001']);
        PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-2024-002']);
        PatentTicketFactory::new()->create(['aipt_ref' => 'AIPT-2023-001']);

        $response = $this->get(route('patent.index', ['search' => 'AIPT-2024']));

        $response->assertStatus(200);
        $response->assertSee('AIPT-2024-001');
        $response->assertSee('AIPT-2024-002');
        $response->assertDontSee('AIPT-2023-001');
    }

    /** @test */
    public function it_can_filter_patents_by_date_range()
    {
        PatentTicketFactory::new()->create(['created_at' => now()->subDays(30)]);
        PatentTicketFactory::new()->create(['created_at' => now()->subDays(5)]);
        PatentTicketFactory::new()->create(['created_at' => now()]);

        $response = $this->get(route('patent.index', [
            'date_from' => now()->subDays(10)->format('Y-m-d'),
            'date_to' => now()->format('Y-m-d')
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_filter_patents_by_annual_fee_amount()
    {
        PatentTicketFactory::new()->create(['annual_fees' => 500.00]);
        PatentTicketFactory::new()->create(['annual_fees' => 1500.00]);
        PatentTicketFactory::new()->create(['annual_fees' => 2500.00]);

        $response = $this->get(route('patent.index', [
            'min_amount' => 1000.00,
            'max_amount' => 2000.00
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_export_patents_to_csv()
    {
        PatentTicketFactory::new()->count(3)->create();

        $response = $this->get(route('patent.export', ['format' => 'csv']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv');
    }

    /** @test */
    public function it_can_export_patents_to_excel()
    {
        PatentTicketFactory::new()->count(3)->create();

        $response = $this->get(route('patent.export', ['format' => 'excel']));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /** @test */
    public function it_can_handle_pagination()
    {
        PatentTicketFactory::new()->count(25)->create();

        $response = $this->get(route('patent.index', ['per_page' => 10]));

        $response->assertStatus(200);
        $response->assertViewHas('patents');
    }

    /** @test */
    public function it_can_sort_patents_by_application_title()
    {
        PatentTicketFactory::new()->create(['application_title' => 'Zebra Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Apple Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Banana Patent']);

        $response = $this->get(route('patent.index', ['sort' => 'application_title', 'direction' => 'asc']));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_sort_patents_by_annual_fees()
    {
        PatentTicketFactory::new()->create(['annual_fees' => 3000.00]);
        PatentTicketFactory::new()->create(['annual_fees' => 1000.00]);
        PatentTicketFactory::new()->create(['annual_fees' => 2000.00]);

        $response = $this->get(route('patent.index', ['sort' => 'annual_fees', 'direction' => 'desc']));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_sort_patents_by_created_date()
    {
        PatentTicketFactory::new()->create(['created_at' => now()->subDays(30)]);
        PatentTicketFactory::new()->create(['created_at' => now()->subDays(10)]);
        PatentTicketFactory::new()->create(['created_at' => now()]);

        $response = $this->get(route('patent.index', ['sort' => 'created_at', 'direction' => 'desc']));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_handle_bulk_actions()
    {
        $patents = PatentTicketFactory::new()->count(3)->create();

        $patentIds = $patents->pluck('id')->toArray();

        $response = $this->post(route('patent.bulk-action'), [
            'action' => 'update_status',
            'patent_ids' => $patentIds,
            'new_status' => 'Approved'
        ]);

        $response->assertRedirect(route('patent.index'));

        foreach ($patentIds as $patentId) {
            $this->assertDatabaseHas('pt_patent_tkts', [
                'id' => $patentId,
                'application_status' => 'Approved'
            ]);
        }
    }

    /** @test */
    public function it_can_handle_bulk_delete()
    {
        $patents = PatentTicketFactory::new()->count(3)->create();

        $patentIds = $patents->pluck('id')->toArray();

        $response = $this->post(route('patent.bulk-action'), [
            'action' => 'delete',
            'patent_ids' => $patentIds
        ]);

        $response->assertRedirect(route('patent.index'));

        foreach ($patentIds as $patentId) {
            $this->assertDatabaseMissing('pt_patent_tkts', ['id' => $patentId]);
        }
    }

    /** @test */
    public function it_can_handle_bulk_export()
    {
        $patents = PatentTicketFactory::new()->count(5)->create();

        $patentIds = $patents->pluck('id')->toArray();

        $response = $this->post(route('patent.bulk-action'), [
            'action' => 'export',
            'patent_ids' => $patentIds,
            'format' => 'csv'
        ]);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv');
    }

    /** @test */
    public function it_can_display_patent_statistics()
    {
        PatentTicketFactory::new()->create(['application_status' => 'Active']);
        PatentTicketFactory::new()->create(['application_status' => 'Pending']);
        PatentTicketFactory::new()->create(['application_status' => 'Active']);
        PatentTicketFactory::new()->create(['annual_fee_status' => 'pending']);
        PatentTicketFactory::new()->create(['annual_fee_status' => 'paid']);

        $response = $this->get(route('patent.statistics'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::patents.statistics');
    }

    /** @test */
    public function it_can_handle_patent_duplication()
    {
        $originalPatent = PatentTicketFactory::new()->create();

        $response = $this->post(route('patent.duplicate', $originalPatent->id));

        $response->assertRedirect(route('patent.edit', $originalPatent->id + 1));
        $this->assertDatabaseHas('pt_patent_tkts', [
            'application_title' => $originalPatent->application_title . ' (Copy)',
            'aipt_ref' => $originalPatent->aipt_ref . '-COPY'
        ]);
    }

    /** @test */
    public function it_can_handle_patent_archiving()
    {
        $patent = PatentTicketFactory::new()->create();

        $response = $this->post(route('patent.archive', $patent->id));

        $response->assertRedirect(route('patent.index'));
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'is_archived' => true
        ]);
    }

    /** @test */
    public function it_can_handle_patent_restoration()
    {
        $patent = PatentTicketFactory::new()->create(['is_archived' => true]);

        $response = $this->post(route('patent.restore', $patent->id));

        $response->assertRedirect(route('patent.index'));
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'is_archived' => false
        ]);
    }

    /** @test */
    public function it_can_handle_patent_validation_errors()
    {
        $response = $this->post(route('patent.store'), [
            'application_status' => 'InvalidStatus',
            'annual_fees' => 'invalid_amount',
            'pct_date' => 'invalid_date',
        ]);

        $response->assertSessionHasErrors(['application_status', 'annual_fees', 'pct_date']);
    }

    /** @test */
    public function it_can_handle_file_upload()
    {
        $patent = PatentTicketFactory::new()->create();

        $file = \Illuminate\Http\UploadedFile::fake()->create('patent-document.pdf', 1000);

        $response = $this->post(route('patent.upload-attachment', $patent->id), [
            'attachment' => $file
        ]);

        $response->assertRedirect(route('patent.show', $patent->id));
        $this->assertDatabaseHas('pt_patent_tkts', [
            'id' => $patent->id,
            'attachment' => 'patent-documents/' . $file->hashName()
        ]);
    }

    /** @test */
    public function it_can_handle_file_download()
    {
        $patent = PatentTicketFactory::new()->create([
            'attachment' => 'patent-documents/sample.pdf'
        ]);

        $response = $this->get(route('patent.download-attachment', $patent->id));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    /** @test */
    public function it_can_handle_ajax_requests()
    {
        PatentTicketFactory::new()->count(5)->create();

        $response = $this->getJson(route('patent.index'));

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'application_title',
                    'application_status',
                    'annual_fees',
                    'created_at'
                ]
            ]
        ]);
    }

    /** @test */
    public function it_can_handle_search_suggestions()
    {
        PatentTicketFactory::new()->create(['application_title' => 'Mobile Application Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Mobile Banking Patent']);
        PatentTicketFactory::new()->create(['application_title' => 'Web Application Patent']);

        $response = $this->getJson(route('patent.search-suggestions', ['q' => 'Mobile']));

        $response->assertStatus(200);
        $response->assertJsonCount(2, 'suggestions');
    }
}
