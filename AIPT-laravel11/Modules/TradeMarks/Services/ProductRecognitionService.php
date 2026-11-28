<?php

namespace Modules\TradeMarks\Services;

use App\Models\ProductsRecogniser;
use App\Services\ProductSimilarityService;
use Illuminate\Support\Facades\DB;

class ProductRecognitionService
{
    public function __construct(private ProductSimilarityService $similarityService)
    {
    }

    public function getCountries()
    {
        return DB::table('countries')->orderBy('country_name')->get();
    }

    public function processExcelRows(array $rows, $country, $class, array $searchModes): array
    {
        return $this->similarityService->processExcelFile($rows, $country, $class, $searchModes);
    }

    public function findSimilarProducts(
        $searchTerm,
        $language,
        $country,
        $class,
        $productNumber,
        array $searchModes
    ): array {
        return $this->similarityService->findSimilarProducts(
            $searchTerm,
            $language,
            $country,
            $class,
            $productNumber,
            $searchModes
        );
    }

    public function debugSearch(string $searchTerm, $countryId): array
    {
        $results = $this->similarityService->findSimilarProducts(
            $searchTerm,
            'en',
            (int) $countryId,
            null,
            null,
            ['exact', 'fuzzy'],
            20
        );

        return [
            'search_term' => $searchTerm,
            'country_id' => (int) $countryId,
            'result_count' => count($results),
            'results' => $results,
        ];
    }

    public function getStatistics(): array
    {
        return [
            'total_products' => ProductsRecogniser::count(),
            'products_by_country' => ProductsRecogniser::select('country_id', DB::raw('count(*) as total'))
                ->groupBy('country_id')
                ->with('country:id,country_name')
                ->get(),
            'products_by_class' => ProductsRecogniser::select('class', DB::raw('count(*) as total'))
                ->groupBy('class')
                ->orderBy('class')
                ->get(),
        ];
    }

    public function groupResultsByRow(array $results): array
    {
        $grouped = [];

        foreach ($results as $result) {
            $rowNumber = $result['row_number'] ?? 1;
            if (!isset($grouped[$rowNumber])) {
                $grouped[$rowNumber] = [];
            }

            if (isset($result['results']) && is_array($result['results'])) {
                foreach ($result['results'] as $product) {
                    $grouped[$rowNumber][] = $product;
                }
            }
        }

        return $grouped;
    }
}
