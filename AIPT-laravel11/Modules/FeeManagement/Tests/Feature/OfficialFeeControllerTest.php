<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\FeeCategory;
use App\Models\User;
use App\Models\Country;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class OfficialFeeControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $feeType;
    protected $country;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        
        // Create permissions
        Permission::create(['name' => 'feemanagement-official-list']);
        Permission::create(['name' => 'feemanagement-official-create']);
        Permission::create(['name' => 'feemanagement-official-edit']);
        Permission::create(['name' => 'feemanagement-official-delete']);
        Permission::create(['name' => 'feemanagement-official-approve']);
        
        $role = Role::create(['name' => 'Fee Management Admin']);
        $role->givePermissionTo(Permission::all());
        
        $this->user->assignRole($role);
        $this->actingAs($this->user);

        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $this->feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Filing Fee',
            'code' => 'FILING',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $this->country = Country::first();
    }

    /** @test */
    public function it_can_display_official_fees_index()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'country_id' => $this->country->id,
            'official_body' => 'USPTO',
            'base_amount' => 350.00,
            'currency' => 'USD',
            'exchange_rate' => 3.75,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.official-fees.index'));

        $response->assertStatus(200);
        $response->assertSee('USPTO');
        $response->assertSee('350.00');
    }

    /** @test */
    public function it_can_display_create_form()
    {
        $response = $this->get(route('feemanagement.official-fees.create'));

        $response->assertStatus(200);
        $response->assertSee('Create Official Fee');
    }

    /** @test */
    public function it_can_create_an_official_fee()
    {
        $data = [
            'fee_type_id' => $this->feeType->id,
            'country_id' => $this->country->id,
            'official_body' => 'SAIP',
            'jurisdiction' => 'Federal',
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.00000000,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
            'reference_number' => 'REF-2025-001',
        ];

        $response = $this->post(route('feemanagement.official-fees.store'), $data);

        $response->assertRedirect(route('feemanagement.official-fees.index'));
        $response->assertSessionHas('success');
        
        $this->assertDatabaseHas('official_fees', [
            'official_body' => 'SAIP',
            'base_amount' => 1000.00,
        ]);
    }

    /** @test */
    public function it_validates_required_fields()
    {
        $response = $this->post(route('feemanagement.official-fees.store'), []);

        $response->assertSessionHasErrors([
            'fee_type_id',
            'base_amount',
            'currency',
            'exchange_rate',
            'effective_from',
            'status',
        ]);
    }

    /** @test */
    public function it_validates_exchange_rate_minimum()
    {
        $response = $this->post(route('feemanagement.official-fees.store'), [
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 0, // Invalid
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['exchange_rate']);
    }

    /** @test */
    public function it_can_display_fee_details()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'country_id' => $this->country->id,
            'official_body' => 'SAIP',
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.official-fees.show', $fee->id));

        $response->assertStatus(200);
        $response->assertSee('SAIP');
        $response->assertSee('1,000.00');
    }

    /** @test */
    public function it_can_update_an_official_fee()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'country_id' => $this->country->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $response = $this->put(route('feemanagement.official-fees.update', $fee->id), [
            'fee_type_id' => $this->feeType->id,
            'country_id' => $this->country->id,
            'base_amount' => 1200.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertRedirect(route('feemanagement.official-fees.index'));
        
        $this->assertDatabaseHas('official_fees', [
            'id' => $fee->id,
            'base_amount' => 1200.00,
        ]);
    }

    /** @test */
    public function it_can_approve_an_official_fee()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.official-fees.approve', $fee->id));

        $response->assertRedirect();
        
        $fee->refresh();
        $this->assertEquals('active', $fee->status);
        $this->assertNotNull($fee->approved_at);
        $this->assertEquals($this->user->id, $fee->approved_by);
    }

    /** @test */
    public function it_can_supersede_an_official_fee()
    {
        $oldFee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->subYear(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $newFee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1200.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.official-fees.supersede', $oldFee->id), [
            'new_fee_id' => $newFee->id,
            'reason' => 'Updated rate for 2025',
        ]);

        $response->assertRedirect();
        
        $oldFee->refresh();
        $this->assertEquals('superseded', $oldFee->status);
        $this->assertEquals($newFee->id, $oldFee->superseded_by);
    }

    /** @test */
    public function it_filters_fees_by_country()
    {
        $country1 = Country::skip(0)->first();
        $country2 = Country::skip(1)->first();

        OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'country_id' => $country1->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.official-fees.index', [
            'country_id' => $country1->id
        ]));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_filters_fees_by_status()
    {
        OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1200.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $response = $this->get(route('feemanagement.official-fees.index', ['status' => 'active']));

        $response->assertStatus(200);
    }

    /** @test */
    public function it_logs_fee_creation_in_history()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $this->post(route('feemanagement.official-fees.store'), [
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 1500.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $this->assertDatabaseHas('fee_histories', [
            'model_type' => OfficialFee::class,
            'action' => 'created',
            'performed_by' => $this->user->id,
        ]);
    }
}








