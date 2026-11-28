<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Audit Logging Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains the configuration options for the audit logging
    | system. You can enable/disable logging, configure what to skip,
    | and customize the behavior.
    |
    */

    'enabled' => env('AUDIT_LOGGING_ENABLED', true),

    'disabled' => env('AUDIT_LOGGING_DISABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Skip Configuration
    |--------------------------------------------------------------------------
    |
    | Configure what events, models, and fields to skip during audit logging
    |
    */

    'skip_events' => [
        // 'created',
        // 'updated',
        // 'deleted',
        // 'restored',
    ],

    'skip_models' => [
        // App\Models\AuditLog::class,
        // App\Models\PasswordReset::class,
    ],

    'skip_fields' => [
        'created_at',
        'updated_at',
        'deleted_at',
        'remember_token',
        'password',
        'password_confirmation',
    ],

    'skip_timestamps' => true,

    /*
    |--------------------------------------------------------------------------
    | Model Configuration
    |--------------------------------------------------------------------------
    |
    | Configure which models should be audited by default
    |
    */

    'audit_models' => [
        // HR Module Models
        'Modules\HR\Entities\Employee',
        'Modules\HR\Entities\Department',
        'Modules\HR\Entities\Position',
        'Modules\HR\Entities\Branch',
        'Modules\HR\Entities\Recruitment',
        'Modules\HR\Entities\Document',
        'Modules\HR\Entities\Attendance',
        'Modules\HR\Entities\Performance',
        'Modules\HR\Entities\Compensation',
        'Modules\HR\Entities\SalaryConfirmation',
        
        // Other models can be added here
        'App\Models\User',
    ],

    /*
    |--------------------------------------------------------------------------
    | Retention Policy
    |--------------------------------------------------------------------------
    |
    | Configure how long to keep audit logs
    |
    */

    'retention_days' => env('AUDIT_RETENTION_DAYS', 365),

    /*
    | URL alias => model class for /hr/audit-logs/model/{alias}/{id}. Only these models can be
    | opened from the URL; any other alias is a 404 (no class names from the request).
    */
    'model_aliases' => [
        'employee' => 'Modules\HR\Entities\Employee',
        'department' => 'Modules\HR\Entities\Department',
        'position' => 'Modules\HR\Entities\Position',
        'branch' => 'Modules\HR\Entities\Branch',
        'recruitment' => 'Modules\HR\Entities\Recruitment',
        'document' => 'Modules\HR\Entities\Document',
        'attendance' => 'Modules\HR\Entities\Attendance',
        'performance' => 'Modules\HR\Entities\Performance',
        'compensation' => 'Modules\HR\Entities\Compensation',
        'salary-confirmation' => 'Modules\HR\Entities\SalaryConfirmation',
        'user' => 'App\Models\User',
    ],

    'auto_cleanup' => env('AUDIT_AUTO_CLEANUP', true),

    /*
    |--------------------------------------------------------------------------
    | Performance Configuration
    |--------------------------------------------------------------------------
    |
    | Configure performance-related settings
    |
    */

    'batch_size' => env('AUDIT_BATCH_SIZE', 1000),

    'queue_audits' => env('AUDIT_QUEUE_ENABLED', false),

    'queue_connection' => env('AUDIT_QUEUE_CONNECTION', 'default'),

    /*
    |--------------------------------------------------------------------------
    | UI Configuration
    |--------------------------------------------------------------------------
    |
    | Configure the audit log UI settings
    |
    */

    'ui' => [
        'enabled' => env('AUDIT_UI_ENABLED', true),
        'route_prefix' => 'audit-logs',
        'middleware' => ['web', 'auth'],
        'per_page' => 25,
        'max_per_page' => 100,
    ],

    /*
    |--------------------------------------------------------------------------
    | Export Configuration
    |--------------------------------------------------------------------------
    |
    | Configure audit log export settings
    |
    */

    'export' => [
        'enabled' => env('AUDIT_EXPORT_ENABLED', true),
        'formats' => ['csv', 'xlsx', 'pdf'],
        'max_records' => 10000,
    ],
];

