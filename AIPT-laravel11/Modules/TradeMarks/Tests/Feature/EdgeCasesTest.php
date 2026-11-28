<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\TradeMarkTicket;
use App\Models\Client;
use App\Models\Country;
use App\Models\Requirments;
use App\Models\Procedure;
use Modules\TradeMarks\Entities\POATemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;

class EdgeCasesTest extends TestCase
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
    public function it_handles_empty_search_gracefully()
    {
        $response = $this->get(route('trademarkstkts.report', [
            'search' => '',
            'type' => 1,
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_handles_non_existent_trademark_id()
    {
        $response = $this->get(route('trademarkstkts.show', 99999));
        
        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_non_existent_client_id()
    {
        $response = $this->get(route('clients.show', 99999));
        
        $response->assertStatus(404);
    }

    /** @test */
    public function it_handles_special_characters_in_trademark_name()
    {
        $client = Client::factory()->create();
        $country = Country::factory()->create();

        $data = [
            'trademark_name' => 'Brand™ & Co.® <Special>',
            'client_id' => $client->id,
            'country_id' => $country->id,
        ];

        $response = $this->post(route('trademarkstkts.store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('trade_mark_tickets', [
            'trademark_name' => 'Brand™ & Co.® <Special>',
        ]);
    }

    /** @test */
    public function it_handles_very_long_text_in_requirements()
    {
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create(['methode_id' => 2646]);
        
        $longText = str_repeat('This is a very long requirement text. ', 1000);

        $data = [
            'procedure_id' => $procedure->id,
            'country_id' => $country->id,
            'Requirements' => $longText,
        ];

        $response = $this->post(route('requirments.store'), $data);
        
        $response->assertRedirect(route('requirments.index'));
    }

    /** @test */
    public function it_handles_duplicate_aipt_reference()
    {
        $client = Client::factory()->create();
        $country = Country::factory()->create();

        TradeMarkTicket::factory()->create(['aiptref' => 'DUP-123']);

        $response = $this->post(route('trademarkstkts.store'), [
            'trademark_name' => 'Another TM',
            'aiptref' => 'DUP-123',
            'client_id' => $client->id,
            'country_id' => $country->id,
        ]);

        $response->assertSessionHasErrors('aiptref');
    }

    /** @test */
    public function it_handles_missing_procedure_and_country_combination()
    {
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create();

        // No requirement exists for this combination
        $response = $this->get(route('requirments.result', [
            'procedures' => $procedure->id,
            'countries' => $country->id,
        ]));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /** @test */
    public function it_handles_invalid_date_formats()
    {
        $response = $this->get(route('trademarkstkts.report', [
            'starts_at' => 'invalid-date',
            'ends_at' => '2025-13-45',
            'search' => 'test',
        ]));

        // Should handle gracefully or return error
        $response->assertStatus(200);
    }

    /** @test */
    public function it_handles_sql_injection_attempts()
    {
        $response = $this->get(route('trademarkstkts.report', [
            'search' => "'; DROP TABLE trade_mark_tickets; --",
            'type' => 1,
        ]));

        $response->assertStatus(200);
        $this->assertDatabaseHas('trade_mark_tickets', []); // Table should still exist
    }

    /** @test */
    public function it_handles_xss_attempts()
    {
        $client = Client::factory()->create();
        $country = Country::factory()->create();

        $response = $this->post(route('trademarkstkts.store'), [
            'trademark_name' => '<script>alert("XSS")</script>',
            'client_id' => $client->id,
            'country_id' => $country->id,
        ]);

        $response->assertRedirect();
        
        // Should escape the script tags
        $showResponse = $this->get(route('trademarkstkts.show', TradeMarkTicket::first()->id));
        $showResponse->assertDontSee('<script>', false);
    }

    /** @test */
    public function it_handles_simultaneous_updates()
    {
        $trademark = TradeMarkTicket::factory()->create();

        // Simulate two concurrent updates
        $response1 = $this->patch(route('trademarkstkts.update', $trademark->id), [
            'trademark_name' => 'Update 1',
            'client_id' => $trademark->client_id,
            'country_id' => $trademark->country_id,
        ]);

        $response2 = $this->patch(route('trademarkstkts.update', $trademark->id), [
            'trademark_name' => 'Update 2',
            'client_id' => $trademark->client_id,
            'country_id' => $trademark->country_id,
        ]);

        // Both should succeed (last write wins)
        $response1->assertRedirect();
        $response2->assertRedirect();
    }

    /** @test */
    public function it_handles_large_file_uploads()
    {
        // Test with maximum allowed file size
        $this->markTestSkipped('File upload tests require specific configuration');
    }

    /** @test */
    public function it_handles_unicode_characters()
    {
        $client = Client::factory()->create();
        $country = Country::factory()->create();

        $response = $this->post(route('trademarkstkts.store'), [
            'trademark_name' => '测试商标 العلامة التجارية Торговая марка',
            'client_id' => $client->id,
            'country_id' => $country->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('trade_mark_tickets', [
            'trademark_name' => '测试商标 العلامة التجارية Торговая марка',
        ]);
    }

    /** @test */
    public function it_handles_null_values_correctly()
    {
        $client = Client::factory()->create();
        $country = Country::factory()->create();

        $response = $this->post(route('trademarkstkts.store'), [
            'trademark_name' => 'Test TM',
            'client_id' => $client->id,
            'country_id' => $country->id,
            'filing_no' => null,
            'register_no' => null,
        ]);

        $response->assertRedirect();
    }

    /** @test */
    public function it_prevents_unauthorized_access()
    {
        auth()->logout();

        $response = $this->get(route('trademarkstkts.index'));
        
        $response->assertRedirect(route('login'));
    }

    /** @test */
    public function it_handles_pagination_edge_cases()
    {
        // Test with no data
        $response = $this->get(route('trademarkstkts.index'));
        $response->assertStatus(200);

        // Test with exactly one page
        TradeMarkTicket::factory()->count(10)->create();
        $response = $this->get(route('trademarkstkts.index'));
        $response->assertStatus(200);

        // Test with multiple pages
        TradeMarkTicket::factory()->count(50)->create();
        $response = $this->get(route('trademarkstkts.index', ['page' => 2]));
        $response->assertStatus(200);
    }
}






