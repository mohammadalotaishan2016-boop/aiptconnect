<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\FeeSchedule;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\Accounting\Entities\Client;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class FeeScheduleControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $category;
    protected $client;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        
        Permission::create(['name' => 'feemanagement-schedule-list']);
        Permission::create(['name' => 'feemanagement-schedule-create']);
        Permission::create(['name' => 'feemanagement-schedule-edit']);
        Permission::create(['name' => 'feemanagement-schedule-delete']);
        
        $role = Role::create(['name' => 'Fee Management Admin']);
        $role->givePermissionTo(Permission::all());
        
        $this->user->assignRole($role);
        $this->actingAs($this->user);

        $this->category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $this->client = Client::create([
            'reference' => 'CLI-001',
            'name' => 'Test Client',
            'added_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_can_display_schedules_index()
    {
        $schedule = FeeSchedule::create([
            'name' => 'Standard Schedule',
            'code' => 'STD-2025',
            'category_id' => $this->category->id,
            'schedule_type' => 'standard',
            'valid_from' => now(),
            'is_active' => true,
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.schedules.index'));

        $response->assertStatus(200);
        $response->assertSee('Standard Schedule');
    }

    /** @test */
    public function it_can_create_a_fee_schedule()
    {
        $data = [
            'name' => 'Corporate Schedule',
            'code' => 'CORP-2025',
            'description' => 'Special pricing for corporate clients',
            'category_id' => $this->category->id,
            'schedule_type' => 'contract',
            'client_id' => $this->client->id,
            'valid_from' => now()->format('Y-m-d'),
            'is_active' => true,
            'priority' => 10,
        ];

        $response = $this->post(route('feemanagement.schedules.store'), $data);

        $response->assertRedirect(route('feemanagement.schedules.index'));
        
        $this->assertDatabaseHas('fee_schedules', [
            'name' => 'Corporate Schedule',
            'code' => 'CORP-2025',
            'client_id' => $this->client->id,
        ]);
    }

    /** @test */
    public function it_validates_unique_schedule_code()
    {
        FeeSchedule::create([
            'name' => 'First Schedule',
            'code' => 'TEST-2025',
            'schedule_type' => 'standard',
            'valid_from' => now(),
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.schedules.store'), [
            'name' => 'Second Schedule',
            'code' => 'TEST-2025', // Duplicate
            'schedule_type' => 'standard',
            'valid_from' => now()->format('Y-m-d'),
        ]);

        $response->assertSessionHasErrors(['code']);
    }

    /** @test */
    public function it_can_create_client_specific_schedule()
    {
        $data = [
            'name' => 'VIP Client Schedule',
            'code' => 'VIP-2025',
            'schedule_type' => 'custom',
            'client_id' => $this->client->id,
            'valid_from' => now()->format('Y-m-d'),
            'is_active' => true,
        ];

        $response = $this->post(route('feemanagement.schedules.store'), $data);

        $response->assertRedirect(route('feemanagement.schedules.index'));
        
        $this->assertDatabaseHas('fee_schedules', [
            'client_id' => $this->client->id,
            'schedule_type' => 'custom',
        ]);
    }

    /** @test */
    public function it_can_update_a_schedule()
    {
        $schedule = FeeSchedule::create([
            'name' => 'Old Name',
            'code' => 'OLD-2025',
            'schedule_type' => 'standard',
            'valid_from' => now(),
            'created_by' => $this->user->id,
        ]);

        $response = $this->put(route('feemanagement.schedules.update', $schedule->id), [
            'name' => 'New Name',
            'code' => 'NEW-2025',
            'schedule_type' => 'promotional',
            'valid_from' => now()->format('Y-m-d'),
        ]);

        $response->assertRedirect(route('feemanagement.schedules.index'));
        
        $this->assertDatabaseHas('fee_schedules', [
            'id' => $schedule->id,
            'name' => 'New Name',
        ]);
    }

    /** @test */
    public function it_filters_by_schedule_type()
    {
        FeeSchedule::create([
            'name' => 'Standard',
            'code' => 'STD-2025',
            'schedule_type' => 'standard',
            'valid_from' => now(),
            'created_by' => $this->user->id,
        ]);

        FeeSchedule::create([
            'name' => 'Promotional',
            'code' => 'PROMO-2025',
            'schedule_type' => 'promotional',
            'valid_from' => now(),
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.schedules.index', [
            'schedule_type' => 'promotional'
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_can_delete_a_schedule_without_applications()
    {
        $schedule = FeeSchedule::create([
            'name' => 'Test Schedule',
            'code' => 'TEST-2025',
            'schedule_type' => 'standard',
            'valid_from' => now(),
            'created_by' => $this->user->id,
        ]);

        $response = $this->delete(route('feemanagement.schedules.destroy', $schedule->id));

        $response->assertRedirect(route('feemanagement.schedules.index'));
        $this->assertSoftDeleted('fee_schedules', ['id' => $schedule->id]);
    }
}








