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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class TradeMarksControllerTest extends TestCase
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
    public function it_displays_trademarks_index_page()
    {
        $response = $this->get(route('trademarkstkts.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::trademarkstkts');
    }

    /** @test */
    public function it_displays_approved_trademarks_page()
    {
        $response = $this->get(route('trademarkstkts.approved'));

        $response->assertStatus(200);
        $response->assertViewIs('trademarks::approved_trademarkstkts');
        $response->assertViewHas('trademarkstkts');
    }

    /** @test */
    public function it_displays_trademark_create_form()
    {
        $response = $this->get(route('trademarkstkts.create'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::tickets.add');
        $response->assertViewHas(['countries', 'clients', 'associates', 'applicants', 'procedures', 'methodes']);
    }

    /** @test */
    public function it_can_create_a_trademark()
    {
        $client = Client::factory()->create();
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create();
        $methode = Methode::factory()->create();

        $data = [
            'trademark_name' => 'Test Trademark',
            'aiptref' => 'TM-' . $this->faker->unique()->numberBetween(1000, 9999),
            'client_id' => $client->id,
            'country_id' => $country->id,
            'procedure_id' => $procedure->id,
            'methode_id' => $methode->id,
            'filing_date' => now()->format('Y-m-d'),
        ];

        $response = $this->post(route('trademarkstkts.store'), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('trade_mark_tickets', [
            'trademark_name' => 'Test Trademark',
            'client_id' => $client->id,
        ]);
    }

    /** @test */
    public function it_validates_required_fields_when_creating_trademark()
    {
        $response = $this->post(route('trademarkstkts.store'), []);
        
        $response->assertSessionHasErrors(['trademark_name', 'client_id', 'country_id']);
    }

    /** @test */
    public function it_displays_trademark_show_page()
    {
        $trademark = TradeMarkTicket::factory()->create();
        
        $response = $this->get(route('trademarkstkts.show', $trademark->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::tickets.show');
        $response->assertViewHas('trademark');
    }

    /** @test */
    public function it_can_update_a_trademark()
    {
        $trademark = TradeMarkTicket::factory()->create();
        
        $data = [
            'trademark_name' => 'Updated Trademark Name',
            'client_id' => $trademark->client_id,
            'country_id' => $trademark->country_id,
        ];

        $response = $this->patch(route('trademarkstkts.update', $trademark->id), $data);
        
        $response->assertRedirect();
        $this->assertDatabaseHas('trade_mark_tickets', [
            'id' => $trademark->id,
            'trademark_name' => 'Updated Trademark Name',
        ]);
    }

    /** @test */
    public function it_can_upload_files_to_trademark()
    {
        Storage::fake('public');
        Storage::fake('local');
        $trademark = TradeMarkTicket::factory()->create();

        $file = UploadedFile::fake()->image('document.jpg');

        $response = $this->post(route('fileUploadPost'), [
            'id' => $trademark->id,
            'file' => $file,
        ]);

        $response->assertStatus(200);
        Storage::disk('public')->assertExists('trademark_files/' . $file->hashName());
    }

    /** @test */
    public function it_displays_renewals_page()
    {
        $response = $this->get(route('trademarkstkts.renewals'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::tickets.renewals');
    }

    /** @test */
    public function it_can_mark_renewal_as_done()
    {
        $trademark = TradeMarkTicket::factory()->create([
            'renewal_date' => now()->addDays(30),
            'renewal_done' => false,
        ]);

        $response = $this->post(route('trademarkstkts.renewals.markDone', $trademark->id));
        
        $response->assertRedirect();
        $this->assertDatabaseHas('trade_mark_tickets', [
            'id' => $trademark->id,
            'renewal_done' => true,
        ]);
    }

    /** @test */
    public function it_displays_report_page()
    {
        $response = $this->get(route('trademarkstkts.report'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::trademarkstkts-report');
        $response->assertViewHas(['procedures', 'methodes', 'associates', 'countries', 'clients', 'users', 'applicants']);
    }

    /** @test */
    public function it_can_search_trademarks_by_name()
    {
        $trademark = TradeMarkTicket::factory()->create([
            'trademark_name' => 'Unique Brand Name'
        ]);

        $response = $this->get(route('trademarkstkts.report', [
            'search' => 'Unique Brand Name',
            'type' => 1,
            'procedures' => 0,
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_filter_trademarks_by_country()
    {
        $country = Country::factory()->create();
        TradeMarkTicket::factory()->count(3)->create(['country_id' => $country->id]);

        $response = $this->get(route('trademarkstkts.report', [
            'countries' => $country->id,
            'search' => 'test',
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_filter_trademarks_by_client()
    {
        $client = Client::factory()->create();
        TradeMarkTicket::factory()->count(3)->create(['client_id' => $client->id]);

        $response = $this->get(route('trademarkstkts.report', [
            'clients' => $client->id,
            'search' => 'test',
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_export_trademarks_to_excel()
    {
        TradeMarkTicket::factory()->count(5)->create();

        $response = $this->post(route('trademarkstkts.excel'), [
            'countries' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /** @test */
    public function it_displays_breached_deadlines_page()
    {
        $response = $this->get(route('trademarkstkts.brachedtrademarkstkts_view'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::tickets.breached_report');
    }

    /** @test */
    public function it_can_download_trademark_data()
    {
        $response = $this->get(route('trademarkstkts.download'));
        
        $response->assertStatus(200);
    }

    /** @test */
    public function it_displays_client_export_form()
    {
        $response = $this->get(route('trademarkstkts.client-export-form'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::tickets.client-export-form');
    }

    /** @test */
    public function it_validates_trademark_name_is_required()
    {
        $response = $this->post(route('trademarkstkts.store'), [
            'trademark_name' => '',
        ]);

        $response->assertSessionHasErrors('trademark_name');
    }

    /** @test */
    public function it_validates_client_id_exists()
    {
        $response = $this->post(route('trademarkstkts.store'), [
            'trademark_name' => 'Test',
            'client_id' => 99999,
        ]);

        $response->assertSessionHasErrors('client_id');
    }

    /** @test */
    public function it_can_search_with_multiple_filters()
    {
        $country = Country::factory()->create();
        $client = Client::factory()->create();
        $procedure = Procedure::factory()->create();

        $response = $this->get(route('trademarkstkts.report', [
            'search' => 'test',
            'type' => 1,
            'countries' => $country->id,
            'clients' => $client->id,
            'procedures' => $procedure->id,
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_filter_by_date_range()
    {
        $response = $this->get(route('trademarkstkts.report', [
            'search' => 'test',
            'starts_at' => now()->subDays(30)->format('Y-m-d'),
            'ends_at' => now()->format('Y-m-d'),
        ]));

        $response->assertStatus(200);
    }
}





