<?php

namespace Modules\TradeMarks\Tests\Unit;

use Modules\TradeMarks\Services\TrademarkRenewalService;
use Tests\TestCase;

class TrademarkRenewalServiceTest extends TestCase
{
    public function test_it_classifies_renewals_into_the_existing_date_buckets(): void
    {
        $service = new TrademarkRenewalService();

        $this->assertSame('overdueCount', $service->renewalBucket(-1));
        $this->assertSame('criticalCount', $service->renewalBucket(0));
        $this->assertSame('criticalCount', $service->renewalBucket(30));
        $this->assertSame('warningCount', $service->renewalBucket(31));
        $this->assertSame('warningCount', $service->renewalBucket(90));
        $this->assertSame('okCount', $service->renewalBucket(91));
        $this->assertSame('okCount', $service->renewalBucket(180));
        $this->assertSame('futureCount', $service->renewalBucket(181));
    }
}
