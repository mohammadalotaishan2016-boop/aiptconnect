<?php

namespace Modules\FeeManagement\Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\FeeCategory;
use App\Models\User;
use App\Models\Country;

class OfficialFeeTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $feeType;
    protected $country;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        
        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $this->feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test Fee Type',
            'code' => 'TEST-FEE',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $this->country = Country::first();
    }

    /** @test */
    public function it_can_create_an_official_fee()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'country_id' => $this->country->id,
            'official_body' => 'USPTO',
            'base_amount' => 350.00,
            'currency' => 'USD',
            'exchange_rate' => 3.75,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $this->assertDatabaseHas('official_fees', [
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 350.00,
            'currency' => 'USD',
        ]);
    }

    /** @test */
    public function it_calculates_amount_in_sar_correctly()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'USD',
            'exchange_rate' => 3.75,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $this->assertEquals(375.00, $fee->amount_in_sar);
    }

    /** @test */
    public function it_determines_if_fee_is_current()
    {
        // Current fee
        $currentFee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->subDay(),
            'effective_to' => now()->addMonth(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $this->assertTrue($currentFee->is_current);

        // Future fee
        $futureFee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->addMonth(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $this->assertTrue($futureFee->is_future);
        $this->assertFalse($futureFee->is_current);
    }

    /** @test */
    public function it_scopes_active_fees()
    {
        OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);

        $activeFees = OfficialFee::active()->get();

        $this->assertEquals(1, $activeFees->count());
    }

    /** @test */
    public function it_scopes_current_fees()
    {
        // Current
        OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->subDay(),
            'effective_to' => now()->addMonth(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        // Expired
        OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->subYear(),
            'effective_to' => now()->subMonth(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $currentFees = OfficialFee::current()->get();

        $this->assertEquals(1, $currentFees->count());
    }

    /** @test */
    public function it_has_fee_type_relationship()
    {
        $fee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $this->assertInstanceOf(FeeType::class, $fee->feeType);
        $this->assertEquals($this->feeType->id, $fee->feeType->id);
    }

    /** @test */
    public function it_can_be_superseded()
    {
        $oldFee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 100.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->subYear(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $newFee = OfficialFee::create([
            'fee_type_id' => $this->feeType->id,
            'base_amount' => 150.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $oldFee->update([
            'status' => 'superseded',
            'superseded_by' => $newFee->id,
        ]);

        $this->assertEquals('superseded', $oldFee->status);
        $this->assertEquals($newFee->id, $oldFee->superseded_by);
        $this->assertInstanceOf(OfficialFee::class, $oldFee->supersededBy);
    }
}


