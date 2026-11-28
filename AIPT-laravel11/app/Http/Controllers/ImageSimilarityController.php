<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\AIImageSimilarityService;
use App\Models\TradeMarkTicket;
use App\Models\TrademarkImageEmbedding;
use App\Models\TrademarkSimilarityResult;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class ImageSimilarityController extends Controller
{
    private $aiImageService;

    public function __construct(AIImageSimilarityService $aiImageService)
    {
        $this->aiImageService = $aiImageService;
    }

    /**
     * Display the image similarity search interface
     */
    public function index()
    {
        $trademarks = TradeMarkTicket::whereNotNull('img_paths')
            ->with('client', 'country', 'associate')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('image-similarity.index', compact('trademarks'));
    }

    /**
     * Process a trademark image for similarity analysis
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function processImage(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'trademark_id' => 'required|exists:trade_mark_tickets,id',
            'image' => 'required|image:allow_svg|mimes:jpg,jpeg,png,gif,svg|max:5120'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $trademark = TradeMarkTicket::findOrFail($request->trademark_id);
            
            // Handle file upload
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $filename = 'trademark_' . $trademark->id . '_' . time() . '.' . $file->extension();
                $path = $file->storeAs('TradeMarksLogo/images', $filename, 'public');
                
                // Update trademark with new image path
                $trademark->update(['img_paths' => $filename]);
            } else {
                $path = $trademark->img_paths;
            }

            // Process image with AI service
            $result = $this->aiImageService->processTrademarkImage($path, $trademark->id);

            return response()->json($result);

        } catch (\Exception $e) {
            Log::error('Error processing image: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error processing image: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Find similar images for a trademark
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function findSimilar(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'trademark_id' => 'required|exists:trade_mark_tickets,id',
            'threshold' => 'nullable|numeric|min:0|max:1',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $trademarkId = $request->trademark_id;
            $threshold = $request->threshold ?? 0.7;
            $limit = $request->limit ?? 10;

            $result = $this->aiImageService->findSimilarImages($trademarkId, $threshold, $limit);

            if ($result['success']) {
                // Get trademark details for similar images
                $similarities = collect($result['similarities'])->map(function($similarity) {
                    $trademark = TradeMarkTicket::with('client', 'country', 'associate')
                        ->find($similarity['trademark_id']);
                    
                    return array_merge($similarity, [
                        'trademark' => $trademark
                    ]);
                });

                $result['similarities'] = $similarities->toArray();
            }

            return response()->json($result);

        } catch (\Exception $e) {
            Log::error('Error finding similar images: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error finding similar images: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get similarity results for a trademark
     *
     * @param int $trademarkId
     * @return JsonResponse
     */
    public function getSimilarityResults(int $trademarkId): JsonResponse
    {
        try {
            $results = TrademarkSimilarityResult::where('source_trademark_id', $trademarkId)
                ->with(['targetTrademark.client', 'targetTrademark.country', 'targetTrademark.associate'])
                ->orderBy('similarity_score', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'results' => $results
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting similarity results: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error getting similarity results: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update similarity result review status
     *
     * @param Request $request
     * @param int $resultId
     * @return JsonResponse
     */
    public function updateReviewStatus(Request $request, int $resultId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'is_manual_review' => 'required|boolean',
            'review_notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $result = TrademarkSimilarityResult::findOrFail($resultId);
            $result->update([
                'is_manual_review' => $request->is_manual_review,
                'review_notes' => $request->review_notes
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Review status updated successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating review status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating review status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get image analysis details
     *
     * @param int $trademarkId
     * @return JsonResponse
     */
    public function getImageAnalysis(int $trademarkId): JsonResponse
    {
        try {
            $embedding = TrademarkImageEmbedding::where('trademark_id', $trademarkId)->first();
            
            if (!$embedding) {
                return response()->json([
                    'success' => false,
                    'message' => 'Image analysis not found for this trademark'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'analysis' => [
                    'image_path' => $embedding->image_path,
                    'features' => $embedding->getFeaturesArray(),
                    'embedding_length' => count($embedding->getEmbeddingArray()),
                    'similarity_threshold' => $embedding->similarity_threshold,
                    'created_at' => $embedding->created_at
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting image analysis: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error getting image analysis: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Batch process all trademark images
     *
     * @return JsonResponse
     */
    public function batchProcess(): JsonResponse
    {
        try {
            $trademarks = TradeMarkTicket::whereNotNull('img_paths')
                ->whereDoesntHave('imageEmbeddings')
                ->get();

            $processed = 0;
            $errors = 0;

            foreach ($trademarks as $trademark) {
                $result = $this->aiImageService->processTrademarkImage(
                    'TradeMarksLogo/images/' . $trademark->img_paths,
                    $trademark->id
                );

                if ($result['success']) {
                    $processed++;
                } else {
                    $errors++;
                    Log::warning('Failed to process trademark ' . $trademark->id . ': ' . $result['message']);
                }
            }

            return response()->json([
                'success' => true,
                'message' => "Batch processing completed. Processed: {$processed}, Errors: {$errors}",
                'processed' => $processed,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            Log::error('Error in batch processing: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error in batch processing: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show similarity analysis for a specific trademark
     *
     * @param int $trademarkId
     * @return \Illuminate\View\View
     */
    public function show(int $trademarkId)
    {
        $trademark = TradeMarkTicket::with(['client', 'country', 'associate', 'imageEmbeddings'])
            ->findOrFail($trademarkId);

        $similarityResults = TrademarkSimilarityResult::where('source_trademark_id', $trademarkId)
            ->with(['targetTrademark.client', 'targetTrademark.country'])
            ->orderBy('similarity_score', 'desc')
            ->get();

        return view('image-similarity.show', compact('trademark', 'similarityResults'));
    }

    /**
     * Health check for AI Image Similarity service
     *
     * @return JsonResponse
     */
    public function healthCheck(): JsonResponse
    {
        try {
            $config = config('ai_image_similarity');
            $checks = [
                'service_status' => 'ok',
                'database_connection' => $this->checkDatabaseConnection(),
                'storage_writable' => $this->checkStorageWritable(),
                'ai_service_available' => $this->checkAIService(),
                'configuration' => $config,
                'memory_usage' => memory_get_usage(true),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
            ];

            return response()->json([
                'status' => 'healthy',
                'timestamp' => now()->toISOString(),
                'checks' => $checks
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
                'timestamp' => now()->toISOString()
            ], 500);
        }
    }

    /**
     * Compare uploaded image with existing trademark images
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function compareUploadedImage(Request $request): JsonResponse
    {
        try {
            // Validate the uploaded file with enhanced security
            $config = config('ai_image_similarity');
            $validator = Validator::make($request->all(), [
                'image' => [
                    'required',
                    'image',
                    'mimes:' . implode(',', $config['allowed_mimes']),
                    'max:' . $config['max_file_size'],
                    'mimetypes:' . implode(',', $config['allowed_mimetypes'])
                ],
                'threshold' => 'required|numeric|min:' . $config['similarity']['min_threshold'] . '|max:' . $config['similarity']['max_threshold']
            ], [
                'image.required' => 'Please select an image file.',
                'image.image' => 'The file must be a valid image.',
                'image.mimes' => 'The image must be a file of type: jpeg, png, jpg, gif.',
                'image.max' => 'The image may not be greater than 10MB.',
                'image.mimetypes' => 'The image must be a file of type: jpeg, png, jpg, gif.',
                'threshold.required' => 'Similarity threshold is required.',
                'threshold.numeric' => 'Similarity threshold must be a number.',
                'threshold.min' => 'Similarity threshold must be at least 0.',
                'threshold.max' => 'Similarity threshold must not be greater than 1.'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $threshold = (float) $request->input('threshold', 0.5);
            $uploadedFile = $request->file('image');

            // Store the uploaded image temporarily with secure naming
            $originalName = $uploadedFile->getClientOriginalName();
            $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME)) . '.' . $uploadedFile->extension();
            $tempPath = $uploadedFile->storeAs('temp', time() . '_' . $safeName, 'public');
            $fullPath = storage_path('app/public/' . $tempPath);
            
            // Log the upload attempt
            Log::info('Image upload attempt', [
                'original_name' => $originalName,
                'safe_name' => $safeName,
                'temp_path' => $tempPath,
                'file_size' => $uploadedFile->getSize(),
                'user_id' => auth()->id()
            ]);

            // Analyze the uploaded image
            $uploadedImageAnalysis = $this->aiImageService->analyzeImage($fullPath);
            
            if (!$uploadedImageAnalysis) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to analyze uploaded image'
                ], 500);
            }

            // Get all existing trademark images with embeddings
            $existingTrademarks = TradeMarkTicket::whereNotNull('img_paths')
                ->with('client', 'country', 'associate')
                ->get();

            $similarities = [];

            foreach ($existingTrademarks as $trademark) {
                $imagePath = public_path($trademark->img_paths);
                
                if (!file_exists($imagePath)) {
                    continue;
                }

                // Analyze the existing trademark image
                $existingImageAnalysis = $this->aiImageService->analyzeImage($imagePath);
                
                if (!$existingImageAnalysis) {
                    continue;
                }

                // Calculate similarity
                $similarity = $this->aiImageService->calculateSimilarity(
                    $uploadedImageAnalysis,
                    $existingImageAnalysis
                );

                if ($similarity >= $threshold) {
                    $similarities[] = [
                        'trademark' => $trademark,
                        'similarity_score' => $similarity,
                        'image_url' => asset($trademark->img_paths)
                    ];
                }
            }

            // Sort by similarity score (highest first)
            usort($similarities, function($a, $b) {
                return $b['similarity_score'] <=> $a['similarity_score'];
            });

            // Log successful comparison
            Log::info('Image comparison completed', [
                'temp_path' => $tempPath,
                'threshold' => $threshold,
                'total_compared' => count($existingTrademarks),
                'similar_found' => count($similarities),
                'user_id' => auth()->id()
            ]);

            // Clean up temporary file
            try {
                Storage::disk('public')->delete($tempPath);
            } catch (\Exception $e) {
                Log::warning('Failed to delete temporary file', [
                    'temp_path' => $tempPath,
                    'error' => $e->getMessage()
                ]);
            }

            return response()->json([
                'success' => true,
                'similarities' => $similarities,
                'threshold' => $threshold,
                'total_compared' => count($existingTrademarks),
                'similar_found' => count($similarities),
                'processing_time' => microtime(true) - LARAVEL_START
            ]);

        } catch (\Exception $e) {
            Log::error('Error comparing uploaded image: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Error comparing image: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check database connection
     *
     * @return bool
     */
    private function checkDatabaseConnection(): bool
    {
        try {
            DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Check if storage is writable
     *
     * @return bool
     */
    private function checkStorageWritable(): bool
    {
        try {
            $config = config('ai_image_similarity');
            $disk = Storage::disk($config['storage']['temp_disk']);
            $testFile = 'health_check_' . time() . '.txt';
            $disk->put($testFile, 'test');
            $disk->delete($testFile);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Check if AI service is available
     *
     * @return bool
     */
    private function checkAIService(): bool
    {
        try {
            return $this->aiImageService !== null;
        } catch (\Exception $e) {
            return false;
        }
    }
}
