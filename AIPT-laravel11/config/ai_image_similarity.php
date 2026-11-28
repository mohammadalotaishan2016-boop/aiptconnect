<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Image Similarity Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration for the AI Image Similarity module.
    | Adjust these settings based on your production requirements.
    |
    */

    'max_file_size' => env('AI_IMAGE_MAX_SIZE', 10240), // KB
    'allowed_mimes' => ['jpeg', 'png', 'jpg', 'gif'],
    'allowed_mimetypes' => ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'],
    
    'similarity' => [
        'default_threshold' => env('AI_IMAGE_DEFAULT_THRESHOLD', 0.7),
        'min_threshold' => env('AI_IMAGE_MIN_THRESHOLD', 0.1),
        'max_threshold' => env('AI_IMAGE_MAX_THRESHOLD', 1.0),
    ],
    
    'processing' => [
        'max_images_per_batch' => env('AI_IMAGE_BATCH_SIZE', 50),
        'timeout_seconds' => env('AI_IMAGE_TIMEOUT', 300),
        'memory_limit' => env('AI_IMAGE_MEMORY_LIMIT', '512M'),
    ],
    
    'storage' => [
        'temp_disk' => env('AI_IMAGE_TEMP_DISK', 'public'),
        'temp_path' => env('AI_IMAGE_TEMP_PATH', 'temp'),
        'cleanup_after_hours' => env('AI_IMAGE_CLEANUP_HOURS', 24),
    ],
    
    'security' => [
        'rate_limit_attempts' => env('AI_IMAGE_RATE_LIMIT', 10),
        'rate_limit_decay_minutes' => env('AI_IMAGE_RATE_DECAY', 1),
        'require_authentication' => env('AI_IMAGE_REQUIRE_AUTH', true),
    ],
    
    'logging' => [
        'log_uploads' => env('AI_IMAGE_LOG_UPLOADS', true),
        'log_comparisons' => env('AI_IMAGE_LOG_COMPARISONS', true),
        'log_errors' => env('AI_IMAGE_LOG_ERRORS', true),
    ],
];

