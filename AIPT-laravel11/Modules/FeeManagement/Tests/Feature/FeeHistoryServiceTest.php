<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeHistory;
use Modules\FeeManagement\Services\FeeHistoryService;
use App\Models\User;

class FeeHistoryServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $officialFee;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $category = FeeCategory::create([
            'name' => 'Test Category',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test Fee',
            'code' => 'TEST-FEE',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $this->officialFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'draft',
            'created_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_logs_fee_creation()
    {
        $history = FeeHistoryService::logCreation(
            OfficialFee::class,
            $this->officialFee->id,
            $this->officialFee->toArray()
        );

        $this->assertInstanceOf(FeeHistory::class, $history);
        $this->assertDatabaseHas('fee_histories', [
            'model_type' => OfficialFee::class,
            'model_id' => $this->officialFee->id,
            'action' => 'created',
        ]);
    }

    /** @test */
    public function it_logs_fee_update()
    {
        $oldValues = ['base_amount' => 1000.00];
        $newValues = ['base_amount' => 1200.00];

        $history = FeeHistoryService::logUpdate(
            OfficialFee::class,
            $this->officialFee->id,
            $oldValues,
            $newValues,
            'Price increase for 2025'
        );

        $this->assertDatabaseHas('fee_histories', [
            'model_type' => OfficialFee::class,
            'model_id' => $this->officialFee->id,
            'action' => 'updated',
            'reason' => 'Price increase for 2025',
        ]);

        $this->assertEquals($oldValues, $history->old_values);
        $this->assertEquals($newValues, $history->new_values);
    }

    /** @test */
    public function it_logs_fee_activation()
    {
        $history = FeeHistoryService::logActivation(
            OfficialFee::class,
            $this->officialFee->id
        );

        $this->assertDatabaseHas('fee_histories', [
            'model_type' => OfficialFee::class,
            'model_id' => $this->officialFee->id,
            'action' => 'activated',
        ]);
    }

    /** @test */
    public function it_logs_fee_deactivation()
    {
        $history = FeeHistoryService::logDeactivation(
            OfficialFee::class,
            $this->officialFee->id,
            'Outdated fee'
        );

        $this->assertDatabaseHas('fee_histories', [
            'model_type' => OfficialFee::class,
            'model_id' => $this->officialFee->id,
            'action' => 'deactivated',
            'reason' => 'Outdated fee',
        ]);
    }

    /** @test */
    public function it_logs_fee_supersession()
    {
        $newFee = OfficialFee::create([
            'fee_type_id' => $this->officialFee->fee_type_id,
            'base_amount' => 1200.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $history = FeeHistoryService::logSupersession(
            OfficialFee::class,
            $this->officialFee->id,
            $newFee->id,
            'Replaced with updated rate'
        );

        $this->assertDatabaseHas('fee_histories', [
            'model_type' => OfficialFee::class,
            'model_id' => $this->officialFee->id,
            'action' => 'superseded',
        ]);
    }

    /** @test */
    public function it_logs_fee_approval()
    {
        $history = FeeHistoryService::logApproval(
            OfficialFee::class,
            $this->officialFee->id
        );

        $this->assertDatabaseHas('fee_histories', [
            'model_type' => OfficialFee::class,
            'model_id' => $this->officialFee->id,
            'action' => 'approved',
            'performed_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_can_retrieve_fee_history()
    {
        FeeHistoryService::logCreation(OfficialFee::class, $this->officialFee->id, []);
        FeeHistoryService::logUpdate(OfficialFee::class, $this->officialFee->id, [], []);
        FeeHistoryService::logActivation(OfficialFee::class, $this->officialFee->id);

        $history = FeeHistoryService::getHistory(OfficialFee::class, $this->officialFee->id);

        $this->assertEquals(3, $history->count());
    }

    /** @test */
    public function it_stores_user_information()
    {
        $history = FeeHistoryService::log(
            OfficialFee::class,
            $this->officialFee->id,
            'test_action',
            null,
            null
        );

        $this->assertEquals($this->user->id, $history->performed_by);
        $this->assertNotNull($history->ip_address);
        $this->assertNotNull($history->user_agent);
    }

    /** @test */
    public function history_has_performer_relationship()
    {
        $history = FeeHistoryService::logCreation(
            OfficialFee::class,
            $this->officialFee->id,
            []
        );

        $this->assertInstanceOf(User::class, $history->performer);
        $this->assertEquals($this->user->id, $history->performer->id);
    }
}








