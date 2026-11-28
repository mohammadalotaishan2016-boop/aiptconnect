<?php

return [
    'name' => 'ClientPortal',
    
    /*
    |--------------------------------------------------------------------------
    | Authentication Guard
    |--------------------------------------------------------------------------
    |
    | This option controls the authentication guard for client portal.
    |
    */
    'guard' => 'client',
    
    /*
    |--------------------------------------------------------------------------
    | Client Portal Settings
    |--------------------------------------------------------------------------
    */
    'settings' => [
        // Enable/disable client registration
        'registration_enabled' => env('CLIENT_PORTAL_REGISTRATION_ENABLED', false),
        
        // Require email verification
        'email_verification_required' => env('CLIENT_PORTAL_EMAIL_VERIFICATION', false),
        
        // Auto-approve new registrations
        'auto_approve_registration' => env('CLIENT_PORTAL_AUTO_APPROVE', false),
        
        // Session timeout in minutes
        'session_timeout' => env('CLIENT_PORTAL_SESSION_TIMEOUT', 120),
        
        // Items per page
        'items_per_page' => 15,
        
        // Max file upload size (MB)
        'max_upload_size' => 10,
        
        // Allowed file types for uploads
        'allowed_file_types' => ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'],
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    */
    'features' => [
        'trademarks' => true,
        'patents' => true,
        'litigation' => true,
        'notes' => true,
        'notifications' => true,
        'activity_logs' => true,
        'dark_mode' => true,
        'charts' => true,
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    */
    'notifications' => [
        // Send email notifications
        'email_enabled' => env('CLIENT_PORTAL_EMAIL_NOTIFICATIONS', true),
        
        // Notification types
        'types' => [
            'deadline_reminder' => true,
            'status_update' => true,
            'new_document' => true,
            'note_response' => true,
        ],
        
        // Days before deadline to send reminder
        'deadline_reminder_days' => [30, 14, 7, 3, 1],
    ],
];
