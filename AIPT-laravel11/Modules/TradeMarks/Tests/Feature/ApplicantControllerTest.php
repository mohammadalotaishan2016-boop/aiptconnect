<?php

namespace Modules\TradeMarks\Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Applicant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class ApplicantControllerTest extends TestCase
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
    public function it_displays_applicants_index_page()
    {
        $response = $this->get(route('trademarks.applicants.index'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::applicants.index');
    }

    /** @test */
    public function it_displays_applicant_create_form()
    {
        $response = $this->get(route('trademarks.applicants.create'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::applicants.create');
    }

    /** @test */
    public function it_can_create_an_applicant()
    {
        $data = [
            'name_en' => 'John Doe',
            'address_en' => '123 Street',
        ];

        $response = $this->post(route('trademarks.applicants.store'), $data);
        
        $response->assertRedirect(route('trademarks.applicants.index'));
        $this->assertDatabaseHas('applicants', [
            'name' => 'John Doe',
        ]);
    }

    /** @test */
    public function it_validates_applicant_name_is_required()
    {
        $response = $this->post(route('trademarks.applicants.store'), [
            'name_en' => '',
        ]);

        $response->assertSessionHasErrors('name_en');
    }

    /** @test */
    public function it_displays_applicant_show_page()
    {
        $applicant = Applicant::factory()->create();
        
        $response = $this->get(route('trademarks.applicants.show', $applicant->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::applicants.show');
    }

    /** @test */
    public function it_displays_applicant_edit_form()
    {
        $applicant = Applicant::factory()->create();
        
        $response = $this->get(route('trademarks.applicants.edit', $applicant->id));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::applicants.edit');
        $response->assertViewHas('applicant');
    }

    /** @test */
    public function it_can_update_an_applicant()
    {
        $applicant = Applicant::factory()->create();
        
        $data = [
            'name_en' => 'Updated Name',
        ];

        $response = $this->put(route('trademarks.applicants.update', $applicant->id), $data);
        
        $response->assertRedirect(route('trademarks.applicants.index'));
        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'name' => 'Updated Name',
        ]);
    }

    /** @test */
    public function it_can_soft_delete_an_applicant()
    {
        $applicant = Applicant::factory()->create();
        
        $response = $this->delete(route('trademarks.applicants.destroy', $applicant->id));
        
        $response->assertRedirect(route('trademarks.applicants.index'));
        $this->assertSoftDeleted('applicants', ['id' => $applicant->id]);
    }

    /** @test */
    public function it_displays_trashed_applicants()
    {
        Applicant::factory()->create(['deleted_at' => now()]);
        
        $response = $this->get(route('trademarks.applicants.trashed'));
        
        $response->assertStatus(200);
        $response->assertViewIs('trademarks::applicants.trashed');
    }

    /** @test */
    public function it_can_restore_trashed_applicant()
    {
        $applicant = Applicant::factory()->create(['deleted_at' => now()]);
        
        $response = $this->post(route('trademarks.applicants.restore', $applicant->id));
        
        $response->assertRedirect(route('trademarks.applicants.trashed'));
        $this->assertDatabaseHas('applicants', [
            'id' => $applicant->id,
            'deleted_at' => null,
        ]);
    }

    /** @test */
    public function it_can_force_delete_an_applicant()
    {
        $applicant = Applicant::factory()->create(['deleted_at' => now()]);
        
        $response = $this->delete(route('trademarks.applicants.forceDelete', $applicant->id));
        
        $response->assertRedirect(route('trademarks.applicants.trashed'));
        $this->assertDatabaseMissing('applicants', ['id' => $applicant->id]);
    }

    /** @test */
    public function it_validates_applicant_code_length()
    {
        $response = $this->post(route('trademarks.applicants.store'), [
            'name_en' => 'Test',
            'code' => str_repeat('X', 33),
        ]);

        $response->assertSessionHasErrors('code');
    }

    /** @test */
    public function it_can_consolidate_duplicate_applicants()
    {
        $applicant1 = Applicant::factory()->create();
        $applicant2 = Applicant::factory()->create();

        $response = $this->post(route('trademarks.applicants.consolidate.store'), [
            'target_applicant_id' => $applicant1->id,
            'source_applicant_ids' => [$applicant2->id],
        ]);

        $response->assertRedirect(route('trademarks.applicants.index'));
    }
}




