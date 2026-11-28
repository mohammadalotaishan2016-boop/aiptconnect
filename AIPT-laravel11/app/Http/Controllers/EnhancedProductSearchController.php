<?php

namespace App\Http\Controllers;

use App\Services\EnhancedProductSearchService;
use App\Services\EnhancedExcelImportService;
use App\Http\Requests\EnhancedSearchRequest;
use App\Http\Requests\EnhancedExcelUploadRequest;
use App\Http\Requests\ConfirmSelectionsRequest;
use App\Models\Country;
use App\Models\ExcelImportBatch;
use App\Models\ProductSearchSelection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EnhancedProductSearchController extends Controller
{
    /**
     * @var EnhancedProductSearchService
     */
    protected $searchService;
    
    /**
     * @var EnhancedExcelImportService
     */
    protected $excelService;
    
    /**
     * Constructor
     */
    public function __construct(
        EnhancedProductSearchService $searchService,
        EnhancedExcelImportService $excelService
    ) {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:recogniser-use', ['only' => ['getBatchStatus', 'searchCountries', 'excelUploadForm', 'uploadExcel', 'confirmSelections', 'exportToWord', 'searchExcelProducts', 'getSelectionHistory', 'searchForm', 'processSearch']]);

        $this->middleware('auth');
        $this->searchService = $searchService;
        $this->excelService = $excelService;
    }
    
    /**
     * Show enhanced search form
     */
    public function searchForm()
    {
        $countries = Country::orderBy('country_name')->get(['id', 'country_name', 'code']);
        
        return view('recogniser.enhanced-search', compact('countries'));
    }
    
    /**
     * Process enhanced search with categorized results
     */
    public function processSearch(EnhancedSearchRequest $request)
    {
        try {
            $results = $this->searchService->searchCategorized(
                $request->search_term,
                $request->language,
                $request->country_id,
                $request->class
            );
            
            // Log activity
            Log::info('Enhanced search completed', [
                'user_id' => auth()->id(),
                'search_term' => $request->search_term,
                'language' => $request->language,
                'results_count' => [
                    'exact' => count($results['results']['exact']),
                    'like' => count($results['results']['like']),
                    'synonym' => count($results['results']['synonym']),
                ],
            ]);
            return view('recogniser.enhanced-results', [
                'searchTerm' => $request->search_term,
                'language' => $request->language,
                'results' => $results['results'],
                'metadata' => $results['metadata'],
            ]);
            
        } catch (\Exception $e) {
            Log::error('Enhanced search failed', [
                'user_id' => auth()->id(),
                'search_term' => $request->search_term,
                'error' => $e->getMessage(),
            ]);
            
            return back()
                ->with('error', 'Search failed: ' . $e->getMessage())
                ->withInput();
        }
    }
    
    /**
     * Show Excel upload form
     */
    public function excelUploadForm()
    {
        $countries = Country::orderBy('country_name')->get(['id', 'country_name', 'code']);
        
        return view('recogniser.enhanced-excel-upload', compact('countries'));
    }
    
    /**
     * Upload and preview Excel file
     */
    public function uploadExcel(EnhancedExcelUploadRequest $request)
    {
        try {
            $options = [
                'has_header_row' => $request->has_header_row ?? false,
                'start_row' => $request->start_row ?? 1,
                'end_row' => $request->end_row,
                'default_country_id' => $request->default_country_id,
                'default_class' => $request->default_class,
            ];
            
            $preview = $this->excelService->parseAndPreview(
                $request->file('file'),
                $options
            );
            
            Log::info('Excel uploaded and previewed', [
                'user_id' => auth()->id(),
                'batch_id' => $preview['batch_id'],
                'total_rows' => count($preview['parsed_rows']),
            ]);
            
            return view('recogniser.excel-preview', [
                'batch_id' => $preview['batch_id'],
                'parsed_rows' => $preview['parsed_rows'],
                'statistics' => $preview['statistics'],
                'column_structure' => $preview['column_structure'],
            ]);
            
        } catch (\Exception $e) {
            Log::error('Excel upload failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);
            
            return back()
                ->with('error', 'Upload failed: ' . $e->getMessage())
                ->withInput();
        }
    }
    
    /**
     * Search products for Excel rows
     */
    public function searchExcelProducts(Request $request, string $batchId)
    {
        try {
            $results = $this->excelService->searchProducts($batchId);
            
            Log::info('Excel products searched', [
                'user_id' => auth()->id(),
                'batch_id' => $batchId,
                'rows_processed' => $results['total_rows'],
            ]);
            
            return view('recogniser.excel-search-results', [
                'batch_id' => $batchId,
                'results' => $results['results'],
            ]);
            
        } catch (\Exception $e) {
            Log::error('Excel product search failed', [
                'user_id' => auth()->id(),
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);
            
            return back()
                ->with('error', 'Search failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Export search results to text file
     */
    public function exportToWord(string $batchId)
    {
        try {
            // Get batch and results
            $results = $this->excelService->searchProducts($batchId);
            $batch = ExcelImportBatch::where('batch_id', $batchId)->firstOrFail();
            
            // Generate text content
            $textContent = $this->generateTextExport($batch, $results['results']);
            
            // Set headers for text download
            $filename = 'Excel_Search_Results_' . $batch->batch_id . '_' . date('YmdHis') . '.txt';
            
            return response($textContent)
                ->header('Content-Type', 'text/plain; charset=UTF-8')
                ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->header('Cache-Control', 'max-age=0');
            
        } catch (\Exception $e) {
            Log::error('Export to text failed', [
                'user_id' => auth()->id(),
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);
            
            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate plain text export
     */
    private function generateTextExport($batch, $results)
    {
        $text = '';
        $text .= "===============================================================================\n";
        $text .= "                    EXCEL SEARCH RESULTS EXPORT                               \n";
        $text .= "===============================================================================\n\n";
        
        // Header Information
        $text .= "BATCH INFORMATION\n";
        $text .= "-------------------------------------------------------------------------------\n";
        $text .= "Batch ID:           " . $batch->batch_id . "\n";
        $text .= "Original Filename:  " . $batch->original_filename . "\n";
        $text .= "Export Date:        " . date('F j, Y, g:i a') . "\n";
        $text .= "User:               " . (auth()->user()->name ?? 'N/A') . "\n";
        $text .= "Total Rows:         " . count($results) . "\n";
        $text .= "\n";
        
        // Summary Statistics
        $totalExact = 0;
        $totalLike = 0;
        $totalSynonym = 0;
        
        foreach ($results as $result) {
            $totalExact += count($result['exact'] ?? []);
            $totalLike += count($result['like'] ?? []);
            $totalSynonym += count($result['synonym'] ?? []);
        }
        
        $text .= "SUMMARY STATISTICS\n";
        $text .= "-------------------------------------------------------------------------------\n";
        $text .= "Exact Matches:      " . $totalExact . "\n";
        $text .= "Like Matches:       " . $totalLike . "\n";
        $text .= "Synonym Matches:    " . $totalSynonym . "\n";
        $text .= "Total Results:      " . ($totalExact + $totalLike + $totalSynonym) . "\n";
        $text .= "\n\n";
        
        // Detailed Results
        $text .= "===============================================================================\n";
        $text .= "                        DETAILED SEARCH RESULTS                               \n";
        $text .= "===============================================================================\n\n";
        
        foreach ($results as $index => $result) {
            $rowNumber = $index + 1;
            
            $text .= "-------------------------------------------------------------------------------\n";
            $text .= "ROW " . $rowNumber . ": " . $result['search_term'] . "\n";
            $text .= "-------------------------------------------------------------------------------\n";
            $text .= "Search Term:  " . $result['search_term'] . "\n";
            $text .= "Language:     " . strtoupper($result['language']) . "\n";
            if (!empty($result['class'])) {
                $text .= "Class:        " . $result['class'] . "\n";
            }
            $text .= "\n";
            
            // Exact Matches
            if (!empty($result['exact'])) {
                $text .= "✓ EXACT MATCHES (" . count($result['exact']) . ")\n";
                $text .= str_repeat("-", 79) . "\n";
                foreach ($result['exact'] as $product) {
                    $text .= "  • Product (EN):  " . ($product['en_name'] ?? 'N/A') . "\n";
                    $text .= "    Product (AR):  " . ($product['ar_name'] ?? 'N/A') . "\n";
                    $text .= "    Class:         " . $product['class'] . "\n";
                    $text .= "    Confidence:    " . $product['confidence'] . "%\n";
                    $text .= "\n";
                }
            }
            
            // Like Matches
            if (!empty($result['like'])) {
                $text .= "≈ LIKE MATCHES (" . count($result['like']) . ")\n";
                $text .= str_repeat("-", 79) . "\n";
                foreach ($result['like'] as $product) {
                    $text .= "  • Product (EN):  " . ($product['en_name'] ?? 'N/A') . "\n";
                    $text .= "    Product (AR):  " . ($product['ar_name'] ?? 'N/A') . "\n";
                    $text .= "    Class:         " . $product['class'] . "\n";
                    $text .= "    Confidence:    " . $product['confidence'] . "%\n";
                    $text .= "\n";
                }
            }
            
            // Synonym Matches
            if (!empty($result['synonym'])) {
                $text .= "💡 SYNONYM MATCHES (" . count($result['synonym']) . ")\n";
                $text .= str_repeat("-", 79) . "\n";
                foreach ($result['synonym'] as $product) {
                    $text .= "  • Product (EN):  " . ($product['en_name'] ?? 'N/A') . "\n";
                    $text .= "    Product (AR):  " . ($product['ar_name'] ?? 'N/A') . "\n";
                    $text .= "    Class:         " . $product['class'] . "\n";
                    $text .= "    Confidence:    " . $product['confidence'] . "%\n";
                    $text .= "\n";
                }
            }
            
            // No matches
            if (empty($result['exact']) && empty($result['like']) && empty($result['synonym'])) {
                $text .= "[!] No matches found for this search term.\n\n";
            }
            
            $text .= "\n";
        }
        
        // Footer
        $text .= "===============================================================================\n";
        $text .= "                            Copyright © AIP&T                                 \n";
        $text .= "                          All rights reserved.                                \n";
        $text .= "                   Generated on " . date('F j, Y, g:i a') . "                 \n";
        $text .= "===============================================================================\n";
        
        return $text;
    }
    
    
    /**
     * Confirm user selections
     */
    public function confirmSelections(ConfirmSelectionsRequest $request, string $batchId)
    {
        try {
            $result = $this->excelService->confirmSelections(
                $batchId,
                $request->selections
            );
            
            Log::info('Selections confirmed', [
                'user_id' => auth()->id(),
                'batch_id' => $batchId,
                'successful' => $result['successful_rows'],
            ]);
            
            return redirect()
                ->route('recogniser.enhanced.search')
                ->with('success', "Successfully saved {$result['successful_rows']} selections!");
            
        } catch (\Exception $e) {
            Log::error('Selection confirmation failed', [
                'user_id' => auth()->id(),
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);
            
            return back()
                ->with('error', 'Confirmation failed: ' . $e->getMessage())
                ->withInput();
        }
    }
    
    /**
     * Get batch status (AJAX)
     */
    public function getBatchStatus(string $batchId)
    {
        try {
            $status = $this->excelService->getBatchStatus($batchId);
            
            return response()->json([
                'success' => true,
                'data' => $status,
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 404);
        }
    }
    
    /**
     * Get user's selection history
     */
    public function getSelectionHistory(Request $request)
    {
        $query = ProductSearchSelection::with(['selectedProduct', 'country'])
            ->where('user_id', auth()->id())
            ->orderBy('created_at', 'desc');
        
        if ($request->search_term) {
            $query->where('search_term', 'LIKE', '%' . $request->search_term . '%');
        }
        
        $selections = $query->paginate(20);
        
        return view('recogniser.selection-history', compact('selections'));
    }
    
    /**
     * Search countries by name (AJAX autocomplete)
     */
    public function searchCountries(Request $request)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }
        
        $countries = Country::where('country_name', 'LIKE', '%' . $query . '%')
            ->orWhere('code', 'LIKE', '%' . $query . '%')
            ->limit(10)
            ->get(['id', 'country_name', 'code']);
        
        return response()->json($countries);
    }
    
    /**
     * API: Enhanced search endpoint
     */
    public function apiSearch(EnhancedSearchRequest $request)
    {
        try {
            $results = $this->searchService->searchCategorized(
                $request->search_term,
                $request->language,
                $request->country_id,
                $request->class
            );
            
            return response()->json([
                'success' => true,
                'data' => $results['results'],
                'metadata' => $results['metadata'],
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}

