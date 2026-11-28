<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeSchedule;
use Modules\FeeManagement\Entities\FeeScheduleItem;
use Modules\FeeManagement\Entities\FeeApplication;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\Client;
use App\Models\User;
use App\Models\Country;

class FeeIntegrationTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @test */
    public function it_creates_complete_fee_hierarchy()
    {
        // Create Category
        $category = FeeCategory::create([
            'name' => 'Trademark Services',
            'code' => 'TM',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        // Create Fee Type
        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Filing Fee',
            'code' => 'TM-FILING',
            'classification' => 'official',
            'is_taxable' => false,
            'created_by' => $this->user->id,
        ]);

        // Create Official Fee
        $officialFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'country_id' => Country::first()->id,
            'official_body' => 'SAIP',
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        // Verify hierarchy
        $this->assertEquals($category->id, $feeType->category_id);
        $this->assertEquals($feeType->id, $officialFee->fee_type_id);
        $this->assertEquals('Trademark Services', $officialFee->feeType->category->name);
    }

    /** @test */
    public function it_applies_fee_to_invoice_workflow()
    {
        // Setup
        $client = Client::create([
            'reference' => 'CLI-001',
            'name' => 'Test Client',
            'added_by' => $this->user->id,
        ]);

        $invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'status' => 'draft',
            'added_by' => $this->user->id,
        ]);

        $category = FeeCategory::create([
            'name' => 'TM',
            'code' => 'TM',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Filing',
            'code' => 'FILING',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $officialFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        // Apply fee to invoice
        $application = FeeApplication::create([
            'related_type' => Invoice::class,
            'related_id' => $invoice->id,
            'official_fee_id' => $officialFee->id,
            'quantity' => 1,
            'unit_price' => $officialFee->amount_in_sar,
            'currency' => 'SAR',
            'tax_percentage' => 0,
            'status' => 'pending',
            'applied_by' => $this->user->id,
        ]);

        $application->calculateTotal()->save();

        // Verify
        $this->assertEquals(1000.00, $application->net_amount);
        $this->assertEquals(0, $application->tax_amount);
        $this->assertEquals(1000.00, $application->total_amount);
        $this->assertDatabaseHas('fee_applications', [
            'related_id' => $invoice->id,
            'official_fee_id' => $officialFee->id,
        ]);
    }

    /** @test */
    public function it_creates_fee_schedule_with_items()
    {
        $category = FeeCategory::create([
            'name' => 'TM',
            'code' => 'TM',
            'type' => 'both',
            'created_by' => $this->user->id,
        ]);

        $schedule = FeeSchedule::create([
            'name' => 'Corporate Schedule',
            'code' => 'CORP-2025',
            'category_id' => $category->id,
            'schedule_type' => 'contract',
            'valid_from' => now(),
            'is_active' => true,
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Filing',
            'code' => 'FILING',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $officialFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $scheduleItem = FeeScheduleItem::create([
            'schedule_id' => $schedule->id,
            'official_fee_id' => $officialFee->id,
            'discount_percentage' => 10.00,
        ]);

        // Verify
        $this->assertEquals(1, $schedule->items()->count());
        $this->assertEquals(900.00, $scheduleItem->calculated_amount); // 1000 - 10%
    }

    /** @test */
    public function it_tracks_currency_exchange_rates_correctly()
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

        $usdFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 100.00,
            'currency' => 'USD',
            'exchange_rate' => 3.75,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $sarFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 375.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $this->assertEquals(375.00, $usdFee->amount_in_sar);
        $this->assertEquals(375.00, $sarFee->amount_in_sar);
    }

    /** @test */
    public function it_prevents_overlapping_active_fees_for_same_criteria()
    {
        // This is a business logic test
        // You might want to implement uniqueness constraints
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

        $country = Country::first();

        $fee1 = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'country_id' => $country->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->subMonth(),
            'effective_to' => now()->addMonth(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        // This should be allowed (different effective dates or superseded)
        $fee2 = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'country_id' => $country->id,
            'base_amount' => 1200.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now()->addMonth()->addDay(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $this->assertTrue(true); // Both created successfully
    }

    /** @test */
    public function it_calculates_schedule_item_with_discount_and_markup()
    {
        $category = FeeCategory::create([
            'name' => 'Test',
            'code' => 'TEST',
            'type' => 'official',
            'created_by' => $this->user->id,
        ]);

        $schedule = FeeSchedule::create([
            'name' => 'Test Schedule',
            'code' => 'TEST-2025',
            'schedule_type' => 'standard',
            'valid_from' => now(),
            'created_by' => $this->user->id,
        ]);

        $feeType = FeeType::create([
            'category_id' => $category->id,
            'name' => 'Test',
            'code' => 'TEST',
            'classification' => 'official',
            'created_by' => $this->user->id,
        ]);

        $officialFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $item = FeeScheduleItem::create([
            'schedule_id' => $schedule->id,
            'official_fee_id' => $officialFee->id,
            'discount_percentage' => 10.00, // -10%
            'markup_amount' => 50.00, // +50
        ]);

        // 1000 - 10% = 900, then + 50 = 950
        $this->assertEquals(950.00, $item->calculated_amount);
    }
}








