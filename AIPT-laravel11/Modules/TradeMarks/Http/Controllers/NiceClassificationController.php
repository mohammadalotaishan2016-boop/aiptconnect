<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\TradeMarks\Services\NiceClassificationWorkflowService;

/**
 * Nice Classification Controller
 * 
 * Handles Nice Classification browsing, search, and statistics
 * SUPPORTS COUNTRY-SPECIFIC VERSIONS
 */
class NiceClassificationController extends Controller
{
    /**
     * Display Nice Classification browser
     */
    public function __construct(private NiceClassificationWorkflowService $classificationService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:nice-classification-view', ['only' => ['index', 'bulkSearch', 'search', 'searchProducts', 'show']]);

        $this->middleware('auth');
     }
    public function index(Request $request)
    {
        // Get country and language from request or session
        $countryId = $request->input('country_id', session('nice_country_id'));
        $language = $request->input('language', session('nice_language', 'en'));
        
        // Save to session
        session(['nice_country_id' => $countryId, 'nice_language' => $language]);
        
        $classes = $this->classificationService->getAllClasses($countryId, $language);
        $statistics = $this->classificationService->getStatistics($countryId, $language);
        $availableCountries = $this->classificationService->getAvailableCountries();
        $availableLanguages = $this->classificationService->getAvailableLanguages($countryId);
        
        // Get product count per class from database
        $productCounts = $this->classificationService->getProductCounts();
        
        return view('trademarks::nice-classification.index', compact(
            'classes', 
            'statistics', 
            'productCounts',
            'availableCountries',
            'availableLanguages',
            'countryId',
            'language'
        ));
    }

    /**
     * Show specific class details
     */
    public function show(Request $request, $classNumber)
    {
        // Get country and language from request or session
        $countryId = $request->input('country_id', session('nice_country_id'));
        $language = $request->input('language', session('nice_language', 'en'));
        
        $class = $this->classificationService->getClass($classNumber, $countryId, $language);
        
        if (!$class) {
            return redirect()->route('nice-classification.index')
                ->with('error', 'Class not found');
        }
        
        $availableCountries = $this->classificationService->getAvailableCountries();
        $availableLanguages = $this->classificationService->getAvailableLanguages($countryId);
        
        // Get products in this class
        $products = $this->classificationService->getProductsForClass($classNumber);
        $productCount = $products->count();
        
        return view('trademarks::nice-classification.show', compact(
            'class', 
            'products', 
            'productCount',
            'availableCountries',
            'availableLanguages',
            'countryId',
            'language'
        ));
    }

    /**
     * Search classes
     */
    public function search(Request $request)
    {
        // Get country and language from request or session
        $countryId = $request->input('country_id', session('nice_country_id'));
        $language = $request->input('language', session('nice_language', 'en'));
        
        $keyword = $request->input('keyword');
        $results = [];
        $matchingProducts = [];
        
        // Only search if keyword is provided
        if ($keyword) {
            $results = $this->classificationService->searchClasses($keyword, $countryId, $language);
            
            // Get matching products from database WITH country information
            $matchingProducts = $this->classificationService->getMatchingProducts($keyword, $countryId, $language);
        }
        
        $availableCountries = $this->classificationService->getAvailableCountries();
        $availableLanguages = $this->classificationService->getAvailableLanguages($countryId);
        
        return view('trademarks::nice-classification.search', compact(
            'results', 
            'keyword',
            'matchingProducts',
            'availableCountries',
            'availableLanguages',
            'countryId',
            'language'
        ));
    }
    
    /**
     * API: Get all classes
     */
    public function apiGetAll(Request $request)
    {
        $countryId = $request->input('country_id');
        $language = $request->input('language', 'en');
        
        return response()->json([
            'success' => true,
            'data' => $this->classificationService->getAllClasses($countryId, $language),
            'statistics' => $this->classificationService->getStatistics($countryId, $language),
            'available_countries' => $this->classificationService->getAvailableCountries(),
        ]);
    }

    /**
     * API: Get specific class
     */
    public function apiGetClass(Request $request, $classNumber)
    {
        $countryId = $request->input('country_id');
        $language = $request->input('language', 'en');
        
        $class = $this->classificationService->getClass($classNumber, $countryId, $language);
        
        if (!$class) {
            return response()->json([
                'success' => false,
                'message' => 'Class not found'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $class
        ]);
    }

    /**
     * API: Search classes
     */
    public function apiSearch(Request $request)
    {
        $countryId = $request->input('country_id');
        $language = $request->input('language', 'en');
        $keyword = $request->input('keyword');
        
        // Validate keyword is provided
        if (!$keyword) {
            return response()->json([
                'success' => false,
                'message' => 'Keyword is required',
                'results' => []
            ], 400);
        }
        
        $results = $this->classificationService->searchClasses($keyword, $countryId, $language);
        
        return response()->json([
            'success' => true,
            'keyword' => $keyword,
            'country_id' => $countryId,
            'language' => $language,
            'count' => count($results),
            'data' => $results
        ]);
    }

    /**
     * API: Suggest class for product
     */
    public function apiSuggest(Request $request)
    {
        $countryId = $request->input('country_id');
        $language = $request->input('language', 'en');
        $productName = $request->input('product_name');
        
        $suggestions = $this->classificationService->suggestClassForProduct($productName, $countryId, $language);
        
        return response()->json([
            'success' => true,
            'product_name' => $productName,
            'country_id' => $countryId,
            'language' => $language,
            'suggestions' => $suggestions
        ]);
    }

    /**
     * Process bulk product search from Excel
     */
    public function bulkSearch(Request $request)
    {
        // Validate file upload
        $validator = $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls|max:10240', // 10MB max
        ]);

        try {
            $file = $request->file('excel_file');
            $countryId = $request->input('country_id');
            $language = $request->input('language', 'en');
            
            // Log bulk search attempt
            \Log::info('Nice Classification Bulk Search initiated', [
                'user_id' => auth()->id(),
                'filename' => $file->getClientOriginalName(),
                'filesize' => $file->getSize(),
                'country_id' => $countryId,
                'language' => $language,
            ]);
            
            // Additional security: Check file size
            if ($file->getSize() > 10485760) { // 10MB in bytes
                \Log::warning('File size exceeds limit', [
                    'filename' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                ]);
                return redirect()->back()->with('error', 'File size exceeds 10MB limit.');
            }
            
            // Save uploaded file temporarily
            $path = $file->store('temp');
            $fullPath = storage_path('app/' . $path);
            
            // Process the Excel file
            $startTime = microtime(true);
            $results = $this->classificationService->processBulkSearch($fullPath, $countryId, $language);
            $processingTime = round((microtime(true) - $startTime) * 1000, 2); // in milliseconds
            
            // Delete temporary file
            \Storage::delete($path);
            
            if (!$results['success']) {
                \Log::error('Bulk search processing failed', [
                    'error' => $results['error'] ?? 'Unknown error',
                    'filename' => $file->getClientOriginalName(),
                ]);
                return redirect()->back()->with('error', $results['error']);
            }
            
            // Log successful processing
            \Log::info('Bulk search completed successfully', [
                'user_id' => auth()->id(),
                'filename' => $file->getClientOriginalName(),
                'products_processed' => $results['processed'],
                'processing_time_ms' => $processingTime,
            ]);
            
            $availableCountries = $this->classificationService->getAvailableCountries();
            $availableLanguages = $this->classificationService->getAvailableLanguages($countryId);
            
            return view('trademarks::nice-classification.bulk-results', compact(
                'results',
                'availableCountries',
                'availableLanguages',
                'countryId',
                'language'
            ));
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::warning('Bulk search validation failed', [
                'errors' => $e->errors(),
                'user_id' => auth()->id(),
            ]);
            return redirect()->back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            \Log::error('Bulk search exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
                'file' => $file->getClientOriginalName() ?? 'unknown',
            ]);
            return redirect()->back()->with('error', 'Error processing file. Please try again or contact support.');
        }
    }

    /**
     * Download sample Excel template
     */
    public function downloadTemplate()
    {
        try {
            \Log::info('Nice Classification template download requested', [
                'user_id' => auth()->id(),
            ]);
            
            $spreadsheet = $this->classificationService->createSampleTemplate();
            
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            
            $fileName = 'nice_classification_bulk_search_template.xlsx';
            $tempFile = storage_path('app/temp/' . $fileName);
            
            // Ensure temp directory exists
            if (!file_exists(storage_path('app/temp'))) {
                mkdir(storage_path('app/temp'), 0755, true);
            }
            
            $writer->save($tempFile);
            
            \Log::info('Template download successful', [
                'user_id' => auth()->id(),
                'filename' => $fileName,
            ]);
            
            return response()->download($tempFile, $fileName)->deleteFileAfterSend(true);
            
        } catch (\Exception $e) {
            \Log::error('Template download error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => auth()->id(),
            ]);
            return redirect()->back()->with('error', 'Error creating template. Please try again or contact support.');
        }
    }
}

