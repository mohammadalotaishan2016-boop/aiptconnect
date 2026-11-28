<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\FeeCategory;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class AttorneyFeeControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $feeType;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        
        Permission::create(['name' => 'feemanagement-attorney-list']);
        Permission::create(['name' => 'feemanagement-attorney-create']);
        Permission::create(['name' => 'feemanagement-attorney-edit']);
        Permission::create(['name' => 'feemanagement-attorney-delete']);
        Permission::create(['name' => 'feemanagement-attorney-approve']);
        
        $role = Role::create(['name' => 'Fee Management Admin']);
        $role->givePermissionTo(Permission::all());
        
        $this->user->assignRole($role);
        $this->actingAs($this->user);

        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'attorney',
            'created_by' => $this->user->id,
        ]);

        $this->feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Search Fee',
            'code' => 'SEARCH',
            'classification' => 'attorney',
            'created_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_can_display_attorney_fees_index()
    {
        $fee = AttorneyFee::create([
            'fee_type_id' => $this->feeType->id,
            'service_tier' => 'Premium',
            'pricing_model' => 'fixed',
            'base_amount' => 3500.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.attorney-fees.index'));

        $response->assertStatus(200);
        $response->assertSee('Premium');
        $response->assertSee('3,500.00');
    }

    /** @test */
    public function it_can_create_a_fixed_price_attorney_fee()
    {
        $data = [
            'fee_type_id' => $this->feeType->id,
            'service_tier' => 'Standard',
            'pricing_model' => 'fixed',
            'base_amount' => 2000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.00000000,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
            'is_negotiable' => true,
        ];

        $response = $this->post(route('feemanagement.attorney-fees.store'), $data);

        $response->assertRedirect(route('feemanagement.attorney-fees.index'));
        
        $this->assertDatabaseHas('attorney_fees', [
            'service_tier' => 'Standard',
            'pricing_model' => 'fixed',
            'base_amount' => 2000.00,
        ]);
    }

    /** @test */
    public function it_can_create_an_hourly_rate_attorney_fee()
    {
        $data = [
            'fee_type_id' => $this->feeType->id,
            'pricing_model' => 'hourly',
            'base_amount' => 2500.00,
            'hourly_rate' => 500.00,
            'estimated_hours' => 5,
            'currency' => 'SAR',
            'exchange_rate' => 1.00000000,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ];

        $response = $this->post(route('feemanagement.attorney-fees.store'), $data);

        $response->assertRedirect(route('feemanagement.attorney-fees.index'));
        
        $this->assertDatabaseHas('attorney_fees', [
            'pricing_model' => 'hourly',
            'hourly_rate' => 500.00,
            'estimated_hours' => 5,
        ]);
    }

    /** @test */
    public function it_validates_hourly_rate_when_pricing_model_is_hourly()
    {
        $response = $this->post(route('feemanagement.attorney-fees.store'), [
            'fee_type_id' => $this->feeType->id,
            'pricing_model' => 'hourly',
            'base_amount' => 2500.00,
            // Missing hourly_rate
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['hourly_rate']);
    }

    /** @test */
    public function it_can_update_an_attorney_fee()
    {
        $fee = AttorneyFee::create([
            'fee_type_id' => $this->feeType->id,
            'pricing_model' => 'fixed',
            'base_amount' => 2000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $response = $this->put(route('feemanagement.attorney-fees.update', $fee->id), [
            'fee_type_id' => $this->feeType->id,
            'pricing_model' => 'fixed',
            'base_amount' => 2500.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertRedirect(route('feemanagement.attorney-fees.index'));
        
        $this->assertDatabaseHas('attorney_fees', [
            'id' => $fee->id,
            'base_amount' => 2500.00,
        ]);
    }

    /** @test */
    public function it_can_approve_an_attorney_fee()
    {
        $fee = AttorneyFee::create([
            'fee_type_id' => $this->feeType->id,
            'pricing_model' => 'fixed',
            'base_amount' => 2000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.attorney-fees.approve', $fee->id));

        $response->assertRedirect();
        
        $fee->refresh();
        $this->assertEquals('active', $fee->status);
        $this->assertNotNull($fee->approved_at);
    }

    /** @test */
    public function it_filters_by_pricing_model()
    {
        AttorneyFee::create([
            'fee_type_id' => $this->feeType->id,
            'pricing_model' => 'fixed',
            'base_amount' => 2000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        AttorneyFee::create([
            'fee_type_id' => $this->feeType->id,
            'pricing_model' => 'hourly',
            'base_amount' => 500.00,
            'hourly_rate' => 500.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.attorney-fees.index', [
            'pricing_model' => 'fixed'
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_filters_by_service_tier()
    {
        AttorneyFee::create([
            'fee_type_id' => $this->feeType->id,
            'service_tier' => 'Premium',
            'pricing_model' => 'fixed',
            'base_amount' => 3500.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.attorney-fees.index', [
            'service_tier' => 'Premium'
        ]));

        $response->assertStatus(200);
    }
}








