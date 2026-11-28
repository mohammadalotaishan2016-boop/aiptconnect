<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Methode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class MethodesControllerTest extends TestCase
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
    public function it_displays_methodes_index_page()
    {
        $response = $this->get(route('methodes.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::methodes.index');
    }

    /** @test */
    public function it_can_create_a_methode()
    {
        $data = [
            'name' => 'Pending Review',
            'color' => '#FF5733',
        ];

        $response = $this->post(route('methodes.store'), $data);
        
        $response->assertRedirect(route('methodes.index'));
        $this->assertDatabaseHas('methodes', [
            '_methode_name' => 'Pending Review',
            'color' => '#FF5733',
        ]);
    }

    /** @test */
    public function it_validates_methode_name_is_required()
    {
        $response = $this->post(route('methodes.store'), []);
        
        $response->assertSessionHasErrors('name');
    }

    /** @test */
    public function it_can_update_a_methode()
    {
        $methode = Methode::factory()->create();
        
        $data = [
            'name' => 'Updated Status Name',
            'color' => '#00FF00',
        ];

        $response = $this->put(route('methodes.update', $methode->id), $data);
        
        $response->assertRedirect(route('methodes.index'));
        $this->assertDatabaseHas('methodes', [
            'id' => $methode->id,
            '_methode_name' => 'Updated Status Name',
        ]);
    }

    /** @test */
    public function it_can_delete_a_methode()
    {
        $methode = Methode::factory()->create();
        
        $response = $this->delete(route('methodes.destroy', $methode->id));
        
        $response->assertRedirect(route('methodes.index'));
        $this->assertDatabaseMissing('methodes', ['id' => $methode->id]);
    }

    /** @test */
    public function it_requires_a_color()
    {
        $response = $this->post(route('methodes.store'), [
            'name' => 'Test Status',
        ]);

        $response->assertSessionHasErrors('color');
    }

    /** @test */
    public function it_displays_the_edit_form_for_an_existing_methode()
    {
        $methode = Methode::factory()->create();

        $response = $this->get(route('methodes.edit', $methode->id));

        $response->assertStatus(200);
        $response->assertViewIs('trademarks::methodes.edit');
        $response->assertViewHas('methode', function ($rows) use ($methode) {
            return (int) $rows->first()->id === (int) $methode->id;
        });
    }
}




