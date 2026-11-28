<?php

return [
    'name' => 'Patent',

    'annual_fee_reminders' => [
        'enabled' => env('PATENT_ANNUAL_FEE_REMINDERS', true),
        // Each open fee is announced once when it enters a window (days before its due date).
        'days_before' => [90, 30, 7],
        // Warn this many days before a grace period ends or an overdue penalty tier rises.
        'warning_days' => 7,
        // Fees listed in the notification text; the full list is kept in the event metadata.
        'message_items' => 8,
    ],
];
