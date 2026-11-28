<?php

namespace App\Services;

use App\Models\ProductsRecogniser;
use App\Services\SynonymService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * Product Similarity Service
 * 
 * Professional service for finding similar products using multiple search strategies:
 * - Exact Match: Direct string matching
 * - Fuzzy Match: Similar spelling (Levenshtein distance)
 * - Phonetic Match: Similar pronunciation (Soundex)
 * - Semantic Match: Similar meaning (Synonyms)
 * 
 * @version 3.0.0
 * @author AI Assistant
 */
class ProductSimilarityService
{
    // Search strategies
    const STRATEGY_EXACT = 'exact';
    const STRATEGY_FUZZY = 'fuzzy';
    const STRATEGY_PHONETIC = 'phonetic';
    const STRATEGY_SEMANTIC = 'semantic';
    
    // Languages
    const LANG_ENGLISH = 'en';
    const LANG_ARABIC = 'ar';
    
    // Similarity thresholds
    const THRESHOLD_HIGH = 90;      // 90-100%
    const THRESHOLD_MEDIUM = 70;    // 70-89%
    const THRESHOLD_LOW = 50;       // 50-69%
    
    // Result limit
    const MAX_RESULTS = 100;
    
    /**
     * Main search method - finds similar products
     *
     * @param string $searchTerm The product name to search for
     * @param string $language Language code ('en' or 'ar')
     * @param int|null $countryId Filter by country (default: null = all)
     * @param int|null $class Filter by trademark class (default: null = all)
     * @param string|null $productNumber Filter by product number (default: null)
     * @param array $strategies Search strategies to use (default: ['exact', 'fuzzy'])
     * @param int $limit Maximum results to return (default: 100)
     * @return array Array of matching products with similarity scores
     */
    public function findSimilarProducts(
        string $searchTerm,
        string $language = self::LANG_ENGLISH,
        ?int $countryId = null,
        ?int $class = null,
        ?string $productNumber = null,
        array $strategies = [self::STRATEGY_EXACT, self::STRATEGY_FUZZY],
        int $limit = self::MAX_RESULTS
    ): array {
        $startTime = microtime(true);
        
        try {
            // Normalize input
            $searchTerm = $this->normalizeText($searchTerm);
            $language = strtolower($language);
            
            // Validate language
            if (!in_array($language, [self::LANG_ENGLISH, self::LANG_ARABIC])) {
                throw new \InvalidArgumentException("Invalid language: {$language}");
            }
            
            // Build base query
            $query = $this->buildBaseQuery($countryId, $class, $productNumber);
            
            // Execute search strategies
            $results = [];
            foreach ($strategies as $strategy) {
                switch ($strategy) {
                    case self::STRATEGY_EXACT:
                        $results = array_merge($results, $this->exactSearch($query->clone(), $searchTerm, $language));
                        break;
                    case self::STRATEGY_FUZZY:
                        $results = array_merge($results, $this->fuzzySearch($query->clone(), $searchTerm, $language));
                        break;
                    case self::STRATEGY_PHONETIC:
                        $results = array_merge($results, $this->phoneticSearch($query->clone(), $searchTerm, $language));
                        break;
                    case self::STRATEGY_SEMANTIC:
                        $results = array_merge($results, $this->semanticSearch($query->clone(), $searchTerm, $language));
                        break;
                }
            }
            
            // Remove duplicates and add similarity scores
            $results = $this->processFinalResults($results, $searchTerm, $language, $limit);
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('Product search completed', [
                'term' => $searchTerm,
                'language' => $language,
                'strategies' => $strategies,
                'results' => count($results),
                'time_ms' => $executionTime
            ]);
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Product search failed', [
                'term' => $searchTerm,
                'language' => $language,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }
    
    /**
     * Process Excel file - finds similar products for multiple rows
     *
     * @param array $rows Excel rows (array of arrays)
     * @param int $countryId Country ID to search in
     * @param int|null $class Trademark class filter (optional)
     * @param array $strategies Search strategies to use
     * @param callable|null $progressCallback Callback for progress updates
     * @return array Results grouped by row number
     */
    public function processExcelFile(
        array $rows,
        int $countryId,
        ?int $class = null,
        array $strategies = [self::STRATEGY_EXACT, self::STRATEGY_FUZZY],
        ?callable $progressCallback = null
    ): array {
        $startTime = microtime(true);
        $allResults = [];
        $rowNumber = 0;
        $processedCount = 0;
        $totalRows = count($rows);
        
        try {
            foreach ($rows as $row) {
                $rowNumber++;
                
                // Skip header row and empty rows
                if ($rowNumber === 1 || $this->isEmptyRow($row)) {
                    continue;
                }
                
                try {
                    // Parse row data
                    $parsedData = $this->parseExcelRow($row, $class);
                    
                    if (!$parsedData['searchTerm']) {
                        continue;
                    }
                    
                    // Search for similar products
                    $results = $this->findSimilarProducts(
                        $parsedData['searchTerm'],
                        $parsedData['language'],
                        $countryId,
                        $parsedData['class'],
                        null, // Don't use productNumber as filter for Excel
                        $strategies,
                        50 // Limit per row for Excel
                    );
                    
                    if (!empty($results)) {
                        $allResults[] = [
                            'row_number' => $rowNumber,
                            'search_term' => $parsedData['searchTerm'],
                            'language' => $parsedData['language'],
                            'class' => $parsedData['class'],
                            'results' => $results,
                            'result_count' => count($results)
                        ];
                    }
                    
                    $processedCount++;
                    
                    // Progress callback
                    if ($progressCallback) {
                        $progressCallback($rowNumber, $totalRows, $processedCount);
                    }
                    
                } catch (\Exception $e) {
                    Log::warning('Excel row processing failed', [
                        'row_number' => $rowNumber,
                        'error' => $e->getMessage()
                    ]);
                }
            }
            
            $executionTime = round((microtime(true) - $startTime), 2);
            
            Log::info('Excel processing completed', [
                'total_rows' => $totalRows,
                'processed_rows' => $processedCount,
                'results_found' => count($allResults),
                'execution_time' => $executionTime . 's'
            ]);
            
            return $allResults;
            
        } catch (\Exception $e) {
            Log::error('Excel processing failed', [
                'error' => $e->getMessage(),
                'row' => $rowNumber
            ]);
            throw $e;
        }
    }
    
    /**
     * Build base query with filters
     */
    private function buildBaseQuery(?int $countryId, ?int $class, ?string $productNumber)
    {
        $query = ProductsRecogniser::query();
        
        if ($countryId) {
            $query->where('country_id', $countryId);
        }
        
        if ($class) {
            $query->where('class', $class);
        }
        
        if ($productNumber) {
            $query->where('product_number', $productNumber);
        }
        
        return $query;
    }
    
    /**
     * Exact match search - WORD-BOUNDARY matching (not substring)
     * Searches for complete words only, not parts of words
     */
    private function exactSearch($query, string $searchTerm, string $language): array
    {
        $fieldName = $language === self::LANG_ARABIC ? 'ar_name' : 'en_name';
        
        try {
            // Get all products that might match
            $allProducts = $query->where($fieldName, 'LIKE', '%' . $searchTerm . '%')->get();
            
            $results = [];
            $searchTermLower = strtolower($searchTerm);
            
            foreach ($allProducts as $product) {
                $productText = $product->$fieldName;
                $productWords = $this->extractWords($productText, $language);
                
                // Check if search term exists as a complete word
                $exactMatch = false;
                foreach ($productWords as $word) {
                    if (strtolower($word) === $searchTermLower) {
                        $exactMatch = true;
                        break;
                    }
                }
                
                if ($exactMatch) {
                    $results[] = $this->formatProduct($product, $searchTerm, $language, 100, self::STRATEGY_EXACT);
                }
            }
            
            Log::debug('Exact search (word-boundary)', ['count' => count($results), 'term' => $searchTerm]);
            
            return array_slice($results, 0, 50);
            
        } catch (\Exception $e) {
            Log::error('Exact search failed', ['error' => $e->getMessage()]);
            return [];
        }
    }
    
    /**
     * Fuzzy match search - similar spelling using Levenshtein distance
     */
    private function fuzzySearch($query, string $searchTerm, string $language): array
    {
        $fieldName = $language === self::LANG_ARABIC ? 'ar_name' : 'en_name';
        
        try {
            // Get products with similar length (optimization)
            $termLength = mb_strlen($searchTerm);
            $minLength = max(1, $termLength - 5);
            $maxLength = $termLength + 5;
            
            $results = $query
                ->whereRaw("CHAR_LENGTH({$fieldName}) BETWEEN ? AND ?", [$minLength, $maxLength])
                ->limit(100)
                ->get()
                ->map(function ($product) use ($searchTerm, $language, $fieldName) {
                    $productName = $product->{$fieldName};
                    $similarity = $this->calculateLevenshteinSimilarity($searchTerm, $productName);
                    
                    if ($similarity >= self::THRESHOLD_LOW) {
                        return $this->formatProduct($product, $searchTerm, $language, $similarity, self::STRATEGY_FUZZY);
                    }
                    return null;
                })
                ->filter()
                ->values()
                ->toArray();
            
            Log::debug('Fuzzy search', ['count' => count($results), 'term' => $searchTerm]);
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Fuzzy search failed', ['error' => $e->getMessage()]);
            return [];
        }
    }
    
    /**
     * Phonetic search - similar pronunciation using Soundex
     */
    private function phoneticSearch($query, string $searchTerm, string $language): array
    {
        // Only works well for English
        if ($language !== self::LANG_ENGLISH) {
            return [];
        }
        
        try {
            $words = explode(' ', $searchTerm);
            $soundexValues = array_map('soundex', $words);
            
            $results = $query
                ->limit(100)
                ->get()
                ->filter(function ($product) use ($soundexValues, $searchTerm) {
                    $productWords = explode(' ', $product->en_name);
                    $productSoundex = array_map('soundex', $productWords);
                    
                    // Check if any soundex values match
                    $matches = array_intersect($soundexValues, $productSoundex);
                    return count($matches) > 0;
                })
                ->map(function ($product) use ($searchTerm) {
                    return $this->formatProduct($product, $searchTerm, self::LANG_ENGLISH, 75, self::STRATEGY_PHONETIC);
                })
                ->values()
                ->toArray();
            
            Log::debug('Phonetic search', ['count' => count($results), 'term' => $searchTerm]);
            
            return $results;
            
        } catch (\Exception $e) {
            Log::error('Phonetic search failed', ['error' => $e->getMessage()]);
            return [];
        }
    }
    
    /**
     * Semantic search - similar meaning using synonyms (WORD-LEVEL MATCHING)
     * Searches for complete words that have the same meaning, not partial matches
     */
    private function semanticSearch($query, string $searchTerm, string $language): array
    {
        try {
            $synonyms = $this->getSynonyms($searchTerm, $language);
            
            if (empty($synonyms)) {
                return [];
            }
            
            $fieldName = $language === self::LANG_ARABIC ? 'ar_name' : 'en_name';
            $results = [];
            
            // Get all potential products
            $allProducts = $query->clone()->get();
            
            // Extract search term words (normalize and split)
            $searchWords = $this->extractWords($searchTerm, $language);
            
            // For each product, check if any of its words match synonyms
            foreach ($allProducts as $product) {
                $productText = $product->$fieldName;
                $productWords = $this->extractWords($productText, $language);
                
                // Check if any product word is a synonym of any search word
                $matchFound = false;
                $matchedWord = '';
                
                foreach ($searchWords as $searchWord) {
                    // Get synonyms for this search word (these are the words we're looking for)
                    $wordSynonyms = $this->getSynonyms($searchWord, $language);
                    
                    if (empty($wordSynonyms)) {
                        continue;
                    }
                    
                    // Check if any product word is EXACTLY a synonym (complete word match)
                    foreach ($productWords as $productWord) {
                        // Normalize both for comparison
                        $normalizedProductWord = strtolower(trim($productWord));
                        $normalizedSynonyms = array_map(function($syn) {
                            return strtolower(trim($syn));
                        }, $wordSynonyms);
                        
                        // EXACT word match - product contains a synonym of search term
                        if (in_array($normalizedProductWord, $normalizedSynonyms)) {
                            $matchFound = true;
                            $matchedWord = $productWord;
                            break 2;
                        }
                    }
                }
                
                if ($matchFound) {
                    $results[] = $this->formatProduct($product, $searchTerm, $language, 85, self::STRATEGY_SEMANTIC);
                }
            }
            
            Log::debug('Semantic search (word-level)', [
                'count' => count($results), 
                'term' => $searchTerm, 
                'search_words' => $searchWords,
                'synonyms' => count($synonyms)
            ]);
            
            return array_slice($results, 0, 50); // Limit results
            
        } catch (\Exception $e) {
            Log::error('Semantic search failed', ['error' => $e->getMessage()]);
            return [];
        }
    }
    
    /**
     * Extract individual words from text (normalized)
     */
    private function extractWords(?string $text, string $language): array
    {
        // Handle null or empty text
        if (empty($text)) {
            return [];
        }
        
        // Remove special characters but keep letters and spaces
        if ($language === self::LANG_ARABIC) {
            // For Arabic, keep Arabic letters and spaces
            $text = preg_replace('/[^\p{Arabic}\s]/u', ' ', $text);
        } else {
            // For English, keep English letters and spaces
            $text = preg_replace('/[^a-zA-Z\s]/', ' ', $text);
        }
        
        // Split into words
        $words = preg_split('/\s+/', $text, -1, PREG_SPLIT_NO_EMPTY);
        
        // Normalize and filter
        $words = array_map('strtolower', $words);
        $words = array_map('trim', $words);
        $words = array_filter($words, function($word) {
            return strlen($word) >= 2; // Ignore single characters
        });
        
        return array_values(array_unique($words));
    }
    
    /**
     * Parse Excel row to extract search data
     * Supports multiple formats:
     * - Format 1: [id, en, number, ar, class]
     * - Format 2: [id, ar, en, number, class]
     */
    private function parseExcelRow(array $row, ?int $defaultClass = null): array
    {
        // Extract values with null safety
        $col1 = isset($row[1]) ? trim(strval($row[1])) : '';
        $col2 = isset($row[2]) ? trim(strval($row[2])) : '';
        $col3 = isset($row[3]) ? trim(strval($row[3])) : '';
        $col4 = isset($row[4]) ? $row[4] : null;
        
        // ALWAYS use Format 1: [id, en, number, ar, class]
        // This is the standard format for the sample files
        return [
            'enName' => $col1,
            'productNumber' => $col2,
            'arName' => $col3,
            'class' => !empty($col4) ? (int)$col4 : $defaultClass,
            'searchTerm' => !empty($col1) ? $col1 : (!empty($col3) ? $col3 : null),
            'language' => !empty($col1) ? self::LANG_ENGLISH : (!empty($col3) ? self::LANG_ARABIC : self::LANG_ENGLISH)
        ];
    }
    
    /**
     * Check if Excel row is empty
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (!empty(trim(strval($cell)))) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Process final results - remove duplicates, sort by similarity
     */
    private function processFinalResults(array $results, string $searchTerm, string $language, int $limit): array
    {
        // Remove duplicates by ID
        $unique = [];
        foreach ($results as $result) {
            if (!isset($unique[$result['id']])) {
                $unique[$result['id']] = $result;
            } else {
                // Keep the one with higher similarity
                if ($result['similarity_percentage'] > $unique[$result['id']]['similarity_percentage']) {
                    $unique[$result['id']] = $result;
                }
            }
        }
        
        // Sort by similarity (highest first)
        usort($unique, function ($a, $b) {
            return $b['similarity_percentage'] <=> $a['similarity_percentage'];
        });
        
        // Limit results
        return array_slice($unique, 0, $limit);
    }
    
    /**
     * Format product for output
     */
    private function formatProduct($product, string $searchTerm, string $language, float $similarity, string $strategy): array
    {
        return [
            'id' => $product->id,
            'en_name' => $product->en_name,
            'ar_name' => $product->ar_name,
            'class' => $product->class,
            'product_number' => $product->product_number,
            'country_id' => $product->country_id,
            'similarity_percentage' => round($similarity, 2),
            'similarity_level' => $this->getSimilarityLevel($similarity),
            'match_strategy' => $strategy,
            'search_term' => $searchTerm,
            'search_language' => $language
        ];
    }
    
    /**
     * Get similarity level label
     */
    private function getSimilarityLevel(float $similarity): string
    {
        if ($similarity >= self::THRESHOLD_HIGH) {
            return 'high';
        } elseif ($similarity >= self::THRESHOLD_MEDIUM) {
            return 'medium';
        } else {
            return 'low';
        }
    }
    
    /**
     * Calculate Levenshtein similarity percentage
     */
    private function calculateLevenshteinSimilarity(string $str1, string $str2): float
    {
        $str1 = strtolower($this->normalizeText($str1));
        $str2 = strtolower($this->normalizeText($str2));
        
        $maxLen = max(mb_strlen($str1), mb_strlen($str2));
        if ($maxLen == 0) {
            return 100.0;
        }
        
        $distance = levenshtein($str1, $str2);
        return round((1 - $distance / $maxLen) * 100, 2);
    }
    
    /**
     * Normalize text - remove extra spaces, trim
     */
    private function normalizeText(string $text): string
    {
        return preg_replace('/\s+/', ' ', trim($text));
    }
    
    /**
     * Get synonyms for a term using enhanced SynonymService
     */
    private function getSynonyms(string $term, string $language): array
    {
        return SynonymService::getSynonyms($term, $language);
    }
}
