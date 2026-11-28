<?php

return [
    'name' => 'Tasks',

    /*
    | When true, TasksDatabaseSeeder seeds demo task templates (e.g. sample checklist).
    | Leave false in production so templates only come from CRUD at /tasks/task-templates.
    */
    'seed_demo_templates' => env('TASKS_SEED_DEMO_TEMPLATES', false),

    /*
    | Default status columns seeded onto every new workspace.
    | category drives Kanban grouping and analytics: backlog, active, done.
    */
    'default_statuses' => [
        ['key' => 'backlog',      'label' => 'Backlog',     'color' => '#6c757d', 'category' => 'backlog', 'position' => 0],
        ['key' => 'todo',         'label' => 'To Do',       'color' => '#0dcaf0', 'category' => 'backlog', 'position' => 1],
        ['key' => 'in_progress',  'label' => 'In Progress', 'color' => '#0d6efd', 'category' => 'active',  'position' => 2],
        ['key' => 'in_review',    'label' => 'In Review',   'color' => '#6610f2', 'category' => 'active',  'position' => 3],
        ['key' => 'blocked',      'label' => 'Blocked',     'color' => '#dc3545', 'category' => 'active',  'position' => 4],
        ['key' => 'done',         'label' => 'Done',        'color' => '#198754', 'category' => 'done',    'position' => 5],
    ],

    'priorities' => [
        'low'      => ['label' => 'Low',      'color' => '#6c757d', 'rank' => 1],
        'normal'   => ['label' => 'Normal',   'color' => '#0d6efd', 'rank' => 2],
        'high'     => ['label' => 'High',     'color' => '#fd7e14', 'rank' => 3],
        'urgent'   => ['label' => 'Urgent',   'color' => '#dc3545', 'rank' => 4],
        'critical' => ['label' => 'Critical', 'color' => '#7f1d1d', 'rank' => 5],
    ],

    /*
    | Modules that tasks can sync (link / spawn) to.
    | Each entry maps a module alias to a syncer class.
    */
    'sync_targets' => [
        'trademarks' => [
            'label'  => 'TradeMarks',
            'icon'   => 'fa-trademark',
            'color'  => '#0d6efd',
            'syncer' => \Modules\Tasks\Services\Syncers\TradeMarksSyncer::class,
        ],
        'patent' => [
            'label'  => 'Patent',
            'icon'   => 'fa-microscope',
            'color'  => '#6610f2',
            'syncer' => \Modules\Tasks\Services\Syncers\PatentSyncer::class,
        ],
        'litigation' => [
            'label'  => 'Litigation',
            'icon'   => 'fa-gavel',
            'color'  => '#fd7e14',
            'syncer' => \Modules\Tasks\Services\Syncers\LitigationSyncer::class,
        ],
        'accounting' => [
            'label'  => 'Accounting',
            'icon'   => 'fa-file-invoice-dollar',
            'color'  => '#198754',
            'syncer' => \Modules\Tasks\Services\Syncers\AccountingSyncer::class,
        ],
        'hr' => [
            'label'  => 'HR',
            'icon'   => 'fa-users',
            'color'  => '#20c997',
            'syncer' => \Modules\Tasks\Services\Syncers\HRSyncer::class,
        ],
        'teamwatch' => [
            'label'  => 'TeamWatch',
            'icon'   => 'fa-eye',
            'color'  => '#0dcaf0',
            'syncer' => \Modules\Tasks\Services\Syncers\TeamWatchSyncer::class,
        ],
    ],

    /*
    | Storage disk for task attachments / chat / voice notes.
    | We default to 'public' (already configured) so files can be served.
    | Override with a private disk in production if you want signed downloads.
    */
    'storage_disk' => env('TASKS_STORAGE_DISK', 'public'),
    'storage_root' => 'tasks',

    /*
    | Realtime chat transport:
    | - ws: Laravel Echo + Pusher protocol (Soketi recommended)
    | - sse: legacy server-sent events endpoint
    */
    'chat' => [
        'transport' => env('TASKS_CHAT_TRANSPORT', 'ws'),
    ],

    /*
    | Reference generator for tasks. e.g. T-1042
    */
    'reference_prefix' => env('TASKS_REF_PREFIX', 'T'),

    /*
    | Pusher Beams support. Falls back to DB notifications + Pusher channels
    | if Beams keys are not configured.
    */
    'beams' => [
        'enabled' => env('TASKS_BEAMS_ENABLED', true),
    ],

    /*
    | Performance knobs.
    */
    'performance' => [
        'kanban_card_limit_per_column' => 200,
        'list_default_per_page'        => 50,
        'history_per_page'             => 30,
        'analytics_cache_ttl_seconds'  => 120,
    ],

    /*
    | Work-in-progress limit (open tasks) per employee.
    | Applied to primary assignee and co-assignees when assigning tasks.
    */
    'wip' => [
        'enabled' => env('TASKS_WIP_ENABLED', true),
        'default_limit' => (int) env('TASKS_WIP_DEFAULT_LIMIT', 5),
    ],
];
