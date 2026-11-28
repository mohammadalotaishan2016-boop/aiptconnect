<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\TradeMarkTicket;
use App\Models\Client;
use App\Models\Associate;
use App\Models\Applicant;
use App\Models\Country;
use App\Models\Procedure;
use App\Models\Methode;
use Modules\TradeMarks\Entities\POATemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;

class IntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_complete_full_trademark_workflow()
    {
        // Step 1: Create supporting entities
        $client = Client::factory()->create();
        $associate = Associate::factory()->create();
        $applicant = Applicant::factory()->create();
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create();
        $methode = Methode::factory()->create();

        // Step 2: Create trademark
        $trademarkData = [
            'trademark_name' => 'Integration Test TM',
            'aiptref' => 'INT-' . rand(1000, 9999),
            'client_id' => $client->id,
            'country_id' => $country->id,
            'procedure_id' => $procedure->id,
            'methode_id' => $methode->id,
            'associate_id' => $associate->id,
            'applicant_id' => $applicant->id,
            'filing_date' => now()->format('Y-m-d'),
        ];

        $createResponse = $this->post(route('trademarkstkts.store'), $trademarkData);
        $createResponse->assertRedirect();

        // Step 3: Verify trademark exists
        $trademark = TradeMarkTicket::where('trademark_name', 'Integration Test TM')->first();
        $this->assertNotNull($trademark);

        // Step 4: View trademark
        $showResponse = $this->get(route('trademarkstkts.show', $trademark->id));
        $showResponse->assertStatus(200);

        // Step 5: Update trademark
        $updateResponse = $this->patch(route('trademarkstkts.update', $trademark->id), [
            'trademark_name' => 'Updated Integration TM',
            'client_id' => $client->id,
            'country_id' => $country->id,
        ]);
        $updateResponse->assertRedirect();

        // Step 6: Verify update
        $trademark->refresh();
        $this->assertEquals('Updated Integration TM', $trademark->trademark_name);

        // Step 7: Search for trademark
        $searchResponse = $this->get(route('trademarkstkts.report', [
            'search' => 'Updated Integration',
            'type' => 1,
            'procedures' => $procedure->id,
        ]));
        $searchResponse->assertStatus(200);
    }

    /** @test */
    public function it_can_complete_poa_generation_and_signing_workflow()
    {
        // Step 1: Create country
        $country = Country::factory()->create(['country_name' => 'Egypt']);

        // Step 2: Create POA template
        $templateData = [
            'template_name' => 'Egypt General POA',
            'country_id' => $country->id,
            'template_content' => '<p>I, {client_name}, authorize {associate_name}</p>',
            'requires_signature' => true,
            'is_active' => true,
        ];

        $createResponse = $this->post(route('poa.store'), $templateData);
        $createResponse->assertRedirect(route('poa.index'));

        // Step 3: Get template
        $template = POATemplate::where('template_name', 'Egypt General POA')->first();
        $this->assertNotNull($template);
        $this->assertTrue($template->requires_signature);

        // Step 4: Generate POA document
        $generateResponse = $this->post(route('poa.generate', $template->id), [
            'variables' => [
                'client_name' => 'John Doe',
                'associate_name' => 'AIPT Legal',
            ],
        ]);
        $generateResponse->assertStatus(200);

        // Step 5: Save signature
        $signatureResponse = $this->postJson(route('poa.save-signature', $template->id), [
            'signature_data' => 'data:image/png;base64,test',
            'signer_name' => 'John Doe',
            'signer_email' => 'john@example.com',
            'variables' => [
                'client_name' => 'John Doe',
                'associate_name' => 'AIPT Legal',
            ],
        ]);

        $signatureResponse->assertStatus(200);
        $signatureResponse->assertJsonStructure(['success', 'reference', 'verification_code']);

        // Step 6: View signed document
        $reference = $signatureResponse->json('reference');
        $viewResponse = $this->get(route('poa.view-signed', $reference));
        $viewResponse->assertStatus(200);
    }

    /** @test */
    public function it_can_manage_client_and_related_trademarks()
    {
        // Create client
        $client = Client::factory()->create(['client_name' => 'ABC Corp']);
        
        // Create multiple trademarks for client
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create();
        $methode = Methode::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            TradeMarkTicket::factory()->create([
                'client_id' => $client->id,
                'trademark_name' => "Brand $i",
                'country_id' => $country->id,
                'procedure_id' => $procedure->id,
                'methode_id' => $methode->id,
            ]);
        }

        // View client statistics
        $statsResponse = $this->get(route('clients.statistics', $client->id));
        $statsResponse->assertStatus(200);
        $statsResponse->assertViewHas('client');

        // Export client trademarks
        $exportResponse = $this->post(route('trademarkstkts.export-client'), [
            'client_id' => $client->id,
        ]);
        $exportResponse->assertStatus(200);
    }

    /** @test */
    public function it_tracks_audit_logs_across_module()
    {
        // Create various entities
        $client = Client::factory()->create();
        $applicant = Applicant::factory()->create();
        $associate = Associate::factory()->create();
        TradeMarkTicket::factory()->count(3)->create();

        // View audit dashboard
        $response = $this->get(route('audit-logs.dashboard'));
        
        $response->assertStatus(200);
        $stats = $response->viewData('stats');
        
        $this->assertGreaterThanOrEqual(1, $stats['total_clients']);
        $this->assertGreaterThanOrEqual(1, $stats['total_applicants']);
        $this->assertGreaterThanOrEqual(1, $stats['total_associates']);
        $this->assertGreaterThanOrEqual(3, $stats['total_trademarks']);
    }

    /** @test */
    public function it_can_filter_and_export_data()
    {
        // Create test data
        $country = Country::factory()->create();
        $client = Client::factory()->create();
        
        TradeMarkTicket::factory()->count(10)->create([
            'country_id' => $country->id,
            'client_id' => $client->id,
        ]);

        // Search with filters
        $searchResponse = $this->get(route('trademarkstkts.report', [
            'countries' => $country->id,
            'clients' => $client->id,
            'search' => 'test',
        ]));
        $searchResponse->assertStatus(200);

        // Export to Excel
        $excelResponse = $this->post(route('trademarkstkts.excel'), [
            'countries' => $country->id,
            'clients' => $client->id,
        ]);
        $excelResponse->assertStatus(200);
    }

    /** @test */
    public function it_handles_cascade_operations_correctly()
    {
        // Create client with trademarks
        $client = Client::factory()->create();
        $trademark = TradeMarkTicket::factory()->create(['client_id' => $client->id]);

        // Delete client (soft delete)
        $this->delete(route('clients.destroy', $client->id));
        
        // Client should be soft deleted
        $this->assertSoftDeleted('clients', ['id' => $client->id]);
        
        // Trademark should still exist
        $this->assertDatabaseHas('trade_mark_tickets', ['id' => $trademark->id]);
    }
}






