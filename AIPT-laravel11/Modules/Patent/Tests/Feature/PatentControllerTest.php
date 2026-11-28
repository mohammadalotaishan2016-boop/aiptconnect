<?php

namespace Modules\Patent\Tests\Feature;

use Tests\TestCase;
// use Illuminate\Foundation\Testing\RefreshDatabase; // Not needed - handled by TestCase
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\DB;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Database\Factories\PatentTicketFactory;
use App\Models\User;

class PatentControllerTest extends TestCase
{
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'Modules/Patent/Database/Migrations']);
        
        // Create test data
        $this->createTestData();
    }

    private function createTestData()
    {
        // Create associates
        DB::table('pt_associates')->insert([
            ['id' => 1, 'associate_name' => 'Test Associate 1'],
            ['id' => 2, 'associate_name' => 'Test Associate 2'],
        ]);

        // Create procedures
        DB::table('pt_procedures')->insert([
            ['id' => 1, 'procedure_name' => 'Test Procedure 1'],
            ['id' => 2, 'procedure_name' => 'Test Procedure 2'],
        ]);

        // Create methods
        DB::table('pt_methodes')->insert([
            ['id' => 1, 'methode_name' => 'Test Method 1'],
            ['id' => 2, 'methode_name' => 'Test Method 2'],
        ]);

        // Create service types
        DB::table('pt_service_types')->insert([
            ['id' => 1, 'service_name' => 'Test Service 1'],
            ['id' => 2, 'service_name' => 'Test Service 2'],
        ]);

        // Create users
        User::factory()->create(['id' => 1, 'name' => 'Test User 1']);
        User::factory()->create(['id' => 2, 'name' => 'Test User 2']);
    }

    /** @test */
    public function it_can_display_patent_index_page()
    {
        // Create test patents
        PatentTicketFactory::new()->count(5)->create();

        $response = $this->get(route('patent.tkts.index'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::tkts.index');
        $response->assertViewHas('tkts');
    }

    /** @test */
    public function it_can_display_patent_create_page()
    {
        $response = $this->get(route('patent.tkts.create'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::tkts.create');
        $response->assertViewHas(['associates', 'procedures', 'methodes', 'services', 'users']);
    }

    /** @test */
    public function it_can_store_a_new_patent()
    {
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
        $response->assertSessionHas('success', 'تم الحفظ بنجاح');
        
        $this->assertDatabaseHas('pt_patent_tkts', [
            'aipt_ref' => 'AIPT-12345',
            'application_title' => 'Test Patent Application',
        ]);
    }

    /** @test */
    public function it_can_display_patent_edit_page()
    {
        $patent = PatentTicketFactory::new()->create();

        $response = $this->get(route('patent.tkts.edit', $patent->id));

        $response->assertStatus(200);
        $response->assertViewIs('patent::tkts.edit');
        $response->assertViewHas(['tkt', 'associates', 'procedures', 'methodes', 'services', 'users']);
    }

    /** @test */
    public function it_can_update_a_patent()
    {
        $patent = PatentTicketFactory::new()->create([
            'application_title' => 'Original Title',
            'application_status' => 'Pending',
        ]);

        $updateData = [
            'application_title' => 'Updated Title',
            'application_status' => 'Active',
            'service_type_id' => 1,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
            'assigned_to' => 1,
        ];

        $response = $this->put(route('patent.tkts.update', $patent->id), $updateData);

        $response->assertRedirect(route('patent.tkts.index'));
        $response->assertSessionHas('success', 'تم التحديث بنجاح');
        
        $patent->refresh();
        $this->assertEquals('Updated Title', $patent->application_title);
        $this->assertEquals('Active', $patent->application_status);
    }

    /** @test */
    public function it_can_delete_a_patent()
    {
        $patent = PatentTicketFactory::new()->create();

        $response = $this->delete(route('patent.tkts.destroy', $patent->id));

        $response->assertRedirect();
        $response->assertSessionHas('success', 'تم الحذف بنجاح');
        
        $this->assertDatabaseMissing('pt_patent_tkts', [
            'id' => $patent->id,
        ]);
    }

    /** @test */
    public function it_handles_patent_not_found_in_edit()
    {
        $response = $this->get(route('patent.tkts.edit', 999));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_patent_not_found_in_update()
    {
        $response = $this->put(route('patent.tkts.update', 999), []);

        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_patent_not_found_in_delete()
    {
        $response = $this->delete(route('patent.tkts.destroy', 999));

        $response->assertStatus(404);
    }

    /** @test */
    public function it_paginates_patent_list()
    {
        // Create 25 patents to test pagination
        PatentTicketFactory::new()->count(25)->create();

        $response = $this->get(route('patent.tkts.index'));

        $response->assertStatus(200);
        $response->assertViewHas('tkts');
        
        $tkts = $response->viewData('tkts');
        $this->assertInstanceOf(\Illuminate\Pagination\LengthAwarePaginator::class, $tkts);
        $this->assertEquals(20, $tkts->perPage()); // Default pagination size
    }

    /** @test */
    public function it_orders_patents_by_id_descending()
    {
        $patent1 = PatentTicketFactory::new()->create();
        $patent2 = PatentTicketFactory::new()->create();
        $patent3 = PatentTicketFactory::new()->create();

        $response = $this->get(route('patent.tkts.index'));

        $response->assertStatus(200);
        $tkts = $response->viewData('tkts');
        
        $this->assertEquals($patent3->id, $tkts->first()->id);
        $this->assertEquals($patent1->id, $tkts->last()->id);
    }

    /** @test */
    public function it_includes_related_data_in_index()
    {
        $patent = PatentTicketFactory::new()->create([
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
            'service_type_id' => 1,
            'assigned_to' => 1,
        ]);

        $response = $this->get(route('patent.tkts.index'));

        $response->assertStatus(200);
        $tkts = $response->viewData('tkts');
        $firstPatent = $tkts->first();
        
        $this->assertNotNull($firstPatent->associate_name);
        $this->assertNotNull($firstPatent->procedure_name);
        $this->assertNotNull($firstPatent->methode_name);
        $this->assertNotNull($firstPatent->service_name);
        $this->assertNotNull($firstPatent->assigned_to_name);
    }

    /** @test */
    public function it_handles_missing_related_data_gracefully()
    {
        $patent = PatentTicketFactory::new()->create([
            'associate_id' => null,
            'procedure_id' => null,
            'methode_id' => null,
            'service_type_id' => null,
            'assigned_to' => null,
        ]);

        $response = $this->get(route('patent.tkts.index'));

        $response->assertStatus(200);
        $tkts = $response->viewData('tkts');
        $firstPatent = $tkts->first();
        
        $this->assertNull($firstPatent->associate_name);
        $this->assertNull($firstPatent->procedure_name);
        $this->assertNull($firstPatent->methode_name);
        $this->assertNull($firstPatent->service_name);
        $this->assertNull($firstPatent->assigned_to_name);
    }

    /** @test */
    public function it_can_handle_empty_patent_list()
    {
        $response = $this->get(route('patent.tkts.index'));

        $response->assertStatus(200);
        $response->assertViewIs('patent::tkts.index');
        $response->assertViewHas('tkts');
        
        $tkts = $response->viewData('tkts');
        $this->assertCount(0, $tkts);
    }

    /** @test */
    public function it_sets_created_at_timestamp_when_storing()
    {
        $patentData = [
            'application_status' => 'Active',
            'aipt_ref' => 'AIPT-12345',
            'application_title' => 'Test Patent Application',
            'service_type_id' => 1,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
        ];

        $this->post(route('patent.tkts.store'), $patentData);

        $this->assertDatabaseHas('pt_patent_tkts', [
            'aipt_ref' => 'AIPT-12345',
        ]);

        $patent = DB::table('pt_patent_tkts')->where('aipt_ref', 'AIPT-12345')->first();
        $this->assertNotNull($patent->created_at);
    }

    /** @test */
    public function it_sets_updated_at_timestamp_when_updating()
    {
        $patent = PatentTicketFactory::new()->create();
        $originalUpdatedAt = $patent->updated_at;

        // Wait a moment to ensure timestamp difference
        sleep(1);

        $updateData = [
            'application_title' => 'Updated Title',
            'service_type_id' => 1,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
        ];

        $this->put(route('patent.tkts.update', $patent->id), $updateData);

        $patent->refresh();
        $this->assertTrue($patent->updated_at->gt($originalUpdatedAt));
    }

    /** @test */
    public function it_handles_large_patent_titles()
    {
        $longTitle = str_repeat('A', 500); // Very long title
        
        $patentData = [
            'application_status' => 'Active',
            'aipt_ref' => 'AIPT-12345',
            'application_title' => $longTitle,
            'service_type_id' => 1,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
        ];

        $response = $this->post(route('patent.tkts.store'), $patentData);

        $response->assertRedirect(route('patent.tkts.index'));
        $this->assertDatabaseHas('pt_patent_tkts', [
            'application_title' => $longTitle,
        ]);
    }

    /** @test */
    public function it_handles_special_characters_in_patent_data()
    {
        $specialData = [
            'application_status' => 'Active',
            'aipt_ref' => 'AIPT-12345',
            'application_title' => 'Test Patent with Special Characters: @#$%^&*()',
            'pct_no' => 'PCT/US2023/12345',
            'client_ref' => 'CLI-001-@#$',
            'service_type_id' => 1,
            'associate_id' => 1,
            'procedure_id' => 1,
            'methode_id' => 1,
        ];

        $response = $this->post(route('patent.tkts.store'), $specialData);

        $response->assertRedirect(route('patent.tkts.index'));
        $this->assertDatabaseHas('pt_patent_tkts', [
            'application_title' => 'Test Patent with Special Characters: @#$%^&*()',
            'client_ref' => 'CLI-001-@#$',
        ]);
    }
}
