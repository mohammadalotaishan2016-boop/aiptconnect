<?php

namespace Modules\TradeMarks\Services;

use App\Services\NiceClassificationService as NiceClassificationCatalog;
use Illuminate\Support\Facades\DB;

class NiceClassificationWorkflowService
{
    public function getProductCounts(): array
    {
        return DB::table('products_recognisers')
            ->select('class', DB::raw('COUNT(*) as count'))
            ->groupBy('class')
            ->pluck('count', 'class')
            ->toArray();
    }

    public function getProductsForClass($classNumber)
    {
        return DB::table('products_recognisers')
            ->where('class', $classNumber)
            ->get();
    }

    public function getMatchingProducts(string $keyword, $countryId, string $language)
    {
        $query = DB::table('products_recognisers as p')
            ->leftJoin('countries as c', 'p.country_id', '=', 'c.id')
            ->select(
                'p.id',
                'p.class',
                'p.en_name',
                'p.ar_name',
                'p.product_number',
                'p.country_id',
                'c.country_name',
                'c.code as country_code'
            );

        if ($countryId) {
            $query->where(function ($builder) use ($countryId) {
                $builder->where('p.country_id', $countryId)
                    ->orWhereNull('p.country_id');
            });
        }

        $nameColumn = $language === 'ar' ? 'p.ar_name' : 'p.en_name';

        return $query->where($nameColumn, 'LIKE', "%{$keyword}%")
            ->orderBy('p.class')
            ->orderBy('p.country_id')
            ->get()
            ->groupBy('class');
    }

    public function getAllClasses($countryId, string $language): array
    {
        return NiceClassificationCatalog::getAllClasses($countryId, $language);
    }

    public function getStatistics($countryId, string $language): array
    {
        return NiceClassificationCatalog::getStatistics($countryId, $language);
    }

    public function getAvailableCountries(): array
    {
        return NiceClassificationCatalog::getAvailableCountries();
    }

    public function getAvailableLanguages($countryId): array
    {
        return NiceClassificationCatalog::getAvailableLanguages($countryId);
    }

    public function getClass($classNumber, $countryId, string $language): ?array
    {
        return NiceClassificationCatalog::getClass($classNumber, $countryId, $language);
    }

    public function searchClasses(string $keyword, $countryId, string $language): array
    {
        return NiceClassificationCatalog::searchClasses($keyword, $countryId, $language);
    }

    public function suggestClassForProduct(?string $productName, $countryId, string $language): array
    {
        return NiceClassificationCatalog::suggestClassForProduct($productName, $countryId, $language);
    }

    public function processBulkSearch(string $filePath, $countryId, string $language): array
    {
        return NiceClassificationCatalog::processBulkSearch($filePath, $countryId, $language);
    }

    public function createSampleTemplate()
    {
        return NiceClassificationCatalog::createSampleTemplate();
    }
}
