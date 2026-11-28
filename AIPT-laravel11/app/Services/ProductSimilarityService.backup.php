<?php

namespace App\Services;

use App\Models\ProductsRecogniser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductSimilarityService
{
    /**
     * Similarity threshold for filtering results
     */
    const SIMILARITY_THRESHOLD = 50;

    /**
     * Color thresholds for UI
     */
    const HIGH_SIMILARITY = 85;
    const MEDIUM_SIMILARITY = 60;

    /**
     * Search for similar products - SIMPLIFIED VERSION
     *
     * @param string $productName
     * @param string $language ('ar' or 'en')
     * @param int $countryId
     * @param int|null $class
     * @param string|null $productNumber
     * @param array $searchModes
     * @return array
     */
    public function findSimilarProducts(
        string $productName,
        string $language,
        int $countryId,
        ?int $class = null,
        ?string $productNumber = null,
        array $searchModes = ['exact', 'fuzzy']
    ): array {
        if (empty($productName)) {
            return [];
        }

        Log::info('Starting search', [
            'product_name' => $productName,
            'language' => $language,
            'country_id' => $countryId,
            'class' => $class,
            'search_modes' => $searchModes
        ]);

        $results = [];
        $fieldName = $language === 'ar' ? 'ar_name' : 'en_name';

        // Build base query
        $query = ProductsRecogniser::where('country_id', $countryId);

        // Add class filter if provided
        if (!is_null($class)) {
            $query->where('class', $class);
        }

        // Add product number filter if provided
        if (!is_null($productNumber)) {
            $query->where('product_number', $productNumber);
        }

        // Search logic based on modes
        if (in_array('exact', $searchModes)) {
            $exactResults = $this->performExactSearch($query->clone(), $fieldName, $productName);
            Log::info('Exact search results', ['count' => count($exactResults), 'term' => $productName]);
            $results = array_merge($results, $exactResults);
        }

        if (in_array('fuzzy', $searchModes)) {
            $fuzzyResults = $this->performFuzzySearch($query->clone(), $fieldName, $productName);
            $results = array_merge($results, $fuzzyResults);
        }

        if (in_array('phonetic', $searchModes)) {
            $phoneticResults = $this->performPhoneticSearch($query->clone(), $fieldName, $productName, $language);
            $results = array_merge($results, $phoneticResults);
        }

        if (in_array('semantic', $searchModes)) {
            $semanticResults = $this->performSemanticSearch($query->clone(), $fieldName, $productName, $language);
            $results = array_merge($results, $semanticResults);
        }

        // Calculate similarity scores and filter
        $processedResults = $this->calculateSimilarityScores($results, $productName, $fieldName);

        // Remove duplicates and sort
        $uniqueResults = $this->removeDuplicatesAndSort($processedResults);

        Log::info('Search completed', [
            'total_results' => count($uniqueResults),
            'search_term' => $productName
        ]);

        return $uniqueResults;
    }

    /**
     * Perform exact search using LIKE
     */
    private function performExactSearch($query, string $fieldName, string $searchTerm): array
    {
        try {
            return $query->where($fieldName, 'LIKE', '%' . $searchTerm . '%')
                ->limit(50)
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            Log::error('Exact search failed: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Perform fuzzy search using multiple LIKE patterns
     */
    private function performFuzzySearch($query, string $fieldName, string $searchTerm): array
    {
        $words = explode(' ', trim($searchTerm));
        $results = [];

        foreach ($words as $word) {
            if (strlen($word) > 2) { // Only search words longer than 2 characters
                $wordResults = $query->clone()
                    ->where($fieldName, 'LIKE', '%' . $word . '%')
                    ->limit(25)
                    ->get()
                    ->toArray();
                $results = array_merge($results, $wordResults);
            }
        }

        return $results;
    }

    /**
     * Perform phonetic search
     */
    private function performPhoneticSearch($query, string $fieldName, string $searchTerm, string $language): array
    {
        if ($language === 'en') {
            // English phonetic search using Soundex
            $soundexCode = soundex($searchTerm);
            return $query->whereRaw("SOUNDEX({$fieldName}) = ?", [$soundexCode])
                ->limit(25)
                ->get()
                ->toArray();
        } else {
            // Arabic phonetic variations
            $variations = $this->getArabicPhoneticVariations($searchTerm);
            $query->where(function($q) use ($fieldName, $variations) {
                foreach ($variations as $variation) {
                    $q->orWhere($fieldName, 'LIKE', '%' . $variation . '%');
                }
            });
            return $query->limit(25)->get()->toArray();
        }
    }

    /**
     * Perform semantic search using synonyms
     */
    private function performSemanticSearch($query, string $fieldName, string $searchTerm, string $language): array
    {
        $synonyms = $this->getSynonyms($searchTerm, $language);
        
        if (count($synonyms) > 1) { // Only if we have synonyms
            $query->where(function($q) use ($fieldName, $synonyms) {
                foreach ($synonyms as $synonym) {
                    $q->orWhere($fieldName, 'LIKE', '%' . $synonym . '%');
                }
            });
            return $query->limit(25)->get()->toArray();
        }

        return [];
    }

    /**
     * Calculate similarity scores
     */
    private function calculateSimilarityScores(array $results, string $searchTerm, string $fieldName): array
    {
        $processedResults = [];

        foreach ($results as $product) {
            $productName = $product[$fieldName] ?? '';
            
            if (empty($productName)) {
                continue;
            }

            // Calculate similarity using multiple methods
            $exactMatch = $this->calculateExactMatch($searchTerm, $productName);
            $fuzzyMatch = $this->calculateFuzzyMatch($searchTerm, $productName);
            $wordMatch = $this->calculateWordMatch($searchTerm, $productName);

            // Weighted average
            $finalScore = ($exactMatch * 0.5) + ($fuzzyMatch * 0.3) + ($wordMatch * 0.2);

            if ($finalScore >= self::SIMILARITY_THRESHOLD) {
                $processedResults[] = [
                    'id' => $product['id'] ?? null,
                    'ar_name' => $product['ar_name'] ?? '',
                    'en_name' => $product['en_name'] ?? '',
                    'class' => $product['class'] ?? null,
                    'product_number' => $product['product_number'] ?? null,
                    'similarity_percentage' => round($finalScore, 2),
                    'similarity_level' => $this->getSimilarityLevel($finalScore),
                ];
            }
        }

        return $processedResults;
    }

    /**
     * Calculate exact match similarity
     */
    private function calculateExactMatch(string $searchTerm, string $productName): float
    {
        $searchTerm = strtolower(trim($searchTerm));
        $productName = strtolower(trim($productName));

        if ($searchTerm === $productName) {
            return 100.0;
        }

        if (strpos($productName, $searchTerm) !== false) {
            return 90.0;
        }

        return 0.0;
    }

    /**
     * Calculate fuzzy match similarity using Levenshtein
     */
    private function calculateFuzzyMatch(string $searchTerm, string $productName): float
    {
        $searchTerm = strtolower(trim($searchTerm));
        $productName = strtolower(trim($productName));

        $maxLen = max(strlen($searchTerm), strlen($productName));
        if ($maxLen === 0) {
            return 0.0;
        }

        $levenshtein = levenshtein($searchTerm, $productName);
        return (1 - ($levenshtein / $maxLen)) * 100;
    }

    /**
     * Calculate word-based similarity
     */
    private function calculateWordMatch(string $searchTerm, string $productName): float
    {
        $searchWords = explode(' ', strtolower(trim($searchTerm)));
        $productWords = explode(' ', strtolower(trim($productName)));

        $matches = 0;
        $totalWords = count($searchWords);

        foreach ($searchWords as $searchWord) {
            foreach ($productWords as $productWord) {
                if (strpos($productWord, $searchWord) !== false || strpos($searchWord, $productWord) !== false) {
                    $matches++;
                    break;
                }
            }
        }

        return $totalWords > 0 ? ($matches / $totalWords) * 100 : 0;
    }

    /**
     * Get similarity level
     */
    private function getSimilarityLevel(float $score): string
    {
        if ($score >= self::HIGH_SIMILARITY) {
            return 'high';
        } elseif ($score >= self::MEDIUM_SIMILARITY) {
            return 'medium';
        }
        return 'low';
    }

    /**
     * Remove duplicates and sort by similarity
     */
    private function removeDuplicatesAndSort(array $results): array
    {
        $unique = [];
        $seenIds = [];

        foreach ($results as $result) {
            $id = $result['id'];
            if (!isset($seenIds[$id]) || $seenIds[$id] < $result['similarity_percentage']) {
                $unique[$id] = $result;
                $seenIds[$id] = $result['similarity_percentage'];
            }
        }

        // Sort by similarity percentage (descending)
        usort($unique, function($a, $b) {
            return $b['similarity_percentage'] <=> $a['similarity_percentage'];
        });

        return array_values($unique);
    }

    /**
     * Get Arabic phonetic variations
     */
    private function getArabicPhoneticVariations(string $text): array
    {
        $variations = [$text];
        
        // Map of phonetically similar Arabic characters
        $phoneticMap = [
            'ا' => ['أ', 'إ', 'آ'],
            'أ' => ['ا', 'إ', 'آ'],
            'إ' => ['ا', 'أ', 'آ'],
            'آ' => ['ا', 'أ', 'إ'],
            'ه' => ['ة'],
            'ة' => ['ه'],
            'ي' => ['ى'],
            'ى' => ['ي'],
            'و' => ['ؤ'],
            'ؤ' => ['و'],
        ];

        // Generate variations
        foreach ($phoneticMap as $char => $similars) {
            if (strpos($text, $char) !== false) {
                foreach ($similars as $similar) {
                    $variations[] = str_replace($char, $similar, $text);
                }
            }
        }

        return array_unique($variations);
    }

    /**
     * Get synonyms for a word
     */
    private function getSynonyms(string $word, string $language): array
    {
        $synonymDictionary = $this->getSynonymDictionary($language);
        $wordLower = strtolower(trim($word));
        $synonyms = [$word];

        foreach ($synonymDictionary as $key => $values) {
            if (strpos($wordLower, $key) !== false || in_array($wordLower, $values)) {
                $synonyms = array_merge($synonyms, $values);
            }
        }

        return array_unique($synonyms);
    }

    /**
     * Get synonym dictionary
     */
    private function getSynonymDictionary(string $language): array
    {
        if ($language === 'ar') {
            return [
                'شامبو' => ['غسول شعر', 'صابون شعر', 'منظف شعر'],
                'صابون' => ['صابونة', 'منظف', 'غسول'],
                'عطر' => ['عطور', 'رائحة', 'معطر', 'بارفان'],
                'كريم' => ['مرطب', 'لوشن', 'جل'],
                'قهوة' => ['بن', 'قهوه'],
                'شاي' => ['شاى', 'تي'],
                'حليب' => ['لبن'],
                'ماء' => ['مياه'],
                'عصير' => ['شراب', 'مشروب'],
                'حذاء' => ['حذا', 'جزمة', 'نعل'],
                'قميص' => ['تي شيرت', 'بلوزة'],
                'أدوات' => ['أجهزة', 'معدات', 'أدوات'],
                'يدوية' => ['يدوية', 'يدوي'],
                'آلات' => ['أدوات', 'معدات', 'أجهزة'],
            ];
        } else {
            return [
                'shampoo' => ['hair wash', 'hair cleaner', 'hair soap'],
                'soap' => ['cleanser', 'wash', 'detergent'],
                'perfume' => ['fragrance', 'scent', 'cologne', 'eau de toilette'],
                'cream' => ['lotion', 'moisturizer', 'gel'],
                'coffee' => ['java', 'espresso', 'cappuccino'],
                'tea' => ['chai'],
                'milk' => ['dairy'],
                'water' => ['aqua', 'h2o'],
                'juice' => ['beverage', 'drink'],
                'shoe' => ['footwear', 'boot', 'sneaker'],
                'shirt' => ['t-shirt', 'blouse', 'top'],
                'instruments' => ['tools', 'equipment', 'devices'],
                'hand' => ['manual', 'handheld'],
                'abrading' => ['sanding', 'grinding', 'polishing'],
            ];
        }
    }

    /**
     * Process Excel file - SIMPLIFIED VERSION
     */
    public function processExcelFile(
        array $rows,
        int $countryId,
        ?int $class = null,
        array $searchModes = ['exact', 'fuzzy']
    ): array {
        $allResults = [];
        $rowNumber = 1;

        foreach ($rows as $row) {
            try {
                // Skip header row and completely empty rows
                if ($rowNumber == 1 || 
                    (empty($row[1]) && empty($row[2]) && empty($row[3]) && empty($row[4]))) {
                    $rowNumber++;
                    continue;
                }
                
                // Extract data from row - Handle multiple Excel formats
                // Format 1: [id, en, number, ar, class] (user's format)
                // Format 2: [id, ar, en, product_number, class] (standard format)
                
                // ALWAYS use user's format: [id, en, number, ar, class]
                // This is the correct format for the sample Excel file
                $enName = isset($row[1]) && !empty(trim(strval($row[1]))) ? trim(strval($row[1])) : null;
                $productNumber = isset($row[2]) && !empty(trim(strval($row[2]))) ? trim(strval($row[2])) : null;
                $arName = isset($row[3]) && !empty(trim(strval($row[3]))) ? trim(strval($row[3])) : null;
                $rowClass = isset($row[4]) && !empty($row[4]) ? (int)$row[4] : $class;

                // Determine search term and language - prioritize non-empty values
                // If both exist, prefer the one that's actually filled
                if ($arName && !$enName) {
                    $searchTerm = $arName;
                    $language = 'ar';
                } elseif ($enName && !$arName) {
                    $searchTerm = $enName;
                    $language = 'en';
                } elseif ($arName && $enName) {
                    // Both exist, prefer Arabic
                    $searchTerm = $arName;
                    $language = 'ar';
                } else {
                    // Neither exists, skip
                    $searchTerm = null;
                    $language = 'en';
                }

                if (!$searchTerm) {
                    $rowNumber++;
                    continue;
                }

                Log::info('Processing Excel row', [
                    'row_number' => $rowNumber,
                    'search_term' => $searchTerm,
                    'language' => $language,
                    'country_id' => $countryId,
                    'class' => $rowClass
                ]);

                // Search for similar products
                $results = $this->findSimilarProducts(
                    $searchTerm,
                    $language,
                    $countryId,
                    $rowClass,
                    $productNumber,
                    $searchModes
                );

                // Add row context to results
                foreach ($results as &$result) {
                    $result['row_number'] = $rowNumber;
                    $result['request'] = $searchTerm;
                    $result['language'] = $language;
                }

                $allResults = array_merge($allResults, $results);
                $rowNumber++;

            } catch (\Exception $e) {
                Log::error("Error processing Excel row {$rowNumber}: " . $e->getMessage());
                $rowNumber++;
                continue;
            }
        }

        Log::info('Excel processing completed', [
            'total_rows' => $rowNumber - 1,
            'total_results' => count($allResults)
        ]);

        return $allResults;
    }

    /**
     * Debug search functionality
     */
    public function debugSearch(string $searchTerm, int $countryId): array
    {
        $debug = [
            'search_term' => $searchTerm,
            'country_id' => $countryId,
            'total_products_in_country' => ProductsRecogniser::where('country_id', $countryId)->count(),
            'like_search_results' => [],
            'test_search_results' => [],
        ];

        // Test LIKE search
        $debug['like_search_results'] = ProductsRecogniser::where('country_id', $countryId)
            ->where('en_name', 'LIKE', '%' . $searchTerm . '%')
            ->select('id', 'en_name', 'ar_name', 'class')
            ->limit(10)
            ->get()
            ->toArray();

        // Test our search method
        $debug['test_search_results'] = $this->findSimilarProducts($searchTerm, 'en', $countryId, null, null, ['exact', 'fuzzy']);

        return $debug;
    }

    /**
     * Get color class for similarity level
     */
    public static function getColorClass(float $similarity): string
    {
        if ($similarity >= self::HIGH_SIMILARITY) {
            return 'text-success';
        } elseif ($similarity >= self::MEDIUM_SIMILARITY) {
            return 'text-warning';
        }
        return 'text-danger';
    }

    /**
     * Get color hex for similarity level
     */
    public static function getColorHex(float $similarity): string
    {
        if ($similarity >= self::HIGH_SIMILARITY) {
            return '#28a745';
        } elseif ($similarity >= self::MEDIUM_SIMILARITY) {
            return '#ffc107';
        }
        return '#dc3545';
    }
} 