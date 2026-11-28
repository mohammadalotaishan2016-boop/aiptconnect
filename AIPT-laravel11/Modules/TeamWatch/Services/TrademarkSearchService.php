<?php

namespace Modules\TeamWatch\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

/**
 * Professional Trademark Search Service for TeamWatch Module
 * 
 * Provides comprehensive search capabilities including:
 * - Quick search across multiple fields
 * - Advanced filtering with multiple criteria
 * - Phonetic matching (SOUNDEX, Metaphone)
 * - Fuzzy search for typo tolerance
 * - Relevance scoring and result ranking
 * - Performance optimization with caching and indexes
 * 
 * @package Modules\TeamWatch\Services
 * @author AIPT System
 * @version 2.0.0
 */
class TrademarkSearchService
{
    /**
     * Search configuration constants
     */
    private const CACHE_TTL = 300; // 5 minutes
    private const MAX_RESULTS = 1000;
    private const DEFAULT_PER_PAGE = 25;
    
    /**
     * Searchable fields configuration with weights for relevance scoring
     */
    private array $searchableFields = [
        'trademark_name' => ['weight' => 10, 'type' => 'text', 'phonetic' => true],
        'aiptref' => ['weight' => 9, 'type' => 'exact', 'phonetic' => false],
        'clientref' => ['weight' => 8, 'type' => 'exact', 'phonetic' => false],
        'register_no' => ['weight' => 8, 'type' => 'exact', 'phonetic' => false],
        'filing_no' => ['weight' => 7, 'type' => 'exact', 'phonetic' => false],
        'class' => ['weight' => 5, 'type' => 'exact', 'phonetic' => false],
    ];

    /**
     * Related entity searchable fields
     */
    private array $relatedFields = [
        'clients.client_name' => ['weight' => 7, 'type' => 'text', 'phonetic' => true],
        'applicants.name' => ['weight' => 7, 'type' => 'text', 'phonetic' => true],
        'countries.country_name' => ['weight' => 4, 'type' => 'text', 'phonetic' => false],
        'associates.associate_name' => ['weight' => 3, 'type' => 'text', 'phonetic' => false],
    ];

    /**
     * Perform a comprehensive trademark search
     *
     * @param Request $request
     * @return array{results: LengthAwarePaginator, meta: array, filters: array}
     */
    public function search(Request $request): array
    {
        $startTime = microtime(true);
        
        try {
            // Build the base query with all joins
            $query = $this->buildBaseQuery();
            
            // Apply search criteria
            $searchApplied = $this->applySearchCriteria($query, $request);
            
            // Apply filters
            $filtersApplied = $this->applyFilters($query, $request);
            
            // Apply sorting
            $this->applySorting($query, $request);
            
            // Get pagination parameters
            $perPage = $this->getPerPage($request);
            $page = $request->input('page', 1);
            
            // Execute query with pagination
            $results = $query->paginate($perPage);
            
            // Calculate search metadata
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Build response
            return [
                'results' => $results,
                'meta' => [
                    'total' => $results->total(),
                    'per_page' => $results->perPage(),
                    'current_page' => $results->currentPage(),
                    'last_page' => $results->lastPage(),
                    'execution_time_ms' => $executionTime,
                    'search_applied' => $searchApplied,
                    'filters_applied' => $filtersApplied,
                ],
                'filters' => $this->getAvailableFilters(),
            ];
            
        } catch (\Exception $e) {
            Log::error('TrademarkSearchService Error: ' . $e->getMessage(), [
                'request' => $request->all(),
                'trace' => $e->getTraceAsString()
            ]);
            
            throw $e;
        }
    }

    /**
     * Build the base query with all necessary joins
     *
     * @return \Illuminate\Database\Query\Builder
     */
    private function buildBaseQuery()
    {
        return DB::table('trade_mark_tickets as t')
            ->leftJoin('clients as c', 'c.id', '=', 't.client_id')
            ->leftJoin('applicants as a', 'a.id', '=', 't.applicant_id')
            ->leftJoin('countries as co', 'co.id', '=', 't.country_id')
            ->leftJoin('associates as ass', 'ass.id', '=', 't.associate_id')
            ->leftJoin('users as u', 'u.id', '=', 't.assigned_to')
            ->leftJoin('procedures as p', 'p.id', '=', 't.procedure_id')
            ->leftJoin('methodes as m', 'm.id', '=', 't.methode_id')
            ->leftJoin('li_cases_ids as lci', function($join) {
                $join->on('lci.id_tkt', '=', 't.id')
                     ->where('lci.type', '=', 2); // Type 2 = Trademark
            })
            ->leftJoin('li_cases as lc', 'lci.case_id', '=', 'lc.id')
            ->whereNull('t.deleted_at')
            ->select([
                't.id',
                't.trademark_name',
                't.aiptref',
                't.clientref',
                't.register_no',
                't.filing_no',
                't.filing_date',
                't.class',
                't.img_paths',
                't.folder_path',
                't.country_id',
                't.client_id',
                't.applicant_id',
                't.associate_id',
                't.assigned_to',
                't.procedure_id',
                't.methode_id',
                't.TKT_Type',
                't.received_date',
                't.created_at',
                't.updated_at',
                'c.client_name',
                'a.name as applicant_name',
                'co.country_name',
                'co.code as country_code',
                'ass.associate_name',
                'u.name as assigned_user_name',
                'p.procedure_name',
                'm._methode_name as methode_name',
                DB::raw('CASE WHEN lci.case_id IS NOT NULL THEN 1 ELSE 0 END as is_linked_to_case'),
                'lc.id as case_id',
                'lc.title as case_title',
                'lc.aiptref as case_aiptref',
            ])
            ->groupBy('t.id');
    }

    /**
     * Apply search criteria to the query
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param Request $request
     * @return bool Whether any search was applied
     */
    private function applySearchCriteria($query, Request $request): bool
    {
        $searchApplied = false;
        
        // Quick search (searches across multiple fields)
        if ($quickSearch = $request->input('q')) {
            $modes = $this->normalizeSearchModes($request->input('search_mode', ['smart']));
            $this->applyQuickSearch($query, $quickSearch, $modes);
            $searchApplied = true;
        }
        
        // Advanced field-specific searches
        if ($request->input('trademark_name')) {
            $modes = $this->normalizeSearchModes($request->input('search_mode', ['smart']));
            $this->applyTrademarkNameSearch($query, $request->input('trademark_name'), $modes);
            $searchApplied = true;
        }
        
        if ($request->input('aiptref')) {
            $this->applyExactOrPartialSearch($query, 't.aiptref', $request->input('aiptref'));
            $searchApplied = true;
        }
        
        if ($request->input('clientref')) {
            $this->applyExactOrPartialSearch($query, 't.clientref', $request->input('clientref'));
            $searchApplied = true;
        }
        
        if ($request->input('register_no')) {
            $this->applyExactOrPartialSearch($query, 't.register_no', $request->input('register_no'));
            $searchApplied = true;
        }
        
        if ($request->input('filing_no')) {
            $this->applyExactOrPartialSearch($query, 't.filing_no', $request->input('filing_no'));
            $searchApplied = true;
        }
        
        if ($request->input('client_name')) {
            $this->applyTextSearch($query, 'c.client_name', $request->input('client_name'));
            $searchApplied = true;
        }
        
        if ($request->input('applicant_name')) {
            $this->applyTextSearch($query, 'a.name', $request->input('applicant_name'));
            $searchApplied = true;
        }
        
        return $searchApplied;
    }

    /**
     * Normalize search modes to array format
     *
     * @param mixed $modes
     * @return array
     */
    private function normalizeSearchModes($modes): array
    {
        if (empty($modes)) {
            return ['smart'];
        }
        
        if (is_string($modes)) {
            // Handle comma-separated string
            return array_map('trim', explode(',', $modes));
        }
        
        if (is_array($modes)) {
            return array_filter($modes);
        }
        
        return ['smart'];
    }

    /**
     * Apply quick search across multiple fields with relevance scoring
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param string $term
     * @param array $modes Search modes to apply
     */
    private function applyQuickSearch($query, string $term, array $modes = ['smart']): void
    {
        $term = trim($term);
        
        if (empty($term)) {
            return;
        }
        
        // Sanitize the search term
        $sanitizedTerm = $this->sanitizeSearchTerm($term);
        $likeTerm = '%' . $sanitizedTerm . '%';
        
        // Build relevance score expression
        $relevanceScore = $this->buildRelevanceScore($sanitizedTerm, $modes);
        
        $query->where(function ($q) use ($sanitizedTerm, $likeTerm, $modes) {
            $this->applySearchModes($q, $sanitizedTerm, $likeTerm, $modes);
        });
        
        // Add relevance score for ordering
        $query->addSelect(DB::raw($relevanceScore . ' as relevance_score'));
    }

    /**
     * Apply search conditions based on selected modes
     *
     * @param \Illuminate\Database\Query\Builder $q
     * @param string $sanitizedTerm
     * @param string $likeTerm
     * @param array $modes
     */
    private function applySearchModes($q, string $sanitizedTerm, string $likeTerm, array $modes): void
    {
        // If 'smart' is selected, apply all modes
        if (in_array('smart', $modes)) {
            $modes = ['exact', 'partial', 'phonetic'];
        }

        // Exact matches
        if (in_array('exact', $modes)) {
            $q->where('t.trademark_name', '=', $sanitizedTerm)
              ->orWhere('t.aiptref', '=', $sanitizedTerm)
              ->orWhere('t.clientref', '=', $sanitizedTerm)
              ->orWhere('t.register_no', '=', $sanitizedTerm)
              ->orWhere('t.filing_no', '=', $sanitizedTerm)
              ->orWhere('c.client_name', '=', $sanitizedTerm)
              ->orWhere('a.name', '=', $sanitizedTerm);
        }

        // Partial matches (LIKE)
        if (in_array('partial', $modes)) {
            $q->orWhere('t.trademark_name', 'LIKE', $likeTerm)
              ->orWhere('t.aiptref', 'LIKE', $likeTerm)
              ->orWhere('t.clientref', 'LIKE', $likeTerm)
              ->orWhere('t.register_no', 'LIKE', $likeTerm)
              ->orWhere('t.filing_no', 'LIKE', $likeTerm)
              ->orWhere('c.client_name', 'LIKE', $likeTerm)
              ->orWhere('a.name', 'LIKE', $likeTerm)
              ->orWhere('co.country_name', 'LIKE', $likeTerm)
              ->orWhere('ass.associate_name', 'LIKE', $likeTerm);
        }

        // Starts with matches
        if (in_array('starts_with', $modes)) {
            $startsWithTerm = $sanitizedTerm . '%';
            $q->orWhere('t.trademark_name', 'LIKE', $startsWithTerm)
              ->orWhere('t.aiptref', 'LIKE', $startsWithTerm)
              ->orWhere('c.client_name', 'LIKE', $startsWithTerm)
              ->orWhere('a.name', 'LIKE', $startsWithTerm);
        }

        // Ends with matches
        if (in_array('ends_with', $modes)) {
            $endsWithTerm = '%' . $sanitizedTerm;
            $q->orWhere('t.trademark_name', 'LIKE', $endsWithTerm)
              ->orWhere('c.client_name', 'LIKE', $endsWithTerm)
              ->orWhere('a.name', 'LIKE', $endsWithTerm);
        }

        // Phonetic matching (SOUNDEX)
        if (in_array('phonetic', $modes)) {
            $q->orWhereRaw('SOUNDEX(t.trademark_name) = SOUNDEX(?)', [$sanitizedTerm])
              ->orWhereRaw('SOUNDEX(c.client_name) = SOUNDEX(?)', [$sanitizedTerm])
              ->orWhereRaw('SOUNDEX(a.name) = SOUNDEX(?)', [$sanitizedTerm])
              // Partial SOUNDEX for similar sounding names
              ->orWhereRaw('SOUNDEX(t.trademark_name) LIKE CONCAT(LEFT(SOUNDEX(?), 3), "%")', [$sanitizedTerm]);
        }
    }

    /**
     * Apply trademark name search with multiple matching strategies
     * Supports multiple modes simultaneously
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param string $term
     * @param array $modes Array of modes (exact|partial|phonetic|smart|starts_with|ends_with)
     */
    private function applyTrademarkNameSearch($query, string $term, array $modes = ['smart']): void
    {
        $term = trim($term);
        $sanitizedTerm = $this->sanitizeSearchTerm($term);
        
        // If 'smart' is in modes, replace with all individual modes
        if (in_array('smart', $modes)) {
            $modes = array_unique(array_merge($modes, ['exact', 'partial', 'phonetic']));
            $modes = array_diff($modes, ['smart']); // Remove 'smart' itself
        }
        
        $query->where(function ($q) use ($sanitizedTerm, $modes) {
            $isFirst = true;
            
            foreach ($modes as $mode) {
                switch ($mode) {
                    case 'exact':
                        if ($isFirst) {
                            $q->where('t.trademark_name', '=', $sanitizedTerm);
                            $isFirst = false;
                        } else {
                            $q->orWhere('t.trademark_name', '=', $sanitizedTerm);
                        }
                        break;
                        
                    case 'partial':
                        $likeTerm = '%' . $sanitizedTerm . '%';
                        if ($isFirst) {
                            $q->where('t.trademark_name', 'LIKE', $likeTerm);
                            $isFirst = false;
                        } else {
                            $q->orWhere('t.trademark_name', 'LIKE', $likeTerm);
                        }
                        break;
                        
                    case 'starts_with':
                        $startsWithTerm = $sanitizedTerm . '%';
                        if ($isFirst) {
                            $q->where('t.trademark_name', 'LIKE', $startsWithTerm);
                            $isFirst = false;
                        } else {
                            $q->orWhere('t.trademark_name', 'LIKE', $startsWithTerm);
                        }
                        break;
                        
                    case 'ends_with':
                        $endsWithTerm = '%' . $sanitizedTerm;
                        if ($isFirst) {
                            $q->where('t.trademark_name', 'LIKE', $endsWithTerm);
                            $isFirst = false;
                        } else {
                            $q->orWhere('t.trademark_name', 'LIKE', $endsWithTerm);
                        }
                        break;
                        
                    case 'phonetic':
                        if ($isFirst) {
                            $q->where(function ($subQ) use ($sanitizedTerm) {
                                $subQ->whereRaw('SOUNDEX(t.trademark_name) = SOUNDEX(?)', [$sanitizedTerm])
                                     ->orWhereRaw('SOUNDEX(t.trademark_name) LIKE CONCAT(LEFT(SOUNDEX(?), 3), "%")', [$sanitizedTerm]);
                            });
                            $isFirst = false;
                        } else {
                            $q->orWhereRaw('SOUNDEX(t.trademark_name) = SOUNDEX(?)', [$sanitizedTerm])
                              ->orWhereRaw('SOUNDEX(t.trademark_name) LIKE CONCAT(LEFT(SOUNDEX(?), 3), "%")', [$sanitizedTerm]);
                        }
                        break;
                }
            }
        });
    }

    /**
     * Apply exact or partial match search for identifier fields
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param string $field
     * @param string $value
     */
    private function applyExactOrPartialSearch($query, string $field, string $value): void
    {
        $value = trim($value);
        $sanitizedValue = $this->sanitizeSearchTerm($value);
        
        $query->where(function ($q) use ($field, $sanitizedValue) {
            $q->where($field, '=', $sanitizedValue)
              ->orWhere($field, 'LIKE', '%' . $sanitizedValue . '%');
        });
    }

    /**
     * Apply text search with phonetic matching
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param string $field
     * @param string $value
     */
    private function applyTextSearch($query, string $field, string $value): void
    {
        $value = trim($value);
        $sanitizedValue = $this->sanitizeSearchTerm($value);
        $likeTerm = '%' . $sanitizedValue . '%';
        
        $query->where(function ($q) use ($field, $sanitizedValue, $likeTerm) {
            $q->where($field, 'LIKE', $likeTerm)
              ->orWhereRaw("SOUNDEX({$field}) = SOUNDEX(?)", [$sanitizedValue]);
        });
    }

    /**
     * Apply filters to the query
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param Request $request
     * @return array Applied filters
     */
    private function applyFilters($query, Request $request): array
    {
        $appliedFilters = [];
        
        // Country filter
        if ($countryId = $request->input('country_id')) {
            if (is_array($countryId)) {
                $query->whereIn('t.country_id', $countryId);
            } else {
                $query->where('t.country_id', $countryId);
            }
            $appliedFilters['country_id'] = $countryId;
        }
        
        // Class filter (Nice classification)
        if ($class = $request->input('class')) {
            if (is_array($class)) {
                $query->whereIn('t.class', $class);
            } else {
                // Support comma-separated classes
                $classes = array_map('trim', explode(',', $class));
                if (count($classes) > 1) {
                    $query->whereIn('t.class', $classes);
                } else {
                    $query->where('t.class', $class);
                }
            }
            $appliedFilters['class'] = $class;
        }
        
        // Client filter
        if ($clientId = $request->input('client_id')) {
            $query->where('t.client_id', $clientId);
            $appliedFilters['client_id'] = $clientId;
        }
        
        // Applicant filter
        if ($applicantId = $request->input('applicant_id')) {
            $query->where('t.applicant_id', $applicantId);
            $appliedFilters['applicant_id'] = $applicantId;
        }
        
        // Associate filter
        if ($associateId = $request->input('associate_id')) {
            $query->where('t.associate_id', $associateId);
            $appliedFilters['associate_id'] = $associateId;
        }
        
        // Assigned to filter
        if ($assignedTo = $request->input('assigned_to')) {
            $query->where('t.assigned_to', $assignedTo);
            $appliedFilters['assigned_to'] = $assignedTo;
        }
        
        // Ticket type filter
        if ($tktType = $request->input('tkt_type')) {
            $query->where('t.TKT_Type', $tktType);
            $appliedFilters['tkt_type'] = $tktType;
        }
        
        // Procedure filter
        if ($procedureId = $request->input('procedure_id')) {
            $query->where('t.procedure_id', $procedureId);
            $appliedFilters['procedure_id'] = $procedureId;
        }
        
        // Method filter
        if ($methodeId = $request->input('methode_id')) {
            $query->where('t.methode_id', $methodeId);
            $appliedFilters['methode_id'] = $methodeId;
        }
        
        // Has logo filter
        if ($request->has('has_logo')) {
            $hasLogo = filter_var($request->input('has_logo'), FILTER_VALIDATE_BOOLEAN);
            if ($hasLogo) {
                $query->whereNotNull('t.img_paths')->where('t.img_paths', '!=', '');
            } else {
                $query->where(function ($q) {
                    $q->whereNull('t.img_paths')->orWhere('t.img_paths', '=', '');
                });
            }
            $appliedFilters['has_logo'] = $hasLogo;
        }
        
        // Linked to case filter
        if ($request->has('linked_to_case')) {
            $linkedToCase = filter_var($request->input('linked_to_case'), FILTER_VALIDATE_BOOLEAN);
            if ($linkedToCase) {
                $query->whereNotNull('lci.case_id');
            } else {
                $query->whereNull('lci.case_id');
            }
            $appliedFilters['linked_to_case'] = $linkedToCase;
        }
        
        // Date range filters
        if ($filingDateFrom = $request->input('filing_date_from')) {
            $query->where('t.filing_date', '>=', $filingDateFrom);
            $appliedFilters['filing_date_from'] = $filingDateFrom;
        }
        
        if ($filingDateTo = $request->input('filing_date_to')) {
            $query->where('t.filing_date', '<=', $filingDateTo);
            $appliedFilters['filing_date_to'] = $filingDateTo;
        }
        
        if ($createdFrom = $request->input('created_from')) {
            $query->where('t.created_at', '>=', $createdFrom);
            $appliedFilters['created_from'] = $createdFrom;
        }
        
        if ($createdTo = $request->input('created_to')) {
            $query->where('t.created_at', '<=', $createdTo . ' 23:59:59');
            $appliedFilters['created_to'] = $createdTo;
        }
        
        return $appliedFilters;
    }

    /**
     * Apply sorting to the query
     *
     * @param \Illuminate\Database\Query\Builder $query
     * @param Request $request
     */
    private function applySorting($query, Request $request): void
    {
        $sortField = $request->input('sort_by', 'relevance');
        $sortDirection = strtolower($request->input('sort_dir', 'desc')) === 'asc' ? 'ASC' : 'DESC';
        
        // Valid sort fields mapping
        $sortMapping = [
            'trademark_name' => 't.trademark_name',
            'aiptref' => 't.aiptref',
            'class' => 't.class',
            'country' => 'co.country_name',
            'client' => 'c.client_name',
            'applicant' => 'a.name',
            'filing_date' => 't.filing_date',
            'created_at' => 't.created_at',
            'updated_at' => 't.updated_at',
        ];
        
        if ($sortField === 'relevance' && $request->has('q')) {
            // If searching, order by relevance score first
            $query->orderByRaw('relevance_score DESC');
        }
        
        if (isset($sortMapping[$sortField])) {
            $query->orderBy($sortMapping[$sortField], $sortDirection);
        } else {
            // Default sorting
            $query->orderBy('t.trademark_name', 'ASC');
        }
        
        // Secondary sort by ID for consistent pagination
        $query->orderBy('t.id', 'DESC');
    }

    /**
     * Build relevance score SQL expression based on active modes
     *
     * @param string $term
     * @param array $modes Active search modes
     * @return string SQL expression
     */
    private function buildRelevanceScore(string $term, array $modes = ['smart']): string
    {
        $escapedTerm = addslashes($term);
        $likeTerm = '%' . $escapedTerm . '%';
        $startsWithTerm = $escapedTerm . '%';
        
        // If smart mode, include all scoring
        $includeAll = in_array('smart', $modes);
        $includeExact = $includeAll || in_array('exact', $modes);
        $includePartial = $includeAll || in_array('partial', $modes);
        $includePhonetic = $includeAll || in_array('phonetic', $modes);
        $includeStartsWith = in_array('starts_with', $modes);
        $includeEndsWith = in_array('ends_with', $modes);
        
        $scoreParts = [];
        
        // Exact match scores (highest)
        if ($includeExact) {
            $scoreParts[] = "CASE WHEN t.trademark_name = '{$escapedTerm}' THEN 100 ELSE 0 END";
            $scoreParts[] = "CASE WHEN t.aiptref = '{$escapedTerm}' THEN 90 ELSE 0 END";
            $scoreParts[] = "CASE WHEN t.register_no = '{$escapedTerm}' THEN 80 ELSE 0 END";
            $scoreParts[] = "CASE WHEN t.filing_no = '{$escapedTerm}' THEN 70 ELSE 0 END";
            $scoreParts[] = "CASE WHEN t.clientref = '{$escapedTerm}' THEN 60 ELSE 0 END";
            $scoreParts[] = "CASE WHEN c.client_name = '{$escapedTerm}' THEN 55 ELSE 0 END";
            $scoreParts[] = "CASE WHEN a.name = '{$escapedTerm}' THEN 55 ELSE 0 END";
        }
        
        // Partial match scores
        if ($includePartial) {
            $scoreParts[] = "CASE WHEN t.trademark_name LIKE '{$likeTerm}' THEN 50 ELSE 0 END";
            $scoreParts[] = "CASE WHEN c.client_name LIKE '{$likeTerm}' THEN 40 ELSE 0 END";
            $scoreParts[] = "CASE WHEN a.name LIKE '{$likeTerm}' THEN 35 ELSE 0 END";
        }
        
        // Starts with scores
        if ($includeStartsWith) {
            $scoreParts[] = "CASE WHEN t.trademark_name LIKE '{$startsWithTerm}' THEN 65 ELSE 0 END";
            $scoreParts[] = "CASE WHEN c.client_name LIKE '{$startsWithTerm}' THEN 45 ELSE 0 END";
        }
        
        // Ends with scores
        if ($includeEndsWith) {
            $endsWithTerm = '%' . $escapedTerm;
            $scoreParts[] = "CASE WHEN t.trademark_name LIKE '{$endsWithTerm}' THEN 45 ELSE 0 END";
        }
        
        // Phonetic match scores
        if ($includePhonetic) {
            $scoreParts[] = "CASE WHEN SOUNDEX(t.trademark_name) = SOUNDEX('{$escapedTerm}') THEN 30 ELSE 0 END";
            $scoreParts[] = "CASE WHEN SOUNDEX(c.client_name) = SOUNDEX('{$escapedTerm}') THEN 20 ELSE 0 END";
            $scoreParts[] = "CASE WHEN SOUNDEX(a.name) = SOUNDEX('{$escapedTerm}') THEN 15 ELSE 0 END";
        }
        
        // Ensure we have at least one score component
        if (empty($scoreParts)) {
            return "0";
        }
        
        return "(" . implode(" + ", $scoreParts) . ")";
    }

    /**
     * Get available filter options (cached)
     *
     * @return array
     */
    public function getAvailableFilters(): array
    {
        return Cache::remember('tmw_search_filters', self::CACHE_TTL, function () {
            return [
                'countries' => DB::table('countries')
                    ->select('id', 'country_name', 'code')
                    ->orderBy('country_name')
                    ->get()
                    ->toArray(),
                    
                'classes' => $this->getNiceClasses(),
                
                'clients' => DB::table('clients')
                    ->whereNull('deleted_at')
                    ->select('id', 'client_name')
                    ->orderBy('client_name')
                    ->limit(500)
                    ->get()
                    ->toArray(),
                    
                'applicants' => DB::table('applicants')
                    ->whereNull('deleted_at')
                    ->select('id', 'name')
                    ->orderBy('name')
                    ->limit(500)
                    ->get()
                    ->toArray(),
                    
                'associates' => DB::table('associates')
                    ->whereNull('deleted_at')
                    ->select('id', 'associate_name')
                    ->orderBy('associate_name')
                    ->get()
                    ->toArray(),
                    
                'procedures' => DB::table('procedures')
                    ->select('id', 'procedure_name')
                    ->orderBy('procedure_name')
                    ->get()
                    ->toArray(),
                    
                'methods' => DB::table('methodes')
                    ->select('id', '_methode_name')
                    ->orderBy('_methode_name')
                    ->get()
                    ->toArray(),
                    
                'ticket_types' => DB::table('trade_mark_tickets')
                    ->whereNull('deleted_at')
                    ->select('TKT_Type')
                    ->distinct()
                    ->whereNotNull('TKT_Type')
                    ->pluck('TKT_Type')
                    ->toArray(),
            ];
        });
    }

    /**
     * Get Nice classification list
     *
     * @return array
     */
    private function getNiceClasses(): array
    {
        $classes = [];
        for ($i = 1; $i <= 45; $i++) {
            $classes[] = [
                'value' => $i,
                'label' => 'Class ' . $i,
                'description' => $this->getNiceClassDescription($i),
            ];
        }
        return $classes;
    }

    /**
     * Get Nice class description
     *
     * @param int $classNumber
     * @return string
     */
    private function getNiceClassDescription(int $classNumber): string
    {
        $descriptions = [
            1 => 'Chemicals',
            2 => 'Paints',
            3 => 'Cosmetics & Cleaning',
            4 => 'Lubricants & Fuels',
            5 => 'Pharmaceuticals',
            6 => 'Metal Goods',
            7 => 'Machinery',
            8 => 'Hand Tools',
            9 => 'Computers & Electronics',
            10 => 'Medical Apparatus',
            11 => 'Environmental Control',
            12 => 'Vehicles',
            13 => 'Firearms',
            14 => 'Jewelry',
            15 => 'Musical Instruments',
            16 => 'Paper Goods & Printed Matter',
            17 => 'Rubber Goods',
            18 => 'Leather Goods',
            19 => 'Non-metallic Building Materials',
            20 => 'Furniture & Articles not in other Classes',
            21 => 'Housewares & Glass',
            22 => 'Cordage & Fibers',
            23 => 'Yarns & Threads',
            24 => 'Fabrics',
            25 => 'Clothing',
            26 => 'Fancy Goods',
            27 => 'Floor Coverings',
            28 => 'Toys & Sporting Goods',
            29 => 'Meats & Processed Foods',
            30 => 'Staple Foods',
            31 => 'Natural Agricultural Products',
            32 => 'Light Beverages',
            33 => 'Wine & Spirits',
            34 => 'Smokers Articles',
            35 => 'Advertising & Business',
            36 => 'Insurance & Financial',
            37 => 'Building Construction & Repair',
            38 => 'Telecommunications',
            39 => 'Transportation & Storage',
            40 => 'Treatment of Materials',
            41 => 'Education & Entertainment',
            42 => 'Computer & Scientific',
            43 => 'Hotels & Restaurants',
            44 => 'Medical & Veterinary',
            45 => 'Legal & Security',
        ];
        
        return $descriptions[$classNumber] ?? '';
    }

    /**
     * Sanitize search term to prevent SQL injection
     *
     * @param string $term
     * @return string
     */
    private function sanitizeSearchTerm(string $term): string
    {
        // Remove potentially harmful characters but keep useful search characters
        $term = preg_replace('/[^\p{L}\p{N}\s\-\_\.\&\'\,]/u', '', $term);
        
        // Collapse multiple spaces
        $term = preg_replace('/\s+/', ' ', $term);
        
        return trim($term);
    }

    /**
     * Get per page value with validation
     *
     * @param Request $request
     * @return int
     */
    private function getPerPage(Request $request): int
    {
        $perPage = (int) $request->input('per_page', self::DEFAULT_PER_PAGE);
        $allowedValues = [10, 25, 50, 100];
        
        return in_array($perPage, $allowedValues) ? $perPage : self::DEFAULT_PER_PAGE;
    }

    /**
     * Get search suggestions based on partial input
     *
     * @param string $term
     * @param int $limit
     * @return array
     */
    public function getSuggestions(string $term, int $limit = 10): array
    {
        $term = $this->sanitizeSearchTerm($term);
        
        if (strlen($term) < 2) {
            return [];
        }
        
        $cacheKey = 'tmw_suggestions_' . md5($term);
        
        return Cache::remember($cacheKey, 60, function () use ($term, $limit) {
            $suggestions = [];
            
            // Trademark name suggestions
            $trademarkNames = DB::table('trade_mark_tickets')
                ->whereNull('deleted_at')
                ->where('trademark_name', 'LIKE', $term . '%')
                ->select('trademark_name as value', DB::raw("'trademark' as type"))
                ->distinct()
                ->limit($limit)
                ->get();
            
            // Client name suggestions
            $clientNames = DB::table('clients')
                ->whereNull('deleted_at')
                ->where('client_name', 'LIKE', $term . '%')
                ->select('client_name as value', DB::raw("'client' as type"))
                ->distinct()
                ->limit($limit)
                ->get();
            
            // Reference suggestions
            $references = DB::table('trade_mark_tickets')
                ->whereNull('deleted_at')
                ->where(function ($q) use ($term) {
                    $q->where('aiptref', 'LIKE', $term . '%')
                      ->orWhere('register_no', 'LIKE', $term . '%');
                })
                ->select('aiptref as value', DB::raw("'reference' as type"))
                ->distinct()
                ->limit($limit)
                ->get();
            
            return array_merge(
                $trademarkNames->toArray(),
                $clientNames->toArray(),
                $references->toArray()
            );
        });
    }

    /**
     * Get search statistics
     *
     * @return array
     */
    public function getSearchStatistics(): array
    {
        return Cache::remember('tmw_search_stats', self::CACHE_TTL, function () {
            return [
                'total_trademarks' => DB::table('trade_mark_tickets')->whereNull('deleted_at')->count(),
                'total_with_logo' => DB::table('trade_mark_tickets')->whereNull('deleted_at')->whereNotNull('img_paths')->where('img_paths', '!=', '')->count(),
                'total_linked_to_cases' => DB::table('li_cases_ids')->where('type', 2)->distinct('id_tkt')->count('id_tkt'),
                'countries_count' => DB::table('trade_mark_tickets')->whereNull('deleted_at')->distinct('country_id')->count('country_id'),
                'classes_distribution' => DB::table('trade_mark_tickets')
                    ->whereNull('deleted_at')
                    ->select('class', DB::raw('COUNT(*) as count'))
                    ->groupBy('class')
                    ->orderBy('count', 'desc')
                    ->limit(10)
                    ->get()
                    ->toArray(),
            ];
        });
    }

    /**
     * Clear search cache
     *
     * @return void
     */
    public function clearCache(): void
    {
        Cache::forget('tmw_search_filters');
        Cache::forget('tmw_search_stats');
    }
}
