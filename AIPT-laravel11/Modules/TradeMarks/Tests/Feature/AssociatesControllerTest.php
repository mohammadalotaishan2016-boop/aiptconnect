<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Associate;
use App\Models\Country;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class AssociatesControllerTest extends TestCase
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
    public function it_displays_associates_index_page()
    {
        $response = $this->get(route('associates.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::associates.index');
    }

    /** @test */
    public function it_can_create_an_associate()
    {
        $country = Country::factory()->create();
        $data = [
            'name' => 'Law Firm ABC',
            'country' => $country->id,
        ];

        $response = $this->post(route('associates.store'), $data);
        
        $response->assertRedirect(route('associates.index'));
        $this->assertDatabaseHas('associates', [
            'associate_name' => 'Law Firm ABC',
        ]);
    }

    /** @test */
    public function it_validates_associate_name_is_required()
    {
        $country = Country::factory()->create();
        $response = $this->post(route('associates.store'), [
            'name' => '',
            'country' => $country->id,
        ]);

        $response->assertSessionHasErrors('associate_name');
    }

    /** @test */
    public function it_can_update_an_associate()
    {
        $associate = Associate::factory()->create();
        
        $data = [
            'name' => 'Updated Associate Name',
            'country' => $associate->country_id,
        ];

        $response = $this->put(route('associates.update', $associate->id), $data);
        
        $response->assertRedirect(route('associates.index'));
        $this->assertDatabaseHas('associates', [
            'id' => $associate->id,
            'associate_name' => 'Updated Associate Name',
        ]);
    }

    /** @test */
    public function it_can_delete_an_associate()
    {
        $associate = Associate::factory()->create();
        
        $response = $this->delete(route('associates.destroy', $associate->id));
        
        $response->assertRedirect(route('associates.index'));
        $this->assertSoftDeleted('associates', ['id' => $associate->id]);
    }

    /** @test */
    public function it_can_restore_trashed_associate()
    {
        $associate = Associate::factory()->create(['deleted_at' => now()]);
        
        $response = $this->post(route('associates.restore', $associate->id));
        
        $response->assertRedirect();
        $this->assertDatabaseHas('associates', [
            'id' => $associate->id,
            'deleted_at' => null,
        ]);
    }

    /** @test */
    public function it_can_force_delete_associate()
    {
        $associate = Associate::factory()->create(['deleted_at' => now()]);
        
        $response = $this->delete(route('associates.forceDelete', $associate->id));
        
        $response->assertRedirect();
        $this->assertDatabaseMissing('associates', ['id' => $associate->id]);
    }

    /** @test */
    public function it_can_consolidate_duplicate_associates()
    {
        $associate1 = Associate::factory()->create();
        $associate2 = Associate::factory()->create();

        $response = $this->post(route('associates.consolidate'), [
            'target_associate_id' => $associate1->id,
            'source_associate_ids' => [$associate2->id],
        ]);

        $response->assertRedirect();
    }

    /** @test */
    public function it_validates_associate_code_length()
    {
        $country = Country::factory()->create();
        $response = $this->post(route('associates.store'), [
            'name' => 'Test Associate',
            'country' => $country->id,
            'code' => str_repeat('X', 33),
        ]);

        $response->assertSessionHasErrors('code');
    }
}





