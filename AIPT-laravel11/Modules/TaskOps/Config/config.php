<?php

return [
    'name' => 'TaskOps',
    'telegram_bot_token' => env('TASKOPS_TELEGRAM_BOT_TOKEN'),
    'telegram_default_chat_id' => env('TASKOPS_TELEGRAM_CHAT_ID'),

    /** User id for created_by on recurring runs when the series has no configured_by (legacy). */
    'recurring_system_user_id' => (int) env('TASKOPS_RECURRING_USER_ID', 1),

    /*
    | ERP work domains — one queue "slice" per business module.
    | Linked subjects auto-set domain; otherwise users pick or it stays "general".
    */
    'work_domains' => [
        'general' => 'General / cross-module',
        'trademarks' => 'TradeMarks',
        'patents' => 'Patents',
        'secretary' => 'Secretary',
        'litigation' => 'Litigation',
        'accounting' => 'Accounting',
        'hr' => 'HR',
        'fee_management' => 'Fee management',
        'client_portal' => 'Client portal',
    ],

    'statuses' => [
        'triage',
        'in_progress',
        'blocked',
        'review',
        'done',
        'cancelled',
    ],
    'priorities' => ['low', 'medium', 'high', 'urgent'],

    /** Open items with no update for this many days surface as “idle / stuck” on the hub. */
    'stuck_idle_days' => (int) env('TASKOPS_STUCK_IDLE_DAYS', 7),

    /** Flag items with this many or more assignee changes in activity log. */
    'reassign_alert_threshold' => (int) env('TASKOPS_REASSIGN_ALERT_THRESHOLD', 3),

    /** Kanban: warn in column header when card count exceeds this (soft limit only). */
    'kanban_column_soft_limit' => (int) env('TASKOPS_KANBAN_COLUMN_SOFT_LIMIT', 25),

    /**
     * Weekly responsibility evaluations: allow editing for N days after the evaluated week ends.
     * System admins (taskops-responsibility-manage) can override.
     */
    'responsibility_eval_edit_days' => (int) env('TASKOPS_RESP_EVAL_EDIT_DAYS', 14),

    /*
    | AI assistant — DeepSeek API only (DEEPSEEK_API_KEY).
    */
    'assistant' => [
        'enabled' => (bool) env('TASKOPS_ASSISTANT_ENABLED', true),
        'model' => env('TASKOPS_ASSISTANT_MODEL', 'deepseek-chat'),
        'max_tokens' => (int) env('TASKOPS_ASSISTANT_MAX_TOKENS', 1600),
        'temperature' => (float) env('TASKOPS_ASSISTANT_TEMPERATURE', 0.35),
        'max_history_turns' => (int) env('TASKOPS_ASSISTANT_MAX_HISTORY_TURNS', 8),
    ],
];
