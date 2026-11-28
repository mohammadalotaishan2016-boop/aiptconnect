<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Services\NiceClassificationWorkflowService;
use Tests\TestCase;

class NiceClassificationWorkflowServiceTest extends TestCase
{
    public function test_it_searches_the_selected_language_and_groups_products_by_class(): void
    {
        $products = collect([
            (object) ['class' => 25, 'ar_name' => 'ملابس'],
            (object) ['class' => 25, 'ar_name' => 'أحذية'],
        ]);

        $query = \Mockery::mock();
        $query->shouldReceive('leftJoin')->once()->andReturnSelf();
        $query->shouldReceive('select')->once()->andReturnSelf();
        $query->shouldReceive('where')
            ->once()
            ->with('p.ar_name', 'LIKE', '%ملابس%')
            ->andReturnSelf();
        $query->shouldReceive('orderBy')->once()->with('p.class')->andReturnSelf();
        $query->shouldReceive('orderBy')->once()->with('p.country_id')->andReturnSelf();
        $query->shouldReceive('get')->once()->andReturn($products);
        DB::shouldReceive('table')
            ->once()
            ->with('products_recognisers as p')
            ->andReturn($query);

        $grouped = app(NiceClassificationWorkflowService::class)
            ->getMatchingProducts('ملابس', null, 'ar');

        $this->assertInstanceOf(Collection::class, $grouped);
        $this->assertSame($products->all(), $grouped->get(25)->all());
    }
}
