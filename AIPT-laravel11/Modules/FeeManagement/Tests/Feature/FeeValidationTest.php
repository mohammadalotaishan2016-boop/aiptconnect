<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class FeeValidationTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        
        Permission::create(['name' => 'feemanagement-category-create']);
        Permission::create(['name' => 'feemanagement-official-create']);
        Permission::create(['name' => 'feemanagement-attorney-create']);
        
        $role = Role::create(['name' => 'Admin']);
        $role->givePermissionTo(Permission::all());
        
        $this->user->assignRole($role);
        $this->actingAs($this->user);
    }

    /** @test */
    public function category_name_is_required()
    {
        $response = $this->post(route('feemanagement.categories.store'), [
            'code' => 'TEST',
            'type' => 'both',
        ]);

        $response->assertSessionHasErrors(['name']);
    }

    /** @test */
    public function category_code_must_be_unique()
    {
        FeeCategory::create([
            'name' => 'First',
            'code' => 'UNIQUE',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.categories.store'), [
            'name' => 'Second',
            'code' => 'UNIQUE',
            'type' => 'both',
        ]);

        $response->assertSessionHasErrors(['code']);
    }

    /** @test */
    public function category_type_must_be_valid()
    {
        $response = $this->post(route('feemanagement.categories.store'), [
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'invalid_type',
        ]);

        $response->assertSessionHasErrors(['type']);
    }

    /** @test */
    public function fee_amount_cannot_be_negative()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test',
            'code' => 'TEST',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.official-fees.store'), [
            'fee_type_id' => $feeType->id,
            'base_amount' => -100.00, // Negative
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['base_amount']);
    }

    /** @test */
    public function effective_to_must_be_after_effective_from()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test',
            'code' => 'TEST',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.official-fees.store'), [
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'effective_to' => now()->subDay()->format('Y-m-d'), // Before start
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['effective_to']);
    }

    /** @test */
    public function currency_code_must_be_exactly_3_characters()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test',
            'code' => 'TEST',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.official-fees.store'), [
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'INVALID', // 7 characters
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['currency']);
    }

    /** @test */
    public function source_url_must_be_valid_url()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test',
            'code' => 'TEST',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.official-fees.store'), [
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
            'source_url' => 'not-a-valid-url',
        ]);

        $response->assertSessionHasErrors(['source_url']);
    }

    /** @test */
    public function minimum_amount_cannot_exceed_base_amount()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'attorney',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test',
            'code' => 'TEST',
            'classification' => 'attorney',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.attorney-fees.store'), [
            'fee_type_id' => $feeType->id,
            'pricing_model' => 'fixed',
            'base_amount' => 1000.00,
            'minimum_amount' => 1500.00, // Exceeds base
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['minimum_amount']);
    }

    /** @test */
    public function maximum_amount_cannot_be_less_than_base_amount()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'attorney',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test',
            'code' => 'TEST',
            'classification' => 'attorney',
            'created_by' => $this->user->id,
        ]);

        $response = $this->post(route('feemanagement.attorney-fees.store'), [
            'fee_type_id' => $feeType->id,
            'pricing_model' => 'fixed',
            'base_amount' => 2000.00,
            'maximum_amount' => 1000.00, // Less than base
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->format('Y-m-d'),
            'status' => 'draft',
        ]);

        $response->assertSessionHasErrors(['maximum_amount']);
    }
}








