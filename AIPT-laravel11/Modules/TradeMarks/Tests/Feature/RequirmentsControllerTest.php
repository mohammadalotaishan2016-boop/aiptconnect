<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Requirments;
use App\Models\Country;
use App\Models\Procedure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class RequirmentsControllerTest extends TestCase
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
    public function it_displays_requirements_index_page()
    {
        $response = $this->get(route('requirments.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::requirments.index');
    }

    /** @test */
    public function it_displays_requirement_create_form()
    {
        $response = $this->get(route('requirments.create'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::requirments.create');
        $response->assertViewHas(['countries', 'procedures']);
    }

    /** @test */
    public function it_can_create_a_requirement()
    {
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create(['methode_id' => 2646]);

        $data = [
            'procedure_id' => $procedure->id,
            'country_id' => $country->id,
            'Requirements' => '<p>Test requirement content</p>',
        ];

        $response = $this->post(route('requirments.store'), $data);
        
        $response->assertRedirect(route('requirments.index'));
        $this->assertDatabaseHas('requirments', [
            'procedure_id' => $procedure->id,
            'country_id' => $country->id,
        ]);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $response = $this->post(route('requirments.store'), []);
        
        $response->assertSessionHasErrors(['procedure_id', 'country_id', 'Requirements']);
    }

    /** @test */
    public function it_displays_requirement_show_page()
    {
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create();
        $requirement = Requirments::factory()->create([
            'country_id' => $country->id,
            'procedure_id' => $procedure->id,
        ]);
        
        $response = $this->get(route('requirments.show', $requirement->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::requirments.show');
        $response->assertViewHas('requirments');
    }

    /** @test */
    public function it_can_update_a_requirement()
    {
        $requirement = Requirments::factory()->create();
        
        $data = [
            'procedure_id' => $requirement->procedure_id,
            'country_id' => $requirement->country_id,
            'Requirements' => '<p>Updated content</p>',
        ];

        $response = $this->put(route('requirments.update', $requirement->id), $data);
        
        $response->assertRedirect(route('requirments.index'));
        $this->assertDatabaseHas('requirments', [
            'id' => $requirement->id,
        ]);
    }

    /** @test */
    public function it_can_delete_a_requirement()
    {
        $requirement = Requirments::factory()->create();
        
        $response = $this->delete(route('requirments.destroy', $requirement->id));
        
        $response->assertRedirect(route('requirments.index'));
        $this->assertDatabaseMissing('requirments', ['id' => $requirement->id]);
    }

    /** @test */
    public function it_displays_requirement_selection_page()
    {
        $response = $this->get(route('requirments.select'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::requirments.select');
        $response->assertViewHas(['countries', 'procedures']);
    }

    /** @test */
    public function it_can_filter_requirements_by_procedure_and_country()
    {
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create();
        $requirement = Requirments::factory()->create([
            'country_id' => $country->id,
            'procedure_id' => $procedure->id,
        ]);

        $response = $this->get(route('requirments.result', [
            'procedures' => $procedure->id,
            'countries' => $country->id,
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_returns_error_if_no_requirement_found()
    {
        $country = Country::factory()->create();
        $procedure = Procedure::factory()->create();

        $response = $this->get(route('requirments.result', [
            'procedures' => $procedure->id,
            'countries' => $country->id,
        ]));

        $response->assertRedirect();
        $response->assertSessionHas('error');
    }

    /** @test */
    public function it_validates_procedure_exists()
    {
        $response = $this->post(route('requirments.store'), [
            'procedure_id' => 99999,
            'country_id' => 1,
            'Requirements' => 'Test',
        ]);

        $response->assertSessionHasErrors('procedure_id');
    }

    /** @test */
    public function it_validates_country_exists()
    {
        $procedure = Procedure::factory()->create();
        
        $response = $this->post(route('requirments.store'), [
            'procedure_id' => $procedure->id,
            'country_id' => 99999,
            'Requirements' => 'Test',
        ]);

        $response->assertSessionHasErrors('country_id');
    }
}






