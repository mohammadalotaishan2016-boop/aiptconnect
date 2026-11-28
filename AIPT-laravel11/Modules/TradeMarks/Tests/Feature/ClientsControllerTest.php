<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Client;
use App\Models\TradeMarkTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ClientsControllerTest extends TestCase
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
    public function it_displays_clients_index_page()
    {
        $response = $this->get(route('clients.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::clients.index');
    }

    /** @test */
    public function it_can_create_a_client()
    {
        $data = [
            'client_name' => 'ABC Corporation',
            'code' => 'ABC-' . $this->faker->unique()->numberBetween(1000, 9999),
            'email' => 'info@abc.com',
            'phone' => '1234567890',
            'address' => '123 Business Street',
        ];

        $response = $this->post(route('clients.store'), $data);
        
        $response->assertRedirect(route('clients.index'));
        $this->assertDatabaseHas('clients', [
            'client_name' => 'ABC Corporation',
            'email' => 'info@abc.com',
        ]);
    }

    /** @test */
    public function it_validates_client_name_is_required()
    {
        $response = $this->post(route('clients.store'), [
            'client_name' => '',
        ]);

        $response->assertSessionHasErrors('client_name');
    }

    /** @test */
    public function it_can_update_a_client()
    {
        $client = Client::factory()->create();
        
        $data = [
            'client_name' => 'Updated Client Name',
            'email' => 'updated@example.com',
        ];

        $response = $this->put(route('clients.update', $client->id), $data);
        
        $response->assertRedirect(route('clients.index'));
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'client_name' => 'Updated Client Name',
        ]);
    }

    /** @test */
    public function it_can_delete_a_client()
    {
        $client = Client::factory()->create();
        
        $response = $this->delete(route('clients.destroy', $client->id));
        
        $response->assertRedirect(route('clients.index'));
        $this->assertSoftDeleted('clients', ['id' => $client->id]);
    }

    /** @test */
    public function it_displays_client_statistics()
    {
        $client = Client::factory()->create();
        TradeMarkTicket::factory()->count(5)->create(['client_id' => $client->id]);
        
        $response = $this->get(route('clients.statistics', $client->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::clients.statistics');
    }

    /** @test */
    public function it_displays_client_country_analysis()
    {
        $client = Client::factory()->create();
        
        $response = $this->get(route('clients.country-analysis', $client->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::clients.country-analysis');
    }

    /** @test */
    public function it_displays_professional_report()
    {
        $client = Client::factory()->create();
        
        $response = $this->get(route('clients.professional-report', $client->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::clients.professional-report');
    }

    /** @test */
    public function it_can_consolidate_duplicate_clients()
    {
        $client1 = Client::factory()->create();
        $client2 = Client::factory()->create();

        $response = $this->post(route('clients.consolidate.merge'), [
            'primary_client_id' => $client1->id,
            'duplicate_client_ids' => [$client2->id],
        ]);

        $response->assertRedirect();
    }

    /** @test */
    public function it_validates_unique_client_code()
    {
        $existingClient = Client::factory()->create(['code' => 'ABC123']);

        $response = $this->post(route('clients.store'), [
            'client_name' => 'New Client',
            'code' => 'ABC123',
        ]);

        $response->assertSessionHasErrors('code');
    }

    /** @test */
    public function it_can_restore_trashed_client()
    {
        $client = Client::factory()->create(['deleted_at' => now()]);
        
        $response = $this->post(route('clients.restore', $client->id));
        
        $response->assertRedirect();
        $this->assertDatabaseHas('clients', [
            'id' => $client->id,
            'deleted_at' => null,
        ]);
    }
}






