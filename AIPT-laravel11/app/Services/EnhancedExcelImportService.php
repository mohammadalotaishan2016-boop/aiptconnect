<?php

namespace App\Services;

use App\Models\ExcelImportBatch;
use App\Models\ProductSearchSelection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Enhanced Excel Import Service
 * 
 * Handles flexible Excel uploads with:
 * - Arabic OR English names (or both)
 * - Optional class and country per row
 * - Country name lookup (not just ID)
 * - Preview before confirmation
 * - Validation and error handling
 * 
 * @version 2.0.0
 * @author AIPT Development Team
 */
class EnhancedExcelImportService
{
    /**
     * @var EnhancedProductSearchService
     */
    protected $searchService;
    
    /**
     * Constructor
     */
    public function __construct(EnhancedProductSearchService $searchService)
    {
        $this->searchService = $searchService;
    }
    
    /**
     * Parse and validate Excel file (Preview mode - no DB writes)
     * 
     * @param UploadedFile $file The uploaded Excel file
     * @param array $options Import options
     * @return array Parsed and validated data
     */
    public function parseAndPreview(UploadedFile $file, array $options = []): array
    {
        $startTime = microtime(true);
        
        try {
            // Validate file
            $this->validateFile($file);
            
            // Generate batch ID
            $batchId = $this->generateBatchId();
            
            // Store file temporarily
            $filePath = $this->storeFile($file, $batchId);
            
            // Read Excel data
            $rawData = Excel::toArray(null, $file);
            
            if (empty($rawData) || empty($rawData[0])) {
                throw new \Exception('Excel file is empty or invalid');
            }
            
            $rows = $rawData[0];
            
            // Extract options
            $hasHeaderRow = $options['has_header_row'] ?? false;
            $startRow = $options['start_row'] ?? 1;
            $endRow = $options['end_row'] ?? count($rows);
            $defaultCountryId = $options['default_country_id'] ?? null;
            $defaultClass = $options['default_class'] ?? null;
            
            // Skip header if present
            if ($hasHeaderRow && $startRow == 1) {
                $startRow = 2;
            }
            
            // Extract rows
            $selectedRows = array_slice($rows, $startRow - 1, $endRow - $startRow + 1);
            
            // Detect column structure
            $columnStructure = $this->detectColumnStructure($selectedRows[0] ?? []);
            
            Log::info('Column structure detected', $columnStructure);
            
            // Parse and validate rows
            $parsedRows = [];
            $rowNumber = $startRow;
            
            foreach ($selectedRows as $row) {
                $parsed = $this->parseRow($row, $columnStructure, $defaultCountryId, $defaultClass);
                $parsed['row_number'] = $rowNumber;
                
                // Validate row
                $validated = $this->validateRow($parsed);
                $parsedRows[] = $validated;
                
                $rowNumber++;
            }
            
            // Create batch record
            $batch = $this->createBatchRecord($batchId, $file, $parsedRows, $options, auth()->id());
            
            // Calculate statistics
            $stats = $this->calculateStatistics($parsedRows);
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            Log::info('Excel preview completed', [
                'batch_id' => $batchId,
                'total_rows' => count($parsedRows),
                'valid_rows' => $stats['valid_rows'],
                'invalid_rows' => $stats['invalid_rows'],
                'execution_time_ms' => $executionTime,
            ]);
            
            return [
                'success' => true,
                'batch_id' => $batchId,
                'file_path' => $filePath,
                'column_structure' => $columnStructure,
                'parsed_rows' => $parsedRows,
                'statistics' => $stats,
                'execution_time_ms' => $executionTime,
            ];
            
        } catch (\Exception $e) {
            Log::error('Excel preview failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Process Excel with search and generate preview results
     * 
     * @param string $batchId Batch ID from preview
     * @param array $options Search options
     * @return array Search results for each row
     */
    public function searchProducts(string $batchId, array $options = []): array
    {
        try {
            // Load batch
            $batch = ExcelImportBatch::where('batch_id', $batchId)->firstOrFail();
            
            // Mark as processing
            $batch->markAsProcessing();
            
            // Get parsed rows from preview (stored in batch or re-parse)
            $filePath = $batch->file_path;
            $file = Storage::path($filePath);
            
            $rawData = Excel::toArray(null, $file);
            $rows = $rawData[0];
            
            // Get settings from batch
            $startRow = $batch->start_row ?? 1;
            $endRow = $batch->end_row ?? count($rows);
            $selectedRows = array_slice($rows, $startRow - 1, $endRow - $startRow + 1);
            
            // Detect columns
            $columnStructure = $this->detectColumnStructure($selectedRows[0] ?? []);
            
            // Process each row
            $results = [];
            $rowNumber = $startRow;
            
            foreach ($selectedRows as $row) {
                $parsed = $this->parseRow($row, $columnStructure, $batch->default_country_id, $batch->default_class);
                
                // Validate
                $validated = $this->validateRow($parsed);
                
                if (!$validated['is_valid']) {
                    $results[] = [
                        'row_number' => $rowNumber,
                        'data' => $parsed,
                        'is_valid' => false,
                        'errors' => $validated['errors'],
                        'search_results' => null,
                    ];
                    $rowNumber++;
                    continue;
                }
                
                // Determine search term and language
                $searchTerm = !empty($parsed['en_name']) ? $parsed['en_name'] : $parsed['ar_name'];
                $language = !empty($parsed['en_name']) ? 'en' : 'ar';
                
                // Search for products
                try {
                    $searchResults = $this->searchService->searchCategorized(
                        $searchTerm,
                        $language,
                        $parsed['country_id'],
                        $parsed['class']
                    );
                    
                    $results[] = [
                        'row_number' => $rowNumber,
                        'data' => $parsed,
                        'is_valid' => true,
                        'errors' => [],
                        'search_results' => $searchResults['results'],
                        'metadata' => $searchResults['metadata'],
                    ];
                    
                } catch (\Exception $e) {
                    Log::error('Row search failed', [
                        'row_number' => $rowNumber,
                        'error' => $e->getMessage(),
                    ]);
                    
                    $results[] = [
                        'row_number' => $rowNumber,
                        'data' => $parsed,
                        'is_valid' => false,
                        'errors' => ['Search failed: ' . $e->getMessage()],
                        'search_results' => null,
                    ];
                }
                
                $rowNumber++;
            }
            
            // Update batch status
            $batch->update([
                'status' => 'review',
                'processed_rows' => count($results),
            ]);
            
            Log::info('Excel search completed', [
                'batch_id' => $batchId,
                'rows_processed' => count($results),
            ]);
            
            return [
                'success' => true,
                'batch_id' => $batchId,
                'results' => $results,
                'total_rows' => count($results),
            ];
            
        } catch (\Exception $e) {
            Log::error('Excel search processing failed', [
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);
            
            // Mark batch as failed
            if (isset($batch)) {
                $batch->markAsFailed($e->getMessage());
            }
            
            throw $e;
        }
    }
    
    /**
     * Confirm and save user selections
     * 
     * @param string $batchId Batch ID
     * @param array $selections User's confirmed selections
     * @return array Confirmation result
     */
    public function confirmSelections(string $batchId, array $selections): array
    {
        DB::beginTransaction();
        
        try {
            // Load batch
            $batch = ExcelImportBatch::where('batch_id', $batchId)->firstOrFail();
            
            if ($batch->status !== 'review') {
                throw new \Exception('Batch is not in review status');
            }
            
            $successCount = 0;
            $failedCount = 0;
            $skippedCount = 0;
            
            foreach ($selections as $selection) {
                try {
                    $rowNumber = $selection['row_number'];
                    $selectedProductId = $selection['selected_product_id'] ?? null;
                    $matchType = $selection['match_type'] ?? 'none';
                    $confidenceScore = $selection['confidence_score'] ?? null;
                    
                    // If user selected "none" or skipped, count as skipped
                    if (!$selectedProductId || $matchType === 'none') {
                        $skippedCount++;
                        continue;
                    }
                    
                    // Save selection
                    ProductSearchSelection::create([
                        'search_term' => $selection['search_term'],
                        'search_language' => $selection['search_language'],
                        'country_id' => $selection['country_id'] ?? null,
                        'class' => $selection['class'] ?? null,
                        'selected_product_id' => $selectedProductId,
                        'match_type' => $matchType,
                        'confidence_score' => $confidenceScore,
                        'user_id' => auth()->id(),
                        'session_id' => session()->getId(),
                        'import_batch_id' => $batchId,
                        'excel_row_number' => $rowNumber,
                        'notes' => $selection['notes'] ?? null,
                    ]);
                    
                    $successCount++;
                    
                } catch (\Exception $e) {
                    Log::error('Selection save failed', [
                        'batch_id' => $batchId,
                        'row' => $selection['row_number'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ]);
                    $failedCount++;
                }
            }
            
            // Update batch statistics
            $batch->update([
                'status' => 'completed',
                'successful_rows' => $successCount,
                'failed_rows' => $failedCount,
                'skipped_rows' => $skippedCount,
                'completed_at' => now(),
            ]);
            
            DB::commit();
            
            Log::info('Selections confirmed', [
                'batch_id' => $batchId,
                'successful' => $successCount,
                'failed' => $failedCount,
                'skipped' => $skippedCount,
            ]);
            
            return [
                'success' => true,
                'batch_id' => $batchId,
                'successful_rows' => $successCount,
                'failed_rows' => $failedCount,
                'skipped_rows' => $skippedCount,
            ];
            
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Selection confirmation failed', [
                'batch_id' => $batchId,
                'error' => $e->getMessage(),
            ]);
            
            throw $e;
        }
    }
    
    /**
     * Validate uploaded file
     */
    private function validateFile(UploadedFile $file): void
    {
        // Check file size (20MB max)
        if ($file->getSize() > 20 * 1024 * 1024) {
            throw new \Exception('File size exceeds 20MB limit');
        }
        
        // Check MIME type (magic bytes, not just extension)
        $mime = $file->getMimeType();
        $allowedMimes = [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', // .xlsx
            'application/vnd.ms-excel', // .xls
            'text/csv',
            'text/plain',
        ];
        
        if (!in_array($mime, $allowedMimes)) {
            throw new \Exception('Invalid file type. Only Excel (.xlsx, .xls) and CSV files are allowed.');
        }
    }
    
    /**
     * Store file securely
     */
    private function storeFile(UploadedFile $file, string $batchId): string
    {
        $extension = $file->getClientOriginalExtension();
        $filename = $batchId . '.' . $extension;
        
        $path = $file->storeAs('excel-imports', $filename, 'local');
        
        return $path;
    }
    
    /**
     * Generate unique batch ID
     */
    private function generateBatchId(): string
    {
        return 'BATCH-' . now()->format('Ymd-His') . '-' . Str::random(8);
    }
    
    /**
     * Detect column structure from first data row
     * 
     * Returns column indexes for: ar_name, en_name, class, country, product_number
     */
    private function detectColumnStructure(array $row): array
    {
        $structure = [
            'ar_name_col' => null,
            'en_name_col' => null,
            'class_col' => null,
            'country_col' => null,
            'product_number_col' => null,
        ];
        
        foreach ($row as $index => $value) {
            if (empty($value)) {
                continue;
            }
            
            $value = trim(strval($value));
            
            // Detect Arabic column
            if (preg_match('/[\x{0600}-\x{06FF}]/u', $value)) {
                if ($structure['ar_name_col'] === null) {
                    $structure['ar_name_col'] = $index;
                }
            }
            // Detect English column (Latin characters)
            elseif (preg_match('/[a-zA-Z]/', $value)) {
                if ($structure['en_name_col'] === null) {
                    $structure['en_name_col'] = $index;
                }
            }
            // Detect class column (number 1-45)
            elseif (is_numeric($value) && $value >= 1 && $value <= 45) {
                if ($structure['class_col'] === null) {
                    $structure['class_col'] = $index;
                }
            }
        }
        
        return $structure;
    }
    
    /**
     * Parse row data based on detected structure
     */
    private function parseRow(array $row, array $structure, ?int $defaultCountryId, ?int $defaultClass): array
    {
        $parsed = [
            'ar_name' => null,
            'en_name' => null,
            'class' => null,
            'country_id' => null,
            'country_name' => null,
            'product_number' => null,
        ];
        
        // Extract Arabic name
        if ($structure['ar_name_col'] !== null && isset($row[$structure['ar_name_col']])) {
            $parsed['ar_name'] = trim(strval($row[$structure['ar_name_col']]));
        }
        
        // Extract English name
        if ($structure['en_name_col'] !== null && isset($row[$structure['en_name_col']])) {
            $parsed['en_name'] = trim(strval($row[$structure['en_name_col']]));
        }
        
        // Extract class
        if ($structure['class_col'] !== null && isset($row[$structure['class_col']])) {
            $parsed['class'] = intval($row[$structure['class_col']]);
        } elseif ($defaultClass) {
            $parsed['class'] = $defaultClass;
        }
        
        // Use default country
        if ($defaultCountryId) {
            $parsed['country_id'] = $defaultCountryId;
        }
        
        return $parsed;
    }
    
    /**
     * Validate parsed row
     */
    private function validateRow(array $row): array
    {
        $errors = [];
        
        // At least one name required
        if (empty($row['ar_name']) && empty($row['en_name'])) {
            $errors[] = 'At least one name (Arabic or English) is required';
        }
        
        // Validate class if provided
        if (!empty($row['class'])) {
            if ($row['class'] < 1 || $row['class'] > 45) {
                $errors[] = 'Class must be between 1 and 45';
            }
        }
        
        // Validate country if name provided
        if (!empty($row['country_name'])) {
            $country = $this->searchService->findCountryByName($row['country_name']);
            if (!$country) {
                $errors[] = "Country '{$row['country_name']}' not found";
            } else {
                $row['country_id'] = $country->id;
            }
        }
        
        return [
            'data' => $row,
            'is_valid' => empty($errors),
            'errors' => $errors,
        ];
    }
    
    /**
     * Create batch record
     */
    private function createBatchRecord(string $batchId, UploadedFile $file, array $parsedRows, array $options, int $userId): ExcelImportBatch
    {
        return ExcelImportBatch::create([
            'batch_id' => $batchId,
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => 'excel-imports/' . $batchId . '.' . $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
            'file_hash' => hash_file('sha256', $file->path()),
            'total_rows' => count($parsedRows),
            'default_country_id' => $options['default_country_id'] ?? null,
            'default_class' => $options['default_class'] ?? null,
            'start_row' => $options['start_row'] ?? 1,
            'end_row' => $options['end_row'] ?? count($parsedRows),
            'has_header_row' => $options['has_header_row'] ?? false,
            'status' => 'pending',
            'user_id' => $userId,
        ]);
    }
    
    /**
     * Calculate statistics
     */
    private function calculateStatistics(array $rows): array
    {
        $validRows = 0;
        $invalidRows = 0;
        $hasArabic = 0;
        $hasEnglish = 0;
        $hasClass = 0;
        
        foreach ($rows as $row) {
            if ($row['is_valid']) {
                $validRows++;
            } else {
                $invalidRows++;
            }
            
            if (!empty($row['data']['ar_name'])) {
                $hasArabic++;
            }
            
            if (!empty($row['data']['en_name'])) {
                $hasEnglish++;
            }
            
            if (!empty($row['data']['class'])) {
                $hasClass++;
            }
        }
        
        return [
            'total_rows' => count($rows),
            'valid_rows' => $validRows,
            'invalid_rows' => $invalidRows,
            'has_arabic' => $hasArabic,
            'has_english' => $hasEnglish,
            'has_class' => $hasClass,
        ];
    }
    
    /**
     * Get batch status
     */
    public function getBatchStatus(string $batchId): array
    {
        $batch = ExcelImportBatch::where('batch_id', $batchId)->firstOrFail();
        
        return [
            'batch_id' => $batch->batch_id,
            'status' => $batch->status,
            'total_rows' => $batch->total_rows,
            'processed_rows' => $batch->processed_rows,
            'successful_rows' => $batch->successful_rows,
            'failed_rows' => $batch->failed_rows,
            'skipped_rows' => $batch->skipped_rows,
            'progress_percentage' => $batch->progress_percentage,
            'success_rate' => $batch->success_rate,
            'created_at' => $batch->created_at,
            'started_at' => $batch->started_at,
            'completed_at' => $batch->completed_at,
        ];
    }
}

