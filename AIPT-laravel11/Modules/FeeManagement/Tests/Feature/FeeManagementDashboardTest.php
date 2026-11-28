<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeSchedule;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class FeeManagementDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        
        Permission::create(['name' => 'feemanagement-dashboard-view']);
        
        $role = Role::create(['name' => 'Fee Management Admin']);
        $role->givePermissionTo(Permission::all());
        
        $this->user->assignRole($role);
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_displays_dashboard_with_statistics()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test Fee',
            'code' => 'TEST-FEE',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.index'));

        $response->assertStatus(200);
        $response->assertSee('Fee Management Dashboard');
        $response->assertSee('Official Fees');
        $response->assertSee('Attorney Fees');
    }

    /** @test */
    public function it_shows_pending_approvals_count()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test Fee',
            'code' => 'TEST',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        // Create draft fees (pending approval)
        OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.index'));

        $response->assertStatus(200);
        $response->assertSee('Pending Approvals');
    }

    /** @test */
    public function it_displays_pending_approvals_page()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test Fee',
            'code' => 'TEST',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.pending-approvals'));

        $response->assertStatus(200);
        $response->assertSee('Pending Approvals');
    }

    /** @test */
    public function it_can_search_fees()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'USPTO Filing',
            'code' => 'USPTO',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'official_body' => 'USPTO',
            'base_amount' => 350.00,
            'currency' => 'USD',
            'exchange_rate' => 3.75,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.search', [
            'query' => 'USPTO',
            'type' => 'official'
        ]));

        $response->assertStatus(200);
        $response->assertSee('USPTO');
    }

    /** @test */
    public function it_validates_search_query_length()
    {
        $response = $this->get(route('feemanagement.search', [
            'query' => 'a' // Too short
        ]));

        $response->assertSessionHasErrors(['query']);
    }
}








