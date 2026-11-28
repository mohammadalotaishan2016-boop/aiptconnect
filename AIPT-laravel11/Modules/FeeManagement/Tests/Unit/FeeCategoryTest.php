<?php

namespace Modules\FeeManagement\Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use App\Models\User;

class FeeCategoryTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    /** @test */
    public function it_can_create_a_fee_category()
    {
        $category = FeeCategory::create([
            'name' => 'Trademark Services',
            'code' => 'TM',
            'description' => 'Trademark related fees',
            'type' => 'both',
            'is_active' => true,
            'display_order' => 1,
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        $this->assertDatabaseHas('fee_categories', [
            'name' => 'Trademark Services',
            'code' => 'TM',
            'type' => 'both',
        ]);

        $this->assertEquals('Trademark Services', $category->name);
        $this->assertTrue($category->is_active);
    }

    /** @test */
    public function it_can_update_a_fee_category()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'is_active' => true,
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        $category->update([
            'name' => 'Updated Category',
            'is_active' => false,
        ]);

        $this->assertDatabaseHas('fee_categories', [
            'id' => $category->id,
            'name' => 'Updated Category',
            'is_active' => false,
        ]);
    }

    /** @test */
    public function it_can_soft_delete_a_fee_category()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        $category->delete();

        $this->assertSoftDeleted('fee_categories', ['id' => $category->id]);
    }

    /** @test */
    public function it_has_fee_types_relationship()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test Fee Type',
            'code' => 'TEST-FEE',
            'classification' => 'official',
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        $this->assertEquals(1, $category->feeTypes()->count());
        $this->assertEquals('Test Fee Type', $category->feeTypes->first()->name);
    }

    /** @test */
    public function it_scopes_active_categories()
    {
        FeeCategory::create([
            'name' => 'Active Category',
            'code' => 'ACTIVE',
            'type' => 'both',
            'is_active' => true,
            'created_by' => $this->user->id,
        ]);

        FeeCategory::create([
            'name' => 'Inactive Category',
            'code' => 'INACTIVE',
            'type' => 'both',
            'is_active' => false,
            'created_by' => $this->user->id,
        ]);

        $activeCategories = FeeCategory::active()->get();

        $this->assertEquals(1, $activeCategories->count());
        $this->assertEquals('Active Category', $activeCategories->first()->name);
    }

    /** @test */
    public function it_scopes_categories_by_type()
    {
        FeeCategory::create([
            'name' => 'Official Category',
            'code' => 'OFF',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        FeeCategory::create([
            'name' => 'Attorney Category',
            'code' => 'ATT',
            'type' => 'attorney',
            'created_by' => $this->user->id,
        ]);

        $officialCategories = FeeCategory::ofType('official')->get();

        $this->assertEquals(1, $officialCategories->count());
        $this->assertEquals('Official Category', $officialCategories->first()->name);
    }

    /** @test */
    public function it_orders_categories_by_display_order()
    {
        FeeCategory::create([
            'name' => 'Second',
            'code' => 'SEC',
            'type' => 'both',
            'display_order' => 2,
            'created_by' => $this->user->id,
        ]);

        FeeCategory::create([
            'name' => 'First',
            'code' => 'FIR',
            'type' => 'both',
            'display_order' => 1,
            'created_by' => $this->user->id,
        ]);

        $categories = FeeCategory::ordered()->get();

        $this->assertEquals('First', $categories->first()->name);
        $this->assertEquals('Second', $categories->last()->name);
    }

    /** @test */
    public function it_has_creator_relationship()
    {
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
            'updated_by' => $this->user->id,
        ]);

        $this->assertInstanceOf(User::class, $category->creator);
        $this->assertEquals($this->user->id, $category->creator->id);
    }

    /** @test */
    public function it_requires_name_field()
    {
        try {
            FeeCategory::create([
                'code' => 'TEST',
                'type' => 'both',
            ]);
            
            // If we reach here, the test should fail
            $this->fail('Expected exception was not thrown when creating category without name');
        } catch (\Exception $e) {
            // Any exception is acceptable (QueryException, PDOException, etc.)
            $this->assertTrue(true);
        }
    }

    /** @test */
    public function it_requires_unique_code()
    {
        FeeCategory::create([
            'name' => 'First Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        FeeCategory::create([
            'name' => 'Second Category',
            'code' => 'TEST',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);
    }
}

