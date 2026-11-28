<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HR Module Configuration
    |--------------------------------------------------------------------------
    |
    | This file contains configuration options for the HR module including
    | feature flags, business rules, and system settings.
    |
    */

    'name' => 'Human Resources Management System',
    'version' => '3.0.0',
    'description' => 'Enterprise-grade HR management system with advanced features',

    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    */
    'features' => [
        'employee_management' => true,
        'department_management' => true,
        'position_management' => true,
        'recruitment' => true,
        'onboarding' => true,
        'performance_management' => true,
        'training_development' => true,
        'compensation_benefits' => true,
        'time_attendance' => true,
        'leave_management' => true,
        'payroll_integration' => true,
        'reporting_analytics' => true,
        'document_management' => true,
        'workflow_automation' => true,
        'mobile_app' => true,
        'api_integration' => true,
        'biometric_integration' => true,
        'expense_management' => true,
        'asset_management' => true,
        'compliance_management' => true,
        // Benefits / work-schedule screens do not match their tables yet (create/edit fail); hidden from the menu.
        'benefits_and_schedules' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Business Rules
    |--------------------------------------------------------------------------
    */
    'business_rules' => [
        'leave' => [
            // Leave Types & Allowance Guide. Type-level rules (max days, attachments, gender...) live in hr_leave_types.
            'weekend_days' => [5], // Carbon day numbers, 5 = Friday
            // Sick leave pay, per request, by calendar month from the first day: month 1 full pay (company),
            // month 2 half pay, month 3 onwards unpaid (employee). The last percentage applies to any later month.
            'sick_pay' => [
                'codes' => ['sick_leave'],
                'monthly_percent' => [100, 50, 0],
            ],
            'annual' => [
                // earned: rate x months actually worked, up to today (the guide).
                // full_year: the whole year's allowance is available from January.
                'accrual' => 'earned',
                'first_year_monthly_rate' => 1.25,  // 15 days a year: first year of work
                'standard_monthly_rate' => 1.75,    // 21 days a year: after the first year (or insured a full year before joining)
                'senior_monthly_rate' => 2.5,       // 30 days a year: 10 years of service or age 50+
                'insured_years_for_standard' => 1,
                'senior_service_years' => 10,
                'senior_age' => 50,
                'carry_over_years' => null,         // unused days carry over and never expire (a number = years before they expire)
                'round_to_whole_days' => false,     // true: round the year's accrued days to the nearest whole day
                // Optional first year to track. null = from the start of service (first employment contract
                // or hire date), with unused days carried over year by year.
                'balance_start_year' => null,
            ],
        ],
        'attendance' => [
            'work_hours_per_day' => 8,
            'work_days_per_week' => 5,
            'overtime_threshold' => 8,
            'late_threshold_minutes' => 15,
            'early_departure_threshold_minutes' => 15,
            'break_time_minutes' => 60,
            'flexible_hours' => true,
            'remote_work_allowed' => true,
            'biometric_required' => false,
        ],
        'performance' => [
            'review_cycle_months' => 12,
            'rating_scale' => [1, 2, 3, 4, 5],
            'goals_required' => 3,
            'feedback_required' => true,
            'self_assessment_required' => true,
            'promotion_threshold' => 4,
            'bonus_percentage' => 0.1,
            '360_degree_feedback' => true,
        ],
        'compensation' => [
            'salary_review_cycle_months' => 12,
            'bonus_performance_threshold' => 4,
            'overtime_rate_multiplier' => 1.5,
            'holiday_pay_multiplier' => 2.0,
            'insurance_rate' => 0.05,
            'retirement_contribution' => 0.08,
            'tax_brackets' => [
                ['min' => 0, 'max' => 50000, 'rate' => 0.05],
                ['min' => 50001, 'max' => 100000, 'rate' => 0.10],
                ['min' => 100001, 'max' => 150000, 'rate' => 0.15],
                ['min' => 150001, 'max' => null, 'rate' => 0.20],
            ],
        ],
        'recruitment' => [
            'max_interview_rounds' => 3,
            'reference_check_required' => true,
            'background_check_required' => true,
            'probation_period_months' => 3,
            'offer_expiry_days' => 7,
        ],
        'training' => [
            'mandatory_training_hours' => 40,
            'certification_renewal_months' => 24,
            'skill_assessment_required' => true,
            'budget_per_employee' => 5000,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | System Settings
    |--------------------------------------------------------------------------
    */
    'system' => [
        'pagination' => [
            'default_per_page' => 20,
            'max_per_page' => 100,
        ],
        'file_upload' => [
            'max_size_mb' => 10,
            'allowed_extensions' => ['pdf', 'doc', 'docx', 'jpg', 'png', 'xlsx'],
            'storage_path' => 'hr/documents',
            'encryption_enabled' => true,
        ],
        'notifications' => [
            'email_enabled' => true,
            'sms_enabled' => false,
            'push_enabled' => true,
            'in_app_enabled' => true,
            'slack_integration' => false,
            'teams_integration' => false,
        ],
        'security' => [
            'password_expiry_days' => 90,
            'session_timeout_minutes' => 120,
            'max_login_attempts' => 5,
            'lockout_duration_minutes' => 30,
            'two_factor_required' => false,
            'ip_whitelist_enabled' => false,
        ],
        'workflow' => [
            'auto_approval_enabled' => false,
            'escalation_enabled' => true,
            'escalation_hours' => 48,
            'reminder_frequency_hours' => 24,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Integration Settings
    |--------------------------------------------------------------------------
    */
    'integrations' => [
        'payroll_system' => [
            'enabled' => true,
            'provider' => 'internal', // internal, adp, workday, etc.
            'sync_frequency' => 'daily',
            'api_endpoint' => env('PAYROLL_API_ENDPOINT'),
            'api_key' => env('PAYROLL_API_KEY'),
        ],
        'email_service' => [
            'enabled' => true,
            'provider' => 'smtp', // smtp, mailgun, sendgrid, etc.
            'from_address' => env('HR_FROM_EMAIL', 'hr@company.com'),
            'from_name' => env('HR_FROM_NAME', 'HR System'),
        ],
        'calendar_system' => [
            'enabled' => true,
            'provider' => 'google', // google, outlook, internal
            'sync_enabled' => true,
        ],
        'document_storage' => [
            'enabled' => true,
            'provider' => 'local', // local, s3, google_drive, etc.
            'backup_enabled' => true,
        ],
        'biometric_system' => [
            'enabled' => false,
            'provider' => 'zkt', // zkt, hikvision, etc.
            'api_endpoint' => env('BIOMETRIC_API_ENDPOINT'),
            'api_key' => env('BIOMETRIC_API_KEY'),
        ],
        'expense_system' => [
            'enabled' => true,
            'provider' => 'internal',
            'approval_workflow' => ['manager', 'finance', 'hr'],
        ],
        'asset_management' => [
            'enabled' => true,
            'tracking_enabled' => true,
            'maintenance_schedule' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization
    |--------------------------------------------------------------------------
    */
    'localization' => [
        'default_locale' => 'en',
        'supported_locales' => ['en', 'es', 'fr', 'de', 'ar', 'zh', 'ja'],
        'timezone' => 'UTC',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i:s',
        'currency' => 'USD',
        'number_format' => [
            'decimal_separator' => '.',
            'thousands_separator' => ',',
            'decimal_places' => 2,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit & Compliance
    |--------------------------------------------------------------------------
    */
    'audit' => [
        'enabled' => true,
        'log_all_actions' => true,
        'retention_days' => 2555, // 7 years
        'sensitive_fields' => [
            'salary', 'bank_account', 'ssn', 'passport_number',
            'medical_info', 'disciplinary_records'
        ],
        'gdpr_compliance' => true,
        'data_encryption' => true,
        'data_retention_policy' => [
            'employee_records' => '7_years',
            'payroll_records' => '7_years',
            'performance_records' => '5_years',
            'training_records' => '3_years',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Performance & Caching
    |--------------------------------------------------------------------------
    */
    'performance' => [
        'cache_enabled' => true,
        'cache_ttl_minutes' => 60,
        'query_optimization' => true,
        'lazy_loading' => true,
        'background_jobs' => true,
        'queue_workers' => 2,
        'memory_limit' => '512M',
        'max_execution_time' => 300,
    ],

    /*
    |--------------------------------------------------------------------------
    | Development & Testing
    |--------------------------------------------------------------------------
    */
    'development' => [
        'debug_mode' => env('HR_DEBUG_MODE', false),
        'log_level' => env('HR_LOG_LEVEL', 'info'),
        'mock_data' => env('HR_MOCK_DATA', false),
        'test_mode' => env('HR_TEST_MODE', false),
        'demo_data' => env('HR_DEMO_DATA', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard Configuration
    |--------------------------------------------------------------------------
    */
    'dashboard' => [
        'default_widgets' => [
            'employee_count',
            'department_overview',
            'leave_requests',
            'performance_alerts',
            'attendance_summary',
            'payroll_status',
        ],
        'refresh_interval' => 300, // 5 minutes
        'max_widgets_per_row' => 4,
        'customizable' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Reporting Configuration
    |--------------------------------------------------------------------------
    */
    'reporting' => [
        'default_format' => 'pdf',
        'scheduled_reports' => true,
        'auto_export' => true,
        'export_formats' => ['pdf', 'excel', 'csv', 'json'],
        'max_report_rows' => 10000,
        'chart_types' => ['bar', 'line', 'pie', 'doughnut', 'area'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Mobile App Configuration
    |--------------------------------------------------------------------------
    */
    'mobile' => [
        'enabled' => true,
        'push_notifications' => true,
        'offline_mode' => true,
        'biometric_login' => true,
        'location_tracking' => false,
        'max_file_upload_size' => 5, // MB
    ],

    /*
    |--------------------------------------------------------------------------
    | API Configuration
    |--------------------------------------------------------------------------
    */
    'api' => [
        'enabled' => true,
        'version' => 'v1',
        'rate_limiting' => true,
        'max_requests_per_minute' => 60,
        'authentication' => 'jwt',
        'documentation' => true,
        'swagger_enabled' => true,
    ],
];
