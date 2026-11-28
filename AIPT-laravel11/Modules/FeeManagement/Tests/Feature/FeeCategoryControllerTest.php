<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\FeeCategory;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class FeeCategoryControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        
        // Create permissions
        Permission::create(['name' => 'feemanagement-category-list']);
        Permission::create(['name' => 'feemanagement-category-create']);
        Permission::create(['name' => 'feemanagement-category-edit']);
        Permission::create(['name' => 'feemanagement-category-delete']);
        
        $role = Role::create(['name' => 'Fee Management Admin']);
        $role->givePermissionTo(Permission::all());
        
        $this->user->assignRole($role);
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_can_display_categories_index()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.categories.index'));

        $response->assertStatus(200);
        $response->assertSee('Test Category');
        $response->assertSee('TEST');
    }

    /** @test */
    public function it_can_display_create_form()
    {
        $response = $this->get(route('feemanagement.categories.create'));

        $response->assertStatus(200);
        $response->assertSee('Create Fee Category');
    }

    /** @test */
    public function it_can_create_a_new_category()
    {
        $data = [
            'name' => 'Trademark Services',
            'code' => 'TM',
            'description' => 'Trademark related fees',
            'type' => 'both',
            'is_active' => true,
            'display_order' => 1,
        ];

        $response = $this->post(route('feemanagement.categories.store'), $data);

        $response->assertRedirect(route('feemanagement.categories.index'));
        $response->assertSessionHas('success');
        
        $this->assertDatabaseHas('fee_categories', [
            'name' => 'Trademark Services',
            'code' => 'TM',
        ]);
    }

    /** @test */
    public function it_validates_required_fields_on_create()
    {
        $response = $this->post(route('feemanagement.categories.store'), []);

        $response->assertSessionHasErrors(['name', 'code', 'type']);
    }

    /** @test */
    public function it_validates_unique_code()
    {
        FeeCategory::create([
            'name' => 'First Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.categories.store'), [
            'name' => 'Second Category',
            'code' => 'TEST',
            'type' => 'both',
        ]);

        $response->assertSessionHasErrors(['code']);
    }

    /** @test */
    public function it_can_display_category_details()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'description' => 'Test description',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.categories.show', $category->id));

        $response->assertStatus(200);
        $response->assertSee('Test Category');
        $response->assertSee('Test description');
    }

    /** @test */
    public function it_can_display_edit_form()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.categories.edit', $category->id));

        $response->assertStatus(200);
        $response->assertSee('Edit Fee Category');
        $response->assertSee('Test Category');
    }

    /** @test */
    public function it_can_update_a_category()
    {
        $category = FeeCategory::create([
            'name' => 'Old Name',
            'code' => 'OLD',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $response = $this->put(route('feemanagement.categories.update', $category->id), [
            'name' => 'New Name',
            'code' => 'NEW',
            'type' => 'official',
        ]);

        $response->assertRedirect(route('feemanagement.categories.index'));
        
        $this->assertDatabaseHas('fee_categories', [
            'id' => $category->id,
            'name' => 'New Name',
            'code' => 'NEW',
        ]);
    }

    /** @test */
    public function it_can_delete_a_category_without_fee_types()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $response = $this->delete(route('feemanagement.categories.destroy', $category->id));

        $response->assertRedirect(route('feemanagement.categories.index'));
        $this->assertSoftDeleted('fee_categories', ['id' => $category->id]);
    }

    /** @test */
    public function it_prevents_deleting_category_with_fee_types()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $feeType = \Modules\FeeManagement\Entities\FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test Fee Type',
            'code' => 'TEST-FEE',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $response = $this->delete(route('feemanagement.categories.destroy', $category->id));

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('fee_categories', ['id' => $category->id]);
    }

    /** @test */
    public function it_can_toggle_category_status()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'is_active' => true,
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.categories.toggle-status', $category->id));

        $response->assertRedirect();
        
        $category->refresh();
        $this->assertFalse($category->is_active);
    }

    /** @test */
    public function unauthenticated_users_cannot_access_categories()
    {
        auth()->logout();

        $response = $this->get(route('feemanagement.categories.index'));

        $response->assertRedirect(route('login'));
    }
}








