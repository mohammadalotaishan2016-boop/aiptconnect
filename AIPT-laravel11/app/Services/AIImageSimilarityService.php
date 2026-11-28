<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Facades\Image;
use Google\Cloud\Vision\V1\ImageAnnotatorClient;
use Google\Cloud\Vision\V1\Feature\Type;
use Google\Cloud\Vision\V1\ImageContext;
use App\Models\TradeMarkTicket;
use App\Models\TrademarkImageEmbedding;
use App\Models\TrademarkSimilarityResult;
use Illuminate\Support\Facades\DB;

class AIImageSimilarityService
{
    private $imageAnnotatorClient;
    private $similarityThreshold = 0.7;

    public function __construct()
    {
        // Initialize Google Cloud Vision client
        try {
            if (class_exists('Google\Cloud\Vision\V1\ImageAnnotatorClient')) {
                $this->imageAnnotatorClient = new ImageAnnotatorClient([
                    'credentials' => config('services.google_vision.credentials_path'),
                    'projectId' => config('services.google_vision.project_id'),
                ]);
            } else {
                Log::info('Google Cloud Vision client not available, using basic image analysis');
                $this->imageAnnotatorClient = null;
            }
        } catch (\Exception $e) {
            Log::error('Failed to initialize Google Cloud Vision client: ' . $e->getMessage());
            $this->imageAnnotatorClient = null;
        }
    }

    /**
     * Process and analyze a trademark image
     *
     * @param string $imagePath
     * @param int $trademarkId
     * @return array
     */
    public function processTrademarkImage(string $imagePath, int $trademarkId): array
    {
        try {
            $fullPath = public_path($imagePath);
            
            if (!file_exists($fullPath)) {
                throw new \Exception("Image file not found: {$fullPath}");
            }

            // Generate image hash for duplicate detection
            $imageHash = hash_file('sha256', $fullPath);
            
            // Check if embedding already exists
            $existingEmbedding = TrademarkImageEmbedding::where('image_hash', $imageHash)->first();
            if ($existingEmbedding) {
                return [
                    'success' => true,
                    'message' => 'Image already processed',
                    'embedding_id' => $existingEmbedding->id
                ];
            }

            // Extract image features using Google Cloud Vision
            $features = $this->extractImageFeatures($fullPath);
            
            // Generate image embedding (simplified approach using image features)
            $embedding = $this->generateImageEmbedding($features);
            
            // Store embedding in database
            $embeddingRecord = TrademarkImageEmbedding::create([
                'trademark_id' => $trademarkId,
                'image_path' => $imagePath,
                'image_embedding' => json_encode($embedding),
                'image_hash' => $imageHash,
                'image_features' => json_encode($features),
                'similarity_threshold' => $this->similarityThreshold
            ]);

            return [
                'success' => true,
                'message' => 'Image processed successfully',
                'embedding_id' => $embeddingRecord->id,
                'features' => $features
            ];

        } catch (\Exception $e) {
            Log::error('Error processing trademark image: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error processing image: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Extract features from image using Google Cloud Vision
     *
     * @param string $imagePath
     * @return array
     */
    private function extractImageFeatures(string $imagePath): array
    {
        if (!$this->imageAnnotatorClient) {
            return $this->extractBasicFeatures($imagePath);
        }

        try {
            $image = file_get_contents($imagePath);
            
            // Request multiple feature types
            $features = [
                Type::LABEL_DETECTION,
                Type::TEXT_DETECTION,
                Type::LOGO_DETECTION,
                Type::OBJECT_LOCALIZATION,
                Type::IMAGE_PROPERTIES
            ];

            $imageContext = new ImageContext();
            $response = $this->imageAnnotatorClient->annotateImage($image, $features, $imageContext);

            $features = [
                'labels' => $this->extractLabels($response->getLabelAnnotations()),
                'text' => $this->extractText($response->getTextAnnotations()),
                'logos' => $this->extractLogos($response->getLogoAnnotations()),
                'objects' => $this->extractObjects($response->getLocalizedObjectAnnotations()),
                'colors' => $this->extractColors($response->getImagePropertiesAnnotation()),
                'basic' => $this->extractBasicFeatures($imagePath)
            ];

            return $features;

        } catch (\Exception $e) {
            Log::warning('Google Cloud Vision failed, using basic features: ' . $e->getMessage());
            return $this->extractBasicFeatures($imagePath);
        }
    }

    /**
     * Extract basic features when Google Cloud Vision is not available
     *
     * @param string $imagePath
     * @return array
     */
    private function extractBasicFeatures(string $imagePath): array
    {
        try {
            $image = Image::make($imagePath);
            
            return [
                'width' => $image->width(),
                'height' => $image->height(),
                'aspect_ratio' => $image->width() / $image->height(),
                'file_size' => filesize($imagePath),
                'dominant_colors' => $this->getDominantColors($image),
                'brightness' => $this->calculateBrightness($image),
                'contrast' => $this->calculateContrast($image)
            ];
        } catch (\Exception $e) {
            Log::error('Error extracting basic features: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Generate image embedding from features
     *
     * @param array $features
     * @return array
     */
    private function generateImageEmbedding(array $features): array
    {
        $embedding = [];
        
        // Convert features to numerical vector
        if (isset($features['basic'])) {
            $basic = $features['basic'];
            $embedding = array_merge($embedding, [
                $basic['width'] ?? 0,
                $basic['height'] ?? 0,
                $basic['aspect_ratio'] ?? 0,
                $basic['brightness'] ?? 0,
                $basic['contrast'] ?? 0
            ]);
        }

        // Add color features
        if (isset($features['colors']['dominant_colors'])) {
            foreach ($features['colors']['dominant_colors'] as $color) {
                $embedding = array_merge($embedding, [
                    $color['red'] ?? 0,
                    $color['green'] ?? 0,
                    $color['blue'] ?? 0,
                    $color['score'] ?? 0
                ]);
            }
        }

        // Add label scores
        if (isset($features['labels'])) {
            foreach ($features['labels'] as $label) {
                $embedding[] = $label['score'] ?? 0;
            }
        }

        // Normalize embedding
        return $this->normalizeVector($embedding);
    }

    /**
     * Find similar trademark images
     *
     * @param int $trademarkId
     * @param float $threshold
     * @param int $limit
     * @return array
     */
    public function findSimilarImages(int $trademarkId, float $threshold = null, int $limit = 10): array
    {
        try {
            $threshold = $threshold ?? $this->similarityThreshold;
            
            // Get source embedding
            $sourceEmbedding = TrademarkImageEmbedding::where('trademark_id', $trademarkId)->first();
            if (!$sourceEmbedding) {
                return [
                    'success' => false,
                    'message' => 'Source trademark image not found'
                ];
            }

            $sourceVector = json_decode($sourceEmbedding->image_embedding, true);
            
            // Get all other embeddings
            $otherEmbeddings = TrademarkImageEmbedding::where('trademark_id', '!=', $trademarkId)->get();
            
            $similarities = [];
            
            foreach ($otherEmbeddings as $embedding) {
                $targetVector = json_decode($embedding->image_embedding, true);
                $similarity = $this->calculateCosineSimilarity($sourceVector, $targetVector);
                
                if ($similarity >= $threshold) {
                    $similarities[] = [
                        'trademark_id' => $embedding->trademark_id,
                        'image_path' => $embedding->image_path,
                        'similarity_score' => $similarity,
                        'features' => json_decode($embedding->image_features, true)
                    ];
                }
            }

            // Sort by similarity score
            usort($similarities, function($a, $b) {
                return $b['similarity_score'] <=> $a['similarity_score'];
            });

            // Store results in database
            $this->storeSimilarityResults($trademarkId, $similarities);

            return [
                'success' => true,
                'similarities' => array_slice($similarities, 0, $limit),
                'total_found' => count($similarities)
            ];

        } catch (\Exception $e) {
            Log::error('Error finding similar images: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error finding similar images: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Calculate cosine similarity between two vectors
     *
     * @param array $vectorA
     * @param array $vectorB
     * @return float
     */
    private function calculateCosineSimilarity(array $vectorA, array $vectorB): float
    {
        if (count($vectorA) !== count($vectorB)) {
            return 0.0;
        }

        $dotProduct = 0;
        $normA = 0;
        $normB = 0;

        for ($i = 0; $i < count($vectorA); $i++) {
            $dotProduct += $vectorA[$i] * $vectorB[$i];
            $normA += $vectorA[$i] * $vectorA[$i];
            $normB += $vectorB[$i] * $vectorB[$i];
        }

        if ($normA == 0 || $normB == 0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }

    /**
     * Normalize vector to unit length
     *
     * @param array $vector
     * @return array
     */
    private function normalizeVector(array $vector): array
    {
        $magnitude = sqrt(array_sum(array_map(function($v) { return $v * $v; }, $vector)));
        
        if ($magnitude == 0) {
            return $vector;
        }

        return array_map(function($v) use ($magnitude) {
            return $v / $magnitude;
        }, $vector);
    }

    /**
     * Get dominant colors from image
     *
     * @param \Intervention\Image\Image $image
     * @return array
     */
    private function getDominantColors($image): array
    {
        // Simplified color extraction - in production, use more sophisticated algorithms
        $colors = [];
        $width = $image->width();
        $height = $image->height();
        
        // Sample colors from different parts of the image
        $samplePoints = [
            [0, 0], [$width/2, 0], [$width-1, 0],
            [0, $height/2], [$width/2, $height/2], [$width-1, $height/2],
            [0, $height-1], [$width/2, $height-1], [$width-1, $height-1]
        ];
        
        foreach ($samplePoints as $point) {
            $rgb = $image->pickColor($point[0], $point[1], 'array');
            $colors[] = [
                'red' => $rgb[0],
                'green' => $rgb[1],
                'blue' => $rgb[2],
                'score' => 1.0
            ];
        }
        
        return $colors;
    }

    /**
     * Calculate image brightness
     *
     * @param \Intervention\Image\Image $image
     * @return float
     */
    private function calculateBrightness($image): float
    {
        // Convert to grayscale and calculate average brightness
        $gray = $image->greyscale();
        $width = $gray->width();
        $height = $gray->height();
        
        $totalBrightness = 0;
        $pixelCount = 0;
        
        // Sample every 10th pixel for performance
        for ($x = 0; $x < $width; $x += 10) {
            for ($y = 0; $y < $height; $y += 10) {
                $rgb = $gray->pickColor($x, $y, 'array');
                $totalBrightness += ($rgb[0] + $rgb[1] + $rgb[2]) / 3;
                $pixelCount++;
            }
        }
        
        return $pixelCount > 0 ? $totalBrightness / $pixelCount : 0;
    }

    /**
     * Calculate image contrast
     *
     * @param \Intervention\Image\Image $image
     * @return float
     */
    private function calculateContrast($image): float
    {
        // Simplified contrast calculation
        $width = $image->width();
        $height = $image->height();
        
        $pixels = [];
        
        // Sample pixels
        for ($x = 0; $x < $width; $x += 20) {
            for ($y = 0; $y < $height; $y += 20) {
                $rgb = $image->pickColor($x, $y, 'array');
                $pixels[] = ($rgb[0] + $rgb[1] + $rgb[2]) / 3;
            }
        }
        
        if (count($pixels) < 2) {
            return 0;
        }
        
        $mean = array_sum($pixels) / count($pixels);
        $variance = array_sum(array_map(function($pixel) use ($mean) {
            return pow($pixel - $mean, 2);
        }, $pixels)) / count($pixels);
        
        return sqrt($variance);
    }

    /**
     * Store similarity results in database
     *
     * @param int $sourceTrademarkId
     * @param array $similarities
     * @return void
     */
    private function storeSimilarityResults(int $sourceTrademarkId, array $similarities): void
    {
        foreach ($similarities as $similarity) {
            TrademarkSimilarityResult::updateOrCreate(
                [
                    'source_trademark_id' => $sourceTrademarkId,
                    'target_trademark_id' => $similarity['trademark_id']
                ],
                [
                    'similarity_score' => $similarity['similarity_score'],
                    'similarity_details' => json_encode($similarity['features'])
                ]
            );
        }
    }

    /**
     * Extract labels from Google Cloud Vision response
     */
    private function extractLabels($labelAnnotations): array
    {
        $labels = [];
        foreach ($labelAnnotations as $label) {
            $labels[] = [
                'description' => $label->getDescription(),
                'score' => $label->getScore()
            ];
        }
        return $labels;
    }

    /**
     * Extract text from Google Cloud Vision response
     */
    private function extractText($textAnnotations): array
    {
        $texts = [];
        foreach ($textAnnotations as $text) {
            $texts[] = [
                'description' => $text->getDescription(),
                'bounding_poly' => $text->getBoundingPoly()
            ];
        }
        return $texts;
    }

    /**
     * Extract logos from Google Cloud Vision response
     */
    private function extractLogos($logoAnnotations): array
    {
        $logos = [];
        foreach ($logoAnnotations as $logo) {
            $logos[] = [
                'description' => $logo->getDescription(),
                'score' => $logo->getScore(),
                'bounding_poly' => $logo->getBoundingPoly()
            ];
        }
        return $logos;
    }

    /**
     * Extract objects from Google Cloud Vision response
     */
    private function extractObjects($objectAnnotations): array
    {
        $objects = [];
        foreach ($objectAnnotations as $object) {
            $objects[] = [
                'name' => $object->getName(),
                'score' => $object->getScore(),
                'bounding_poly' => $object->getBoundingPoly()
            ];
        }
        return $objects;
    }

    /**
     * Extract colors from Google Cloud Vision response
     */
    private function extractColors($imageProperties): array
    {
        if (!$imageProperties || !$imageProperties->getDominantColors()) {
            return ['dominant_colors' => []];
        }

        $colors = [];
        foreach ($imageProperties->getDominantColors()->getColors() as $color) {
            $rgb = $color->getColor();
            $colors[] = [
                'red' => $rgb->getRed(),
                'green' => $rgb->getGreen(),
                'blue' => $rgb->getBlue(),
                'score' => $color->getScore()
            ];
        }
        
        return ['dominant_colors' => $colors];
    }
}
