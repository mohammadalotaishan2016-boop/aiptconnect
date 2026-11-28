<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Procedure;
use App\Models\Methode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ProceduresControllerTest extends TestCase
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
    public function it_displays_procedures_index_page()
    {
        $response = $this->get(route('procedures.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::procedures.index');
    }

    /** @test */
    public function it_can_create_a_procedure()
    {
        $methode = Methode::factory()->create();

        $data = [
            'name' => 'New Procedure',
            'methodes' => $methode->id,
        ];

        $response = $this->post(route('procedures.store'), $data);
        
        $response->assertRedirect(route('procedures.index'));
        $this->assertDatabaseHas('procedures', [
            'procedure_name' => 'New Procedure',
        ]);
    }

    /** @test */
    public function it_validates_procedure_name_is_required()
    {
        $response = $this->post(route('procedures.store'), []);
        
        $response->assertSessionHasErrors('name');
    }

    /** @test */
    public function it_can_update_a_procedure()
    {
        $procedure = Procedure::factory()->create();
        
        $data = [
            'name' => 'Updated Procedure',
            'methodes' => $procedure->methode_id,
        ];

        $response = $this->put(route('procedures.update', $procedure->id), $data);
        
        $response->assertRedirect(route('procedures.index'));
        $this->assertDatabaseHas('procedures', [
            'id' => $procedure->id,
            'procedure_name' => 'Updated Procedure',
        ]);
    }

    /** @test */
    public function it_can_delete_a_procedure()
    {
        $procedure = Procedure::factory()->create();
        
        $response = $this->delete(route('procedures.destroy', $procedure->id));
        
        $response->assertRedirect(route('procedures.index'));
        $this->assertSoftDeleted('procedures', ['id' => $procedure->id]);
    }

    /** @test */
    public function it_can_restore_trashed_procedure()
    {
        $procedure = Procedure::factory()->create(['deleted_at' => now()]);
        
        $response = $this->post(route('procedures.restore', $procedure->id));
        
        $response->assertRedirect();
        $this->assertDatabaseHas('procedures', [
            'id' => $procedure->id,
            'deleted_at' => null,
        ]);
    }

    /** @test */
    public function it_validates_methode_id_exists()
    {
        $response = $this->post(route('procedures.store'), [
            'name' => 'Test Procedure',
            'methodes' => 99999,
        ]);

        $response->assertSessionHasErrors('methodes');
    }
}





