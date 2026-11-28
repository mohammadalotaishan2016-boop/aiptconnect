<?php

namespace Modules\TradeMarks\Tests\Unit;

use App\Services\ProductSimilarityService;
use Modules\TradeMarks\Services\ProductRecognitionService;
use Tests\TestCase;

class ProductRecognitionServiceTest extends TestCase
{
    public function test_it_groups_excel_product_matches_by_source_row(): void
    {
        $similarityService = \Mockery::mock(ProductSimilarityService::class);
        $service = new ProductRecognitionService($similarityService);

        $grouped = $service->groupResultsByRow([
            [
                'row_number' => 2,
                'results' => [
                    ['product' => 'Shoes A'],
                    ['product' => 'Shoes B'],
                ],
            ],
            [
                'row_number' => 5,
                'results' => [
                    ['product' => 'Bag A'],
                ],
            ],
            [
                'row_number' => 2,
                'results' => [
                    ['product' => 'Shoes C'],
                ],
            ],
        ]);

        $this->assertSame([
            2 => [
                ['product' => 'Shoes A'],
                ['product' => 'Shoes B'],
                ['product' => 'Shoes C'],
            ],
            5 => [
                ['product' => 'Bag A'],
            ],
        ], $grouped);
    }

    public function test_it_defaults_missing_excel_row_numbers_to_first_row(): void
    {
        $service = new ProductRecognitionService(
            \Mockery::mock(ProductSimilarityService::class)
        );

        $grouped = $service->groupResultsByRow([
            ['results' => [['product' => 'Unnumbered']]],
        ]);

        $this->assertSame([1 => [['product' => 'Unnumbered']]], $grouped);
    }

    public function test_debug_search_uses_the_available_similarity_search_api(): void
    {
        $results = [['product' => 'Sample product']];
        $similarityService = \Mockery::mock(ProductSimilarityService::class);
        $similarityService->shouldReceive('findSimilarProducts')
            ->once()
            ->with('Sample', 'en', 7, null, null, ['exact', 'fuzzy'], 20)
            ->andReturn($results);

        $debug = (new ProductRecognitionService($similarityService))->debugSearch('Sample', 7);

        $this->assertSame([
            'search_term' => 'Sample',
            'country_id' => 7,
            'result_count' => 1,
            'results' => $results,
        ], $debug);
    }
}
