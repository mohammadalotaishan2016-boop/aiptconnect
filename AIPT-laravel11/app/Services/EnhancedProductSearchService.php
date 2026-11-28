<?php

namespace App\Services;

use App\Models\ProductsRecogniser;
use App\Models\Country;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Enhanced Product Search Service
 * 
 * Returns categorized search results: Exact → Like → Synonym
 * 
 * @version 2.0.0
 * @author AIPT Development Team
 */
class EnhancedProductSearchService
{
    // Match types
    const MATCH_EXACT = 'exact';
    const MATCH_LIKE = 'like';
    const MATCH_SYNONYM = 'synonym';
    
    // Languages
    const LANG_ENGLISH = 'en';
    const LANG_ARABIC = 'ar';
    
    // Confidence thresholds
    const THRESHOLD_EXACT = 100;
    const THRESHOLD_HIGH = 90;
    const THRESHOLD_MEDIUM = 70;
    const THRESHOLD_LOW = 50;
    
    /**
     * @var SynonymService
     */
    protected $synonymService;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        $this->synonymService = app(SynonymService::class);
    }
    
    /**
     * Search with categorized results (MAIN METHOD)
     * 
     * Returns results separated by match type for accuracy
     * 
     * @param string $searchTerm The product name to search
     * @param string|null $language Language code ('en' or 'ar'), auto-detect if null
     * @param int|null $countryId Country ID filter
     * @param int|null $class Trademark class filter (1-45)
     * @param array $options Additional options
     * @return array ['exact' => [...], 'like' => [...], 'synonym' => [...]]
     */
    public function searchCategorized(
        string $searchTerm,
        ?string $language = null,
        ?int $countryId = null,
        ?int $class = null,
        array $options = []
    ): array {
        $startTime = microtime(true);
        
        try {
            // Normalize and validate input
            $searchTerm = $this->normalizeText($searchTerm);
            
            // Auto-detect language if not provided
            if (!$language) {
                $language = $this->detectLanguage($searchTerm);
            }
            
            // Validate language
            if (!in_array($language, [self::LANG_ENGLISH, self::LANG_ARABIC])) {
                throw new \InvalidArgumentException("Invalid language: {$language}");
            }
            
            Log::info('Enhanced search started', [
                'search_term' => $searchTerm,
                'language' => $language,
                'country_id' => $countryId,
                'class' => $class,
            ]);
            
            // Build base query
            $baseQuery = $this->buildBaseQuery($countryId, $class);
            
            // Perform searches in SEPARATE categories
            $results = [
                'exact' => $this->exactSearch($baseQuery->clone(), $searchTerm, $language),
                'like' => $this->likeSearch($baseQuery->clone(), $searchTerm, $language),
                'synonym' => $this->synonymSearch($baseQuery->clone(), $searchTerm, $language, $class),
            ];
            
            // Add metadata
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            $metadata = [
                'search_term' => $searchTerm,
                'language' => $language,
                'country_id' => $countryId,
                'class' => $class,
                'total_exact' => count($results['exact']),
                'total_like' => count($results['like']),
                'total_synonym' => count($results['synonym']),
                'execution_time_ms' => $executionTime,
                'timestamp' => now()->toIso8601String(),
            ];
            
            Log::info('Enhanced search completed', $metadata);
            
            return [
                'results' => $results,
                'metadata' => $metadata,
            ];
            
        } catch (\Exception $e) {
            Log::error('Enhanced search failed', [
                'search_term' => $searchTerm,
                'language' => $language,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Exact match search - 100% confidence
     * 
     * Finds products where the search term appears as a complete word
     */
    private function exactSearch($query, string $searchTerm, string $language): array
    {
        $fieldName = $language === self::LANG_ARABIC ? 'ar_name' : 'en_name';
        $results = [];
        
        try {
            // Strategy 1: Exact full string match (case-insensitive)
            $fullMatches = $query->clone()
                ->whereRaw("LOWER({$fieldName}) = ?", [strtolower($searchTerm)])
                ->limit(50)
                ->get();
            
            foreach ($fullMatches as $product) {
                $results[] = $this->formatProduct($product, $searchTerm, $language, 100, self::MATCH_EXACT, [
                    'match_strategy' => 'full_string_match'
                ]);
            }
            
            // Strategy 2: Word-boundary exact match
            $wordMatches = $query->clone()
                ->where($fieldName, 'LIKE', '%' . $searchTerm . '%')
                ->limit(100)
                ->get();
            
            $searchTermLower = strtolower($searchTerm);
            
            foreach ($wordMatches as $product) {
                // Skip if already added as full match
                if (strtolower($product->$fieldName) === $searchTermLower) {
                    continue;
                }
                
                $productWords = $this->extractWords($product->$fieldName, $language);
                
                // Check if search term exists as a complete word
                foreach ($productWords as $word) {
                    if (strtolower($word) === $searchTermLower) {
                        $results[] = $this->formatProduct($product, $searchTerm, $language, 98, self::MATCH_EXACT, [
                            'match_strategy' => 'word_boundary_match'
                        ]);
                        break;
                    }
                }
            }
            
            // Strategy 3: Normalized match (for Arabic - remove diacritics)
            if ($language === self::LANG_ARABIC) {
                $normalizedTerm = $this->normalizeArabic($searchTerm);
                $normalizedMatches = $query->clone()
                    ->where($fieldName, 'LIKE', '%' . $normalizedTerm . '%')
                    ->limit(50)
                    ->get();
                
                foreach ($normalizedMatches as $product) {
                    $normalizedProductName = $this->normalizeArabic($product->$fieldName);
                    if (stripos($normalizedProductName, $normalizedTerm) !== false) {
                        // Check if not already added
                        $alreadyAdded = false;
                        foreach ($results as $existing) {
                            if ($existing['id'] === $product->id) {
                                $alreadyAdded = true;
                                break;
                            }
                        }
                        
                        if (!$alreadyAdded) {
                            $results[] = $this->formatProduct($product, $searchTerm, $language, 96, self::MATCH_EXACT, [
                                'match_strategy' => 'normalized_arabic_match'
                            ]);
                        }
                    }
                }
            }
            
            // Remove duplicates and sort by confidence
            $results = $this->deduplicateResults($results);
            usort($results, function($a, $b) {
                return $b['confidence_score'] <=> $a['confidence_score'];
            });
            
            Log::debug('Exact search completed', [
                'count' => count($results),
                'term' => $searchTerm
            ]);
            
            return array_slice($results, 0, 50);
            
        } catch (\Exception $e) {
            Log::error('Exact search failed', [
                'error' => $e->getMessage(),
                'term' => $searchTerm
            ]);
            return [];
        }
    }
    
    /**
     * Like/Fuzzy match search - 50-99% confidence
     * 
     * Finds products with similar spelling using Levenshtein distance
     */
    private function likeSearch($query, string $searchTerm, string $language): array
    {
        $fieldName = $language === self::LANG_ARABIC ? 'ar_name' : 'en_name';
        $results = [];
        
        try {
            // Get products with similar length (optimization)
            $termLength = mb_strlen($searchTerm);
            $minLength = max(1, $termLength - 5);
            $maxLength = $termLength + 10;
            
            $potentialMatches = $query
                ->whereRaw("CHAR_LENGTH({$fieldName}) BETWEEN ? AND ?", [$minLength, $maxLength])
                ->where($fieldName, 'LIKE', '%' . mb_substr($searchTerm, 0, 3) . '%') // First 3 chars optimization
                ->limit(200)
                ->get();
            
            foreach ($potentialMatches as $product) {
                $productName = $product->{$fieldName};
                
                // Calculate similarity
                $similarity = $this->calculateLevenshteinSimilarity($searchTerm, $productName);
                
                // Only include if meets threshold and is NOT exact match
                if ($similarity >= self::THRESHOLD_LOW && $similarity < 100) {
                    $results[] = $this->formatProduct($product, $searchTerm, $language, $similarity, self::MATCH_LIKE, [
                        'match_strategy' => 'levenshtein_distance'
                    ]);
                }
            }
            
            // Sort by confidence (highest first)
            usort($results, function($a, $b) {
                return $b['confidence_score'] <=> $a['confidence_score'];
            });
            
            Log::debug('Like search completed', [
                'count' => count($results),
                'term' => $searchTerm
            ]);
            
            return array_slice($results, 0, 50);
            
        } catch (\Exception $e) {
            Log::error('Like search failed', [
                'error' => $e->getMessage(),
                'term' => $searchTerm
            ]);
            return [];
        }
    }
    
    /**
     * Synonym match search - 85% confidence
     * 
     * Finds products with similar meaning using synonym dictionary
     */
    private function synonymSearch($query, string $searchTerm, string $language, ?int $class = null): array
    {
        $fieldName = $language === self::LANG_ARABIC ? 'ar_name' : 'en_name';
        $results = [];
        
        try {
            // Get synonyms from dictionary
            $synonyms = $this->getSynonyms($searchTerm, $language);
            
            if (empty($synonyms)) {
                Log::debug('No synonyms found', ['term' => $searchTerm]);
                return [];
            }
            
            Log::debug('Synonyms found', [
                'term' => $searchTerm,
                'synonyms' => $synonyms,
                'count' => count($synonyms)
            ]);
            
            // Search for each synonym
            foreach ($synonyms as $synonym) {
                $synonymMatches = $query->clone()
                    ->where($fieldName, 'LIKE', '%' . $synonym . '%')
                    ->limit(30)
                    ->get();
                
                foreach ($synonymMatches as $product) {
                    $productWords = $this->extractWords($product->$fieldName, $language);
                    $synonymLower = strtolower($synonym);
                    
                    // Check if synonym exists as complete word
                    $matchFound = false;
                    foreach ($productWords as $word) {
                        if (strtolower($word) === $synonymLower) {
                            $matchFound = true;
                            break;
                        }
                    }
                    
                    if ($matchFound) {
                        // Calculate confidence based on context
                        $confidence = 85;
                        
                        // Bonus if in same class
                        if ($class && $product->class == $class) {
                            $confidence += 5;
                        }
                        
                        $results[] = $this->formatProduct($product, $searchTerm, $language, $confidence, self::MATCH_SYNONYM, [
                            'match_strategy' => 'synonym_match',
                            'synonym_used' => $synonym
                        ]);
                    }
                }
            }
            
            // Remove duplicates
            $results = $this->deduplicateResults($results);
            
            // Sort by confidence
            usort($results, function($a, $b) {
                return $b['confidence_score'] <=> $a['confidence_score'];
            });
            
            Log::debug('Synonym search completed', [
                'count' => count($results),
                'term' => $searchTerm
            ]);
            
            return array_slice($results, 0, 50);
            
        } catch (\Exception $e) {
            Log::error('Synonym search failed', [
                'error' => $e->getMessage(),
                'term' => $searchTerm
            ]);
            return [];
        }
    }
    
    /**
     * Build base query with filters
     */
    private function buildBaseQuery(?int $countryId, ?int $class)
    {
        $query = ProductsRecogniser::query();
        
        if ($countryId) {
            $query->where('country_id', $countryId);
        }
        
        if ($class) {
            $query->where('class', $class);
        }
        
        return $query;
    }
    
    /**
     * Format product for output
     */
    private function formatProduct($product, string $searchTerm, string $language, float $confidence, string $matchType, array $metadata = []): array
    {
        return [
            'id' => $product->id,
            'en_name' => $product->en_name,
            'ar_name' => $product->ar_name,
            'class' => $product->class,
            'product_number' => $product->product_number,
            'country_id' => $product->country_id,
            'confidence_score' => round($confidence, 2),
            'match_type' => $matchType,
            'match_level' => $this->getConfidenceLevel($confidence),
            'search_term' => $searchTerm,
            'search_language' => $language,
            'metadata' => $metadata,
        ];
    }
    
    /**
     * Get confidence level label
     */
    private function getConfidenceLevel(float $confidence): string
    {
        if ($confidence >= self::THRESHOLD_EXACT) {
            return 'perfect';
        } elseif ($confidence >= self::THRESHOLD_HIGH) {
            return 'high';
        } elseif ($confidence >= self::THRESHOLD_MEDIUM) {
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
     * Extract individual words from text
     */
    private function extractWords(?string $text, string $language): array
    {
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
            return strlen($word) >= 2;
        });
        
        return array_values(array_unique($words));
    }
    
    /**
     * Remove duplicate results (keep highest confidence)
     */
    private function deduplicateResults(array $results): array
    {
        $unique = [];
        
        foreach ($results as $result) {
            $id = $result['id'];
            
            if (!isset($unique[$id])) {
                $unique[$id] = $result;
            } else {
                // Keep the one with higher confidence
                if ($result['confidence_score'] > $unique[$id]['confidence_score']) {
                    $unique[$id] = $result;
                }
            }
        }
        
        return array_values($unique);
    }
    
    /**
     * Normalize text - remove extra spaces, trim
     */
    private function normalizeText(string $text): string
    {
        return preg_replace('/\s+/', ' ', trim($text));
    }
    
    /**
     * Normalize Arabic text - remove diacritics
     */
    private function normalizeArabic(string $text): string
    {
        // Remove Arabic diacritics (tashkeel)
        $text = preg_replace('/[\x{064B}-\x{065F}]/u', '', $text);
        
        // Normalize Arabic letters
        $text = str_replace(['أ', 'إ', 'آ'], 'ا', $text);
        $text = str_replace('ة', 'ه', $text);
        $text = str_replace('ى', 'ي', $text);
        
        return $text;
    }
    
    /**
     * Auto-detect language from text
     */
    public function detectLanguage(string $text): string
    {
        // Check for Arabic characters
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
            return self::LANG_ARABIC;
        }
        
        // Default to English
        return self::LANG_ENGLISH;
    }
    
    /**
     * Find country by name (fuzzy search)
     * 
     * @param string $countryName Country name to search
     * @return object|null Country object or null
     */
    public function findCountryByName(string $countryName): ?object
    {
        // Try cache first
        $cacheKey = 'country_lookup:' . md5(strtolower($countryName));
        
        return Cache::remember($cacheKey, 3600, function() use ($countryName) {
            // Exact match first
            $country = DB::table('countries')
                ->whereRaw('LOWER(country_name) = ?', [strtolower($countryName)])
                ->first();
            
            if ($country) {
                return $country;
            }
            
            // Fuzzy match
            $country = DB::table('countries')
                ->where('country_name', 'LIKE', '%' . $countryName . '%')
                ->first();
            
            return $country;
        });
    }
    
    /**
     * Get synonyms for a term
     */
    private function getSynonyms(string $term, string $language): array
    {
        try {
            return $this->synonymService->getSynonyms($term, $language);
        } catch (\Exception $e) {
            Log::warning('Synonym lookup failed', [
                'term' => $term,
                'language' => $language,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }
}

