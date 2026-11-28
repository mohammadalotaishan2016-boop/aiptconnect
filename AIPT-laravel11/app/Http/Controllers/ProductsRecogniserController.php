<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\ProductSimilarityService;
use App\Http\Requests\ExcelSearchRequest;
use App\Http\Requests\WordSearchRequest;
use App\Models\ProductsRecogniser;

class ProductsRecogniserController extends Controller
{
    /**
     * @var ProductSimilarityService
     */
    protected $similarityService;

    /**
     * Constructor
     */
    public function __construct(ProductSimilarityService $similarityService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:recogniser-use', ['only' => ['index', 'debugSearch', 'apiWordSearch', 'getStatistics', 'excelUploadForm', 'processExcelSearch', 'import', 'importView', 'wordSearchForm', 'processWordSearch']]);

        $this->middleware('auth');
        $this->similarityService = $similarityService;
    }

    /**
     * Show the main dashboard with options
     */
    public function index()
    {
        $countries = DB::table('countries')->orderBy('country_name')->get();
        return view('recogniser.dashboard', compact('countries'));
    }

    /**
     * Show Excel upload form
     */
    public function excelUploadForm()
    {
        $countries = DB::table('countries')->orderBy('country_name')->get();
        return view('recogniser.excel-upload', compact('countries'));
    }

    /**
     * Show single word search form
     */
    public function wordSearchForm()
    {
        $countries = DB::table('countries')->orderBy('country_name')->get();
        return view('recogniser.word-search', compact('countries'));
    }

    /**
     * Process Excel file search
     */
    public function processExcelSearch(ExcelSearchRequest $request)
    {
        try {
            $file = $request->file('file');
            $rows = Excel::toArray(null, $file);
            
            // Validate that file has data
            if (empty($rows) || empty($rows[0])) {
                return back()->with('error', 'The uploaded file is empty or invalid.');
            }

            // Extract rows based on user selection
            $startRow = $request->from_row - 1; // Convert to 0-based index
            $endRow = $request->to_row - 1;
            $selectedRows = array_slice($rows[0], $startRow, $endRow - $startRow + 1);

            // Validate selected rows
            if (empty($selectedRows)) {
                return back()->with('error', 'No data found in the specified row range.');
            }

            // Process search
            $searchModes = $request->search_modes ?? ['exact', 'fuzzy'];
            $results = $this->similarityService->processExcelFile(
                $selectedRows,
                $request->country,
                $request->class,
                $searchModes
            );

            // Group results by row number
            $groupedResults = $this->groupResultsByRow($results);

            // Calculate total individual product matches
            $totalProductMatches = 0;
            foreach ($results as $result) {
                $totalProductMatches += $result['result_count'];
            }

            // Log activity
            Log::info('Excel search processed', [
                'user_id' => auth()->id(),
                'country_id' => $request->country,
                'rows_processed' => count($selectedRows),
                'results_found' => count($results),
                'total_product_matches' => $totalProductMatches,
            ]);

            return view('recogniser.results', [
                'results' => $groupedResults,
                'searchMode' => 'excel',
                'searchModes' => $searchModes,
                'totalResults' => $totalProductMatches,
            ]);

        } catch (\Exception $e) {
            Log::error('Excel search failed: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->with('error', 'An error occurred while processing your file. Please try again.')
                ->withInput();
        }
    }

    /**
     * Process single word search
     */
    public function processWordSearch(WordSearchRequest $request)
    {
        try {
            $searchModes = $request->search_modes ?? ['exact', 'fuzzy'];
            
            $results = $this->similarityService->findSimilarProducts(
                $request->search_term,
                $request->language,
                $request->country,
                $request->class,
                $request->product_number,
                $searchModes
            );

            // Apply limit
            $results = array_slice($results, 0, $request->limit ?? 50);

            // Log activity
            Log::info('Word search processed', [
                'user_id' => auth()->id(),
                'search_term' => $request->search_term,
                'language' => $request->language,
                'country_id' => $request->country,
                'results_found' => count($results),
            ]);

            return view('recogniser.results', [
                'results' => $results,
                'searchMode' => 'word',
                'searchTerm' => $request->search_term,
                'language' => $request->language,
                'searchModes' => $searchModes,
                'totalResults' => count($results),
            ]);

        } catch (\Exception $e) {
            Log::error('Word search failed: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()
                ->with('error', 'An error occurred while searching. Please try again.')
                ->withInput();
        }
    }

    /**
     * API endpoint for word search
     */
    public function apiWordSearch(WordSearchRequest $request)
    {
        try {
            $searchModes = $request->search_modes ?? ['exact', 'fuzzy'];
            
            $results = $this->similarityService->findSimilarProducts(
                $request->search_term,
                $request->language,
                $request->country,
                $request->class,
                $request->product_number,
                $searchModes
            );

            // Apply limit
            $results = array_slice($results, 0, $request->limit ?? 50);

            return response()->json([
                'success' => true,
                'data' => $results,
                'total' => count($results),
                'search_term' => $request->search_term,
                'language' => $request->language,
                'search_modes' => $searchModes,
            ]);

        } catch (\Exception $e) {
            Log::error('API word search failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while searching.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Debug search functionality
     */
    public function debugSearch(Request $request)
    {
        try {
            $searchTerm = $request->get('term', 'Abrading instruments');
            $countryId = $request->get('country', 1);
            
            $debug = $this->similarityService->debugSearch($searchTerm, $countryId);
            
            return response()->json([
                'success' => true,
                'debug' => $debug,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Debug failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get search statistics
     */
    public function getStatistics()
    {
        try {
            $stats = [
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

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to load statistics.',
            ], 500);
        }
    }

    /**
     * Group results by row number
     */
    private function groupResultsByRow(array $results): array
    {
        $grouped = [];
        
        foreach ($results as $result) {
            $rowNumber = $result['row_number'] ?? 1;
            if (!isset($grouped[$rowNumber])) {
                $grouped[$rowNumber] = [];
            }
            
            // Flatten the results - add each individual product match
            if (isset($result['results']) && is_array($result['results'])) {
                foreach ($result['results'] as $product) {
                    $grouped[$rowNumber][] = $product;
                }
            }
        }

        return $grouped;
    }

    /**
     * Legacy method for backward compatibility
     * @deprecated Use excelUploadForm() instead
     */
    public function importView(Request $request)
    {
        return $this->excelUploadForm();
    }

    /**
     * Legacy method for backward compatibility
     * @deprecated Use processExcelSearch() instead
     */
    public function import(Request $request)
    {
        // Convert old format to new format
        $request->merge([
            'file' => $request->file('image'),
            'from_row' => $request->froml,
            'to_row' => $request->tol,
        ]);

        return $this->processExcelSearch(new ExcelSearchRequest($request->all()));
    }
}
