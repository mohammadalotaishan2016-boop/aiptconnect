<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Country;
use Modules\TradeMarks\Entities\POATemplate;
use Modules\TradeMarks\Entities\POASignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class POAControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_displays_poa_templates_index()
    {
        $response = $this->get(route('poa.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.index');
    }

    /** @test */
    public function it_displays_poa_create_form()
    {
        $response = $this->get(route('poa.create'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.create');
        $response->assertViewHas('countries');
    }

    /** @test */
    public function it_can_create_poa_template()
    {
        $country = Country::factory()->create();

        $data = [
            'template_name' => 'Egypt POA Template',
            'country_id' => $country->id,
            'template_content' => '<p>I, {client_name}, authorize {associate_name} for {trademark_name}</p>',
            'description' => 'General POA template',
            'is_active' => true,
            'requires_signature' => true,
            'signature_field_label' => 'Client Signature',
            'signature_instructions' => 'Please sign below',
        ];

        $response = $this->post(route('poa.store'), $data);
        
        $response->assertRedirect(route('poa.index'));
        $this->assertDatabaseHas('poa_templates', [
            'template_name' => 'Egypt POA Template',
            'country_id' => $country->id,
            'requires_signature' => true,
        ]);
    }

    /** @test */
    public function it_auto_detects_variables_in_template()
    {
        $country = Country::factory()->create();

        $data = [
            'template_name' => 'Test Template',
            'country_id' => $country->id,
            'template_content' => '<p>{client_name} {trademark_name} {date}</p>',
        ];

        $this->post(route('poa.store'), $data);
        
        $template = POATemplate::first();
        $this->assertContains('client_name', $template->available_variables);
        $this->assertContains('trademark_name', $template->available_variables);
        $this->assertContains('date', $template->available_variables);
    }

    /** @test */
    public function it_validates_template_name_is_required()
    {
        $response = $this->post(route('poa.store'), [
            'template_name' => '',
        ]);

        $response->assertSessionHasErrors('template_name');
    }

    /** @test */
    public function it_displays_poa_show_page()
    {
        $template = POATemplate::factory()->create();
        
        $response = $this->get(route('poa.show', $template->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.show');
        $response->assertViewHas(['template', 'variables']);
    }

    /** @test */
    public function it_can_update_poa_template()
    {
        $template = POATemplate::factory()->create();
        
        $data = [
            'template_name' => 'Updated Template',
            'country_id' => $template->country_id,
            'template_content' => '<p>Updated content</p>',
        ];

        $response = $this->put(route('poa.update', $template->id), $data);
        
        $response->assertRedirect(route('poa.index'));
        $this->assertDatabaseHas('poa_templates', [
            'id' => $template->id,
            'template_name' => 'Updated Template',
        ]);
    }

    /** @test */
    public function it_can_delete_poa_template()
    {
        $template = POATemplate::factory()->create();
        
        $response = $this->delete(route('poa.destroy', $template->id));
        
        $response->assertRedirect(route('poa.index'));
        $this->assertSoftDeleted('poa_templates', ['id' => $template->id]);
    }

    /** @test */
    public function it_displays_template_selection_page()
    {
        $response = $this->get(route('poa.select'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.select');
        $response->assertViewHas('countries');
    }

    /** @test */
    public function it_can_get_templates_by_country()
    {
        $country = Country::factory()->create();
        POATemplate::factory()->count(3)->create([
            'country_id' => $country->id,
            'is_active' => true,
        ]);

        $response = $this->get(route('poa.templates-by-country', $country->id));
        
        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $response->assertJsonCount(3, 'templates');
    }

    /** @test */
    public function it_displays_generate_form()
    {
        $template = POATemplate::factory()->create([
            'template_content' => '{client_name} {date}',
        ]);

        $response = $this->get(route('poa.generate.form', $template->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.generate');
        $response->assertViewHas(['template', 'variables']);
    }

    /** @test */
    public function it_can_generate_poa_document()
    {
        $template = POATemplate::factory()->create([
            'template_content' => 'I, {client_name}, authorize on {date}',
        ]);

        $response = $this->post(route('poa.generate', $template->id), [
            'variables' => [
                'client_name' => 'John Doe',
                'date' => '2025-11-05',
            ],
        ]);

        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.preview');
    }

    /** @test */
    public function it_validates_all_variables_are_provided()
    {
        $template = POATemplate::factory()->create([
            'template_content' => '{client_name} {date}',
        ]);

        $response = $this->post(route('poa.generate', $template->id), [
            'variables' => [
                'client_name' => 'John Doe',
                // Missing 'date'
            ],
        ]);

        $response->assertSessionHasErrors('variables.date');
    }

    /** @test */
    public function it_can_save_signature()
    {
        $template = POATemplate::factory()->create([
            'requires_signature' => true,
            'template_content' => '{client_name}',
        ]);

        $response = $this->postJson(route('poa.save-signature', $template->id), [
            'signature_data' => 'data:image/png;base64,iVBORw0KGgoAAAANS...',
            'signer_name' => 'John Doe',
            'signer_email' => 'john@example.com',
            'variables' => ['client_name' => 'John Doe'],
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $this->assertDatabaseHas('poa_signatures', [
            'signer_name' => 'John Doe',
            'poa_template_id' => $template->id,
        ]);
    }

    /** @test */
    public function it_generates_unique_document_reference_for_signature()
    {
        $template = POATemplate::factory()->create(['requires_signature' => true]);

        $response = $this->postJson(route('poa.save-signature', $template->id), [
            'signature_data' => 'data:image/png;base64,test',
            'signer_name' => 'John Doe',
            'variables' => [],
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['reference', 'verification_code']);
    }

    /** @test */
    public function it_validates_signature_data_is_required()
    {
        $template = POATemplate::factory()->create(['requires_signature' => true]);

        $response = $this->postJson(route('poa.save-signature', $template->id), [
            'signer_name' => 'John Doe',
            'variables' => [],
        ]);

        $response->assertStatus(422);
    }

    /** @test */
    public function it_can_view_signed_document()
    {
        $template = POATemplate::factory()->create();
        $signature = POASignature::factory()->create([
            'poa_template_id' => $template->id,
            'document_reference' => 'POA-TEST123-20251105',
        ]);

        $response = $this->get(route('poa.view-signed', $signature->document_reference));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.signed-document');
    }

    /** @test */
    public function it_can_verify_signature()
    {
        $signature = POASignature::factory()->create([
            'verification_code' => 'ABC12345',
            'is_verified' => false,
        ]);

        $response = $this->postJson(route('poa.verify-signature', $signature->document_reference), [
            'verification_code' => 'ABC12345',
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        
        $signature->refresh();
        $this->assertTrue($signature->is_verified);
    }

    /** @test */
    public function it_rejects_invalid_verification_code()
    {
        $signature = POASignature::factory()->create([
            'verification_code' => 'ABC12345',
        ]);

        $response = $this->postJson(route('poa.verify-signature', $signature->document_reference), [
            'verification_code' => 'WRONG123',
        ]);

        $response->assertStatus(400);
        $response->assertJson(['success' => false]);
    }

    /** @test */
    public function it_displays_signed_documents_list()
    {
        $template = POATemplate::factory()->create();
        POASignature::factory()->count(5)->create(['poa_template_id' => $template->id]);

        $response = $this->get(route('poa.signed-documents', $template->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::poa.signed-list');
    }

    /** @test */
    public function it_can_download_signed_pdf()
    {
        $signature = POASignature::factory()->create([
            'document_reference' => 'POA-TEST-20251105',
        ]);

        $response = $this->get(route('poa.download-signed-pdf', $signature->document_reference));
        
        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }
}






