<?php

namespace Modules\FeeManagement\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FeeManagement\Entities\FeeApplication;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\Accounting\Entities\Invoice;
use Modules\Accounting\Entities\Client;
use App\Models\User;

class FeeApplicationTest extends TestCase
{
    use DatabaseTransactions;

    protected $user;
    protected $officialFee;
    protected $attorneyFee;
    protected $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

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

        $this->officialFee = OfficialFee::create([
            'fee_type_id' => $feeType->id,
            'base_amount' => 1000.00,
            'currency' => 'SAR',
            'exchange_rate' => 1.0,
            'effective_from' => now(),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $client = Client::create([
            'reference' => 'CLI-001',
            'name' => 'Test Client',
            'added_by' => $this->user->id,
        ]);

        $this->invoice = Invoice::create([
            'client_id' => $client->id,
            'invoice_number' => 'INV-001',
            'invoice_date' => now(),
            'status' => 'draft',
            'added_by' => $this->user->id,
        ]);
    }

    /** @test */
    public function it_can_apply_official_fee_to_invoice()
    {
        $application = FeeApplication::create([
            'related_type' => Invoice::class,
            'related_id' => $this->invoice->id,
            'official_fee_id' => $this->officialFee->id,
            'quantity' => 1,
            'unit_price' => $this->officialFee->amount_in_sar,
            'currency' => 'SAR',
            'tax_percentage' => 0,
            'tax_amount' => 0,
            'total_amount' => 1000.00,
            'status' => 'pending',
            'applied_by' => $this->user->id,
        ]);

        $this->assertDatabaseHas('fee_applications', [
            'related_type' => Invoice::class,
            'related_id' => $this->invoice->id,
            'official_fee_id' => $this->officialFee->id,
        ]);
    }

    /** @test */
    public function it_calculates_net_amount_correctly()
    {
        $application = FeeApplication::create([
            'related_type' => Invoice::class,
            'related_id' => $this->invoice->id,
            'official_fee_id' => $this->officialFee->id,
            'quantity' => 2,
            'unit_price' => 1000.00,
            'discount_amount' => 200.00,
            'currency' => 'SAR',
            'tax_percentage' => 0,
            'tax_amount' => 0,
            'total_amount' => 1800.00,
            'status' => 'pending',
        ]);

        // (1000 * 2) - 200 = 1800
        $this->assertEquals(1800.00, $application->net_amount);
    }

    /** @test */
    public function it_calculates_total_with_tax()
    {
        $application = FeeApplication::create([
            'related_type' => Invoice::class,
            'related_id' => $this->invoice->id,
            'official_fee_id' => $this->officialFee->id,
            'quantity' => 1,
            'unit_price' => 1000.00,
            'discount_amount' => 0,
            'currency' => 'SAR',
            'tax_percentage' => 15.00,
            'status' => 'pending',
        ]);

        $application->calculateTotal()->save();

        $this->assertEquals(1000.00, $application->net_amount);
        $this->assertEquals(150.00, $application->tax_amount);
        $this->assertEquals(1150.00, $application->total_amount);
    }

    /** @test */
    public function it_scopes_by_status()
    {
        FeeApplication::create([
            'related_type' => Invoice::class,
            'related_id' => $this->invoice->id,
            'official_fee_id' => $this->officialFee->id,
            'quantity' => 1,
            'unit_price' => 1000.00,
            'currency' => 'SAR',
            'tax_percentage' => 0,
            'total_amount' => 1000.00,
            'status' => 'pending',
        ]);

        FeeApplication::create([
            'related_type' => Invoice::class,
            'related_id' => $this->invoice->id,
            'official_fee_id' => $this->officialFee->id,
            'quantity' => 1,
            'unit_price' => 1000.00,
            'currency' => 'SAR',
            'tax_percentage' => 0,
            'total_amount' => 1000.00,
            'status' => 'applied',
        ]);

        $pendingApplications = FeeApplication::pending()->get();

        $this->assertEquals(1, $pendingApplications->count());
    }

    /** @test */
    public function it_scopes_by_related_model()
    {
        FeeApplication::create([
            'related_type' => Invoice::class,
            'related_id' => $this->invoice->id,
            'official_fee_id' => $this->officialFee->id,
            'quantity' => 1,
            'unit_price' => 1000.00,
            'currency' => 'SAR',
            'tax_percentage' => 0,
            'total_amount' => 1000.00,
            'status' => 'pending',
        ]);

        $applications = FeeApplication::forRelated(Invoice::class, $this->invoice->id)->get();

        $this->assertEquals(1, $applications->count());
    }
}








