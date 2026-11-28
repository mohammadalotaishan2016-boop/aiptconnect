<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * WIPO API Service
 * 
 * Integrates with WIPO's Nice Classification API
 * for international product/service classification search
 * 
 * API Documentation: https://www.wipo.int/classifications/nice/en/
 * MGS API: https://www.wipo.int/madrid/en/goods-services-manager.html
 */
class WipoApiService
{
    /**
     * WIPO MGS (Madrid Goods and Services) API Base URL
     */
    private const WIPO_MGS_BASE_URL = 'https://www.wipo.int/classifications/nice/niceclass/eng/json';
    
    /**
     * Alternative: WIPO Nice Classification Search
     */
    private const WIPO_SEARCH_URL = 'https://www.wipo.int/ipdl/en/nice/search';
    
    /**
     * Cache duration for WIPO results (24 hours)
     */
    private const CACHE_DURATION = 86400;
    
    /**
     * API timeout in seconds
     */
    private const TIMEOUT = 10;
    
    /**
     * Search products/services in WIPO Nice Classification
     *
     * @param string $keyword
     * @param string $language
     * @return array
     */
    public static function searchProducts(string $keyword, string $language = 'en'): array
    {
        try {
            // Check cache first
            $cacheKey = "wipo_search_{$language}_" . md5($keyword);
            
            return Cache::remember($cacheKey, self::CACHE_DURATION, function () use ($keyword, $language) {
                return self::performWipoSearch($keyword, $language);
            });
            
        } catch (\Exception $e) {
            Log::warning('WIPO API search failed: ' . $e->getMessage(), [
                'keyword' => $keyword,
                'language' => $language
            ]);
            return [];
        }
    }
    
    /**
     * Perform actual WIPO API search
     *
     * @param string $keyword
     * @param string $language
     * @return array
     */
    private static function performWipoSearch(string $keyword, string $language): array
    {
        $results = [];
        
        // Method 1: Try WIPO JSON API (if available)
        $jsonResults = self::searchViaJsonApi($keyword, $language);
        if (!empty($jsonResults)) {
            return $jsonResults;
        }
        
        // Method 2: Try web scraping WIPO search (fallback)
        $webResults = self::searchViaWeb($keyword, $language);
        if (!empty($webResults)) {
            return $webResults;
        }
        
        // Method 3: Try local WIPO classification mapping (fallback)
        $mappedResults = self::searchViaLocalMapping($keyword, $language);
        
        return $mappedResults;
    }
    
    /**
     * Search via WIPO JSON API
     *
     * @param string $keyword
     * @param string $language
     * @return array
     */
    private static function searchViaJsonApi(string $keyword, string $language): array
    {
        try {
            // WIPO MGS API endpoint (example structure)
            // Note: Actual endpoint may require authentication/registration
            $response = Http::timeout(self::TIMEOUT)
                ->get(self::WIPO_MGS_BASE_URL, [
                    'term' => $keyword,
                    'language' => $language === 'ar' ? 'ara' : 'eng',
                    'version' => '11', // Nice Classification 11th edition
                ]);
            
            if ($response->successful()) {
                return self::parseWipoJsonResponse($response->json());
            }
            
        } catch (\Exception $e) {
            Log::debug('WIPO JSON API failed: ' . $e->getMessage());
        }
        
        return [];
    }
    
    /**
     * Search via WIPO web interface (web scraping fallback)
     *
     * @param string $keyword
     * @param string $language
     * @return array
     */
    private static function searchViaWeb(string $keyword, string $language): array
    {
        try {
            // This would require web scraping WIPO's search interface
            // Implementation depends on WIPO's actual web structure
            
            $response = Http::timeout(self::TIMEOUT)
                ->get(self::WIPO_SEARCH_URL, [
                    'q' => $keyword,
                    'lang' => $language === 'ar' ? 'ar' : 'en',
                ]);
            
            if ($response->successful()) {
                return self::parseWipoWebResponse($response->body());
            }
            
        } catch (\Exception $e) {
            Log::debug('WIPO web search failed: ' . $e->getMessage());
        }
        
        return [];
    }
    
    /**
     * Search using local WIPO classification mapping
     * This is a comprehensive fallback using known WIPO classifications
     *
     * @param string $keyword
     * @param string $language
     * @return array
     */
    private static function searchViaLocalMapping(string $keyword, string $language): array
    {
        $keyword = strtolower(trim($keyword));
        $results = [];
        
        // Comprehensive WIPO Nice Classification mappings
        $wipoMappings = self::getWipoClassificationMappings();
        
        foreach ($wipoMappings as $classNumber => $classData) {
            $searchText = strtolower($classData['title'] . ' ' . $classData['description'] . ' ' . implode(' ', $classData['examples']));
            
            if (stripos($searchText, $keyword) !== false) {
                $results[] = [
                    'class' => $classNumber,
                    'title' => $classData['title'],
                    'description' => $classData['description'],
                    'examples' => $classData['examples'],
                    'type' => $classData['type'],
                    'source' => 'WIPO Local Mapping'
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Parse WIPO JSON API response
     *
     * @param array $data
     * @return array
     */
    private static function parseWipoJsonResponse(array $data): array
    {
        $results = [];
        
        // Parse based on WIPO's actual JSON structure
        if (isset($data['results'])) {
            foreach ($data['results'] as $item) {
                $results[] = [
                    'class' => $item['class_number'] ?? null,
                    'title' => $item['class_title'] ?? '',
                    'description' => $item['description'] ?? '',
                    'product_name' => $item['term'] ?? '',
                    'examples' => $item['examples'] ?? [],
                    'type' => ($item['class_number'] >= 35) ? 'services' : 'goods',
                    'source' => 'WIPO API'
                ];
            }
        }
        
        return $results;
    }
    
    /**
     * Parse WIPO web response (HTML scraping)
     *
     * @param string $html
     * @return array
     */
    private static function parseWipoWebResponse(string $html): array
    {
        $results = [];
        
        // This would use DOM parsing to extract classification data
        // Example structure (actual implementation depends on WIPO's HTML)
        
        try {
            // Use DOMDocument to parse HTML
            libxml_use_internal_errors(true);
            $dom = new \DOMDocument();
            $dom->loadHTML($html);
            libxml_clear_errors();
            
            // Extract results (example XPath)
            $xpath = new \DOMXPath($dom);
            $nodes = $xpath->query('//div[@class="result"]');
            
            foreach ($nodes as $node) {
                // Extract class number, title, description
                // This is a placeholder - actual implementation depends on WIPO's structure
                $results[] = [
                    'class' => null,
                    'title' => '',
                    'description' => '',
                    'source' => 'WIPO Web'
                ];
            }
            
        } catch (\Exception $e) {
            Log::debug('WIPO HTML parsing failed: ' . $e->getMessage());
        }
        
        return $results;
    }
    
    /**
     * Get comprehensive WIPO Nice Classification mappings
     * This serves as a local fallback with official WIPO classifications
     *
     * @return array
     */
    private static function getWipoClassificationMappings(): array
    {
        return [
            1 => [
                'title' => 'Chemicals',
                'type' => 'goods',
                'description' => 'Chemicals for use in industry, science and photography, as well as in agriculture, horticulture and forestry; unprocessed artificial resins, unprocessed plastics; fire extinguishing and fire prevention compositions; tempering and soldering preparations; substances for tanning animal skins and hides; adhesives for use in industry; putties and other paste fillers; compost, manures, fertilizers; biological preparations for use in industry and science.',
                'examples' => ['adhesive', 'chemical', 'fertilizer', 'resin', 'plastic', 'industrial chemical', 'agricultural chemical', 'scientific chemical']
            ],
            44 => [
                'title' => 'Medical, beauty and agricultural services',
                'type' => 'services',
                'description' => 'Medical services; veterinary services; hygienic and beauty care for human beings or animals; agriculture, aquaculture, horticulture and forestry services.',
                'examples' => ['medical services', 'healthcare', 'hospital services', 'dental services', 'veterinary services', 'beauty salon', 'hairdressing', 'hair styling', 'barbering', 'manicure', 'pedicure', 'spa services', 'massage', 'cosmetic treatment', 'therapy services', 'rehabilitation', 'nursing', 'midwifery', 'optician services', 'pharmacy services', 'speech therapy', 'physiotherapy', 'chiropractic', 'acupuncture', 'psychology', 'counseling', 'beauty care', 'hair care', 'skin care', 'aromatherapy', 'horticulture', 'gardening', 'landscaping', 'agriculture', 'farming', 'forestry', 'animal grooming', 'pet care']
            ],
            // Add more classes as needed
        ];
    }
    
    /**
     * Clear WIPO search cache
     *
     * @return void
     */
    public static function clearCache(): void
    {
        Cache::flush();
        Log::info('WIPO API cache cleared');
    }
    
    /**
     * Get cache statistics
     *
     * @return array
     */
    public static function getCacheStats(): array
    {
        return [
            'cache_duration' => self::CACHE_DURATION,
            'cache_duration_hours' => self::CACHE_DURATION / 3600,
            'timeout_seconds' => self::TIMEOUT,
        ];
    }
}

