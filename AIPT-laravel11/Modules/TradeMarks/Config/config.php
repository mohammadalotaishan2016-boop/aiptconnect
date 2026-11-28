<?php

return [
    'name' => 'TradeMarks',
    
    /*
    |--------------------------------------------------------------------------
    | Module Settings
    |--------------------------------------------------------------------------
    |
    | Configuration settings for the Trademarks Management Module
    |
    */
    
    'version' => '1.0.0',
    'description' => 'Comprehensive Trademarks Management System',
    
    /*
    |--------------------------------------------------------------------------
    | Trademark Settings
    |--------------------------------------------------------------------------
    */
    
    'trademark' => [
        'logo_path' => 'public/TradeMarksLogo',
        'document_path' => 'public/TradeMarkDocuments',
        'default_renewal_period' => 10, // years
        'renewal_reminder_days' => 90, // days before renewal date
        'image_max_size' => 2048, // KB
        'allowed_image_types' => ['jpg', 'jpeg', 'png', 'gif', 'svg'],
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Pagination Settings
    |--------------------------------------------------------------------------
    */
    
    'pagination' => [
        'per_page' => 25,
        'max_per_page' => 100,
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Cache Settings
    |--------------------------------------------------------------------------
    */
    
    'cache' => [
        'enabled' => true,
        'ttl' => 300, // seconds (5 minutes)
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Export Settings
    |--------------------------------------------------------------------------
    */
    
    'export' => [
        'formats' => ['excel', 'pdf', 'csv'],
        'max_records' => 5000,
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Audit Log Settings
    |--------------------------------------------------------------------------
    */
    
    'audit' => [
        'enabled' => true,
        'retention_days' => 365, // Keep logs for 1 year
    ],
    
    /*
    |--------------------------------------------------------------------------
    | Notification Settings
    |--------------------------------------------------------------------------
    */
    
    'notifications' => [
        'enabled' => true,
        'channels' => ['database', 'mail'],
        'renewal_reminders' => true,
        'deadline_reminders' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket Files Access Control
    |--------------------------------------------------------------------------
    |
    | When enabled, managers (role manager / TradeMarks Manager / trademark-approve)
    | can access all ticket files regardless of per-file ACL.
    | Set to false if you want STRICT per-file ACL enforcement.
    |
    */
    'files' => [
        'manager_bypass_acl' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket Access Rules
    |--------------------------------------------------------------------------
    |
    | Some installations expect users with `trademark-list` to be able to view
    | any trademark ticket (while edit actions remain restricted).
    |
    | If you want to restrict viewing to only assigned/creator tickets for
    | non-managers, set this to true.
    |
    */
    'access' => [
        'restrict_view_to_assigned' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Instruction Sheet Trademark Filing
    |--------------------------------------------------------------------------
    */
    'instruction_sheet' => [
        'firm' => [
            'name' => 'AL-OTAISHAN INTELLECTUAL PROPERTY & TECHNOLOGY',
            'tagline' => 'Reliable & Competent West Asia and Africa Firm',
            'header_image' => 'images/branding/instruction-sheet-header.jpg',
            'address' => 'Office 10, Bldg. 03, South of MANARAT Al Riyadh School, Al EZDEHAR District, Exit (8), Riyadh, Saudi Arabia.',
            'mailing' => 'P.O. Box 241774, Riyadh 11333, Saudi Arabia',
            'phone' => '+966 11 454 4765',
            'website' => 'www.aiptlaw.com',
            'email' => 'info@aiptlaw.com',
        ],
        'types' => [
            'filing' => [
                'key' => 'filing',
                'label' => 'Trademark Filing',
                'pdf_title' => 'Instruction Sheet TRADEMARK FILING',
                'pdf_subtitle' => null,
                'default_notes' => '',
            ],
            'documents_for_use' => [
                'key' => 'documents_for_use',
                'label' => 'Submitting Documents for Use',
                'pdf_title' => 'Instruction Sheet Submitting Documents for Use',
                'pdf_subtitle' => null,
                'default_notes' => "a) Please proceed with the filing within 2 working days. If you are unable to do so within this period, please let us know the reason, so that we can explain the delay to our client.\n\nb) Regarding the invoice, please ensure that it includes only the official and professional fees agreed upon, without any additional or undisclosed charges.",
            ],
            'renewal' => [
                'key' => 'renewal',
                'label' => 'Trademark Renewal',
                'pdf_title' => 'INSTRUCTION SHEET',
                'pdf_subtitle' => 'TRADEMARK Renewal',
                'default_notes' => 'Should you need further assistance, please do not hesitate to contact us at any time.',
            ],
            'change_of_address' => [
                'key' => 'change_of_address',
                'label' => 'Trademark Change of Address',
                'pdf_title' => 'INSTRUCTION SHEET',
                'pdf_subtitle' => 'TRADEMARK Change of address',
                'default_notes' => 'Should you need further assistance, please do not hesitate to contact us at any time.',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Email Sync (CEO workflow) — provider: imap | microsoft
    |--------------------------------------------------------------------------
    |
    | Employees CC a dedicated mailbox when sending email. AIPT reads that inbox
    | and updates trademarks by AIPTref + email context.
    |
    | Recommended for Gmail / non-M365: TM_EMAIL_PROVIDER=imap
    | Recommended for Microsoft 365:     TM_EMAIL_PROVIDER=microsoft
    |
    */
    'email_sync' => [
        'enabled' => env('TM_EMAIL_SYNC_ENABLED', env('TM_MS_MAIL_ENABLED', false)),
        'provider' => env('TM_EMAIL_PROVIDER', 'imap'),
        'mailbox' => env('TM_EMAIL_MAILBOX', env('TM_MS_MAILBOX', '')),
        'monitor_cc_email' => env('TM_EMAIL_MONITOR_CC', env('TM_MS_MONITOR_CC_EMAIL', env('TM_EMAIL_MAILBOX', env('TM_MS_MAILBOX', '')))),
        'sync_interval_minutes' => (int) env('TM_EMAIL_SYNC_INTERVAL', env('TM_MS_SYNC_INTERVAL', 5)),
        'auto_apply' => env('TM_EMAIL_AUTO_APPLY', env('TM_MS_MAIL_AUTO_APPLY', true)),
        'auto_apply_min_confidence' => env('TM_EMAIL_AUTO_APPLY_CONFIDENCE', env('TM_MS_AUTO_APPLY_CONFIDENCE', 'medium')),

        /*
        | Status deadlines use the configured day offsets. Manual changes always
        | create a record; create_status_deadlines controls email-applied changes.
        | Records appear in the ticket's deadline and actions timelines.
        |
        | status_deadline_days: methode_id => days from the email (action) date to the deadline.
        | status_deadline_default_days: used for statuses not listed (null = use the action
        | date itself with no early reminder window).
        */
        'create_status_deadlines' => env('TM_EMAIL_CREATE_DEADLINES', true),
        'status_deadline_default_days' => env('TM_EMAIL_DEADLINE_DEFAULT_DAYS', null),
        'status_deadline_days' => [
            // Legacy deadline category codes (kept for compatibility)
            6 => 2,      // Filing / New Application
            118 => 90,   // Under Examination
            5 => 25,     // Under Publication
            8 => 30,     // Published
            113 => 25,   // Rejected
            1327 => 25,  // Under / Final Registration
            // Common full-status equivalents produced by the email analyzer
            7 => 2,      // Filed
            2645 => 25,  // Conditional Acceptance
            2676 => 30,  // Published
            2679 => 25,  // Registered
        ],
        'aiptref_patterns' => [
            '/\b(AIPT[\s\-\/]?\d{2,}[\w\-\/]*)\b/ui',
            '/\b(TM[\s\-\/]?\d{2,}[\w\-\/]*)\b/ui',
            '/\b([A-Z]{2,5}[\-\/]\d{3,}[\w\-\/]*)\b/u',
            '/\b(\d{4,}[\-\/][A-Z0-9]{2,}[\w\-\/]*)\b/ui',
        ],
        'filing_no_patterns' => [
            '/\bFILING\s*(?:NO|NUMBER|#|REF)\s*[:\.\-]?\s*([0-9][\w\-\/]{3,20})\b/ui',
            '/\bAPPLICATION\s*(?:NO|NUMBER|#|REF)\s*[:\.\-]?\s*([0-9][\w\-\/]{3,20})\b/ui',
        ],
        /*
         * High-priority phrase rules — evaluated before generic status-name substring matching.
         * Use methode / procedure names as in the DB (resolved to IDs at runtime).
         */
        'context_phrases' => [
            ['pattern' => '/\bacceptance\s+reports?\b/ui', 'methode' => 'Conditional Acceptance', 'label' => 'acceptance reports'],
            ['pattern' => '/\b(?:attached|enclosed|please\s+find).{0,80}\bacceptance\b/ui', 'methode' => 'Conditional Acceptance', 'label' => 'attached acceptance'],
            ['pattern' => '/\boffice\s+actions?\b/ui', 'methode' => 'Office Action', 'label' => 'office action'],
            ['pattern' => '/\bfiled\s+(?:the\s+)?applications?\b/ui', 'methode' => 'Filed', 'label' => 'filed application'],
            ['pattern' => '/\bregistration\s+certificates?\b/ui', 'methode' => 'Registered', 'label' => 'registration certificate'],
            ['pattern' => '/\b(?:has|was|have)\s+been\s+published\b/ui', 'methode' => 'Published', 'label' => 'has been published'],
            ['pattern' => '/\bpublished\s+in\s+(?:the\s+)?(?:official\s+)?gazette\b/ui', 'methode' => 'Published', 'label' => 'published in gazette'],
            ['pattern' => '/\bpublication\s+(?:notice|certificate)\b/ui', 'methode' => 'Published', 'label' => 'publication notice'],
            ['pattern' => '/\bofficial\s+gazette\s+publication\b/ui', 'methode' => 'Published', 'label' => 'official gazette publication'],
            ['pattern' => '/\binvoices?\s+for\s+publication\b/ui', 'methode' => 'Waiting for payment of publication fees', 'label' => 'invoice for publication'],
            ['pattern' => '/\bproceed\s+with\s+(?:the\s+)?publication\b/ui', 'methode' => 'Under Publication', 'label' => 'proceed with publication'],
        ],
        /*
         * Guarded statuses: generic substring match is disabled unless accept_if matches,
         * or unless no reject_if pattern matches (for statuses without accept_if list).
         */
        'status_guards' => [
            'Published' => [
                'reject_if' => [
                    '/\bshall\s+be\s+published\b/ui',
                    '/\bwill\s+be\s+published\b/ui',
                    '/\bto\s+be\s+published\b/ui',
                    '/\bproceed\s+with\s+(?:the\s+)?publication\b/ui',
                    '/\bconfirm\s+if\s+you\s+want\s+to\s+proceed\b/ui',
                    '/\binvoices?\s+for\s+publication\b/ui',
                ],
                'accept_if' => [
                    '/\b(?:has|was|have)\s+been\s+published\b/ui',
                    '/\bpublished\s+in\s+(?:the\s+)?(?:official\s+)?gazette\b/ui',
                    '/\bpublication\s+(?:notice|certificate)\b/ui',
                    '/\bthe\s+mark(?:\(s\))?\s+(?:has|was|have)\s+been\s+published\b/ui',
                ],
            ],
            'Under Publication' => [
                'reject_if' => [
                    '/\bacceptance\s+reports?\b/ui',
                ],
            ],
            'Registered' => [
                'reject_if' => [
                    '/\bwill\s+be\s+(?:legally\s+)?registered\b/ui',
                    '/\bcertificates?\s+of\s+registration\s+will\s+be\b/ui',
                    '/\bdeadline\s+for\s+(?:final\s+)?registration\b/ui',
                ],
                'accept_if' => [
                    '/\bregistration\s+certificates?\b/ui',
                    '/\b(?:has|was|have)\s+been\s+(?:legally\s+)?registered\b/ui',
                    '/\bissued\s+(?:the\s+)?certificates?\s+of\s+registration\b/ui',
                ],
            ],
        ],
        'imap' => [
            'host' => env('TM_IMAP_HOST', 'imap.gmail.com'),
            'port' => (int) env('TM_IMAP_PORT', 993),
            'encryption' => env('TM_IMAP_ENCRYPTION', 'ssl'),
            'validate_cert' => env('TM_IMAP_VALIDATE_CERT', true),
            'username' => env('TM_IMAP_USERNAME', env('TM_EMAIL_MAILBOX', env('TM_MS_MAILBOX', ''))),
            'password' => env('TM_IMAP_PASSWORD'),
            'folder' => env('TM_IMAP_FOLDER', 'INBOX'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Microsoft Graph (only when TM_EMAIL_PROVIDER=microsoft)
    |--------------------------------------------------------------------------
    */
    'microsoft_mail' => [
        'enabled' => env('TM_MS_MAIL_ENABLED', false),
        'tenant_id' => env('TM_MS_TENANT_ID'),
        'client_id' => env('TM_MS_CLIENT_ID'),
        'client_secret' => env('TM_MS_CLIENT_SECRET'),
        'mailbox' => env('TM_MS_MAILBOX', ''),
        'monitor_cc_email' => env('TM_MS_MONITOR_CC_EMAIL', env('TM_MS_MAILBOX', '')),
        'graph_base_url' => env('TM_MS_GRAPH_BASE_URL', 'https://graph.microsoft.com/v1.0'),
        'sync_interval_minutes' => (int) env('TM_MS_SYNC_INTERVAL', 5),
        'auto_apply' => env('TM_MS_MAIL_AUTO_APPLY', true),
        'auto_apply_min_confidence' => env('TM_MS_AUTO_APPLY_CONFIDENCE', 'medium'),
        'aiptref_patterns' => [
            '/\b(AIPT[\s\-\/]?\d{2,}[\w\-\/]*)\b/ui',
            '/\b(TM[\s\-\/]?\d{2,}[\w\-\/]*)\b/ui',
            '/\b([A-Z]{2,5}[\-\/]\d{3,}[\w\-\/]*)\b/u',
            '/\b(\d{4,}[\-\/][A-Z0-9]{2,}[\w\-\/]*)\b/ui',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Statistics assistant
    |--------------------------------------------------------------------------
    | provider: auto (DeepSeek, then OpenAI, whichever key is set in config/services.php),
    | deepseek, openai, or none (built-in analyst only).
    */

    'statistics_assistant' => [
        'provider' => env('TM_STATS_AI_PROVIDER', 'auto'),
        'model' => env('TM_STATS_AI_MODEL'),
        'timeout' => (int) env('TM_STATS_AI_TIMEOUT', 45),
        'max_tokens' => (int) env('TM_STATS_AI_MAX_TOKENS', 900),
    ],
];
