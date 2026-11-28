<?php

return [
    /**
     * Pending trademarks table columns.
     *
     * You can override the visible columns order without code changes by setting:
     *   TM_PENDING_COLUMNS=logo,reference,trademark_name,client,country,class,filing_no,filing_date,renewal_date,procedure,tm_status,actions
     *
     * Unknown keys will be ignored.
     */
    'pending_columns' => [
        /**
         * Presets (same idea as acc-transactions/pending-for-role):
         * controller picks a preset based on role/department; Blade renders it.
         *
         * You can adjust these presets in this config file (no Blade edits).
         */
        'presets' => [
            // Fallback
            'default' => [
                'logo',
                'reference',
                'trademark_name',
                'client',
                'country',
                'class',
                'filing_no',
                'filing_date',
                'renewal_date',
                'procedure',
                'tm_status',
                'actions',
            ],

            // Example: managers see same as default (customize if needed)
            'manager' => [
                'logo',
                'reference',
                'trademark_name',
                'client',
                'country',
                'class',
                'filing_no',
                'filing_date',
                'renewal_date',
                'procedure',
                'tm_status',
                'actions',
            ],
        ],

        /**
         * Column metadata (labels/icons only; rendering is in the Blade view).
         */
        'meta' => [
            'logo' => ['label' => 'Logo', 'icon' => 'far fa-image', 'th_style' => 'width: 100px;', 'th_class' => 'text-center'],
            'reference' => ['label' => 'Reference', 'icon' => 'fas fa-hashtag', 'th_style' => 'width: 140px;'],
            'trademark_name' => ['label' => 'Trademark Name', 'icon' => 'fas fa-trademark'],
            'client' => ['label' => 'Client', 'icon' => 'fas fa-briefcase'],
            'country' => ['label' => 'Country', 'icon' => 'fas fa-globe', 'th_style' => 'width: 160px;'],
            'class' => ['label' => 'Class', 'icon' => 'fas fa-tag', 'th_style' => 'width: 90px;', 'th_class' => 'text-center'],
            'filing_no' => ['label' => 'Filing No', 'icon' => 'fas fa-file-signature', 'th_style' => 'width: 140px;'],
            'filing_date' => ['label' => 'Filing Date', 'icon' => 'far fa-calendar-check', 'th_style' => 'width: 150px;'],
            'renewal_date' => ['label' => 'Renewal Date', 'icon' => 'fas fa-redo', 'th_style' => 'width: 150px;'],
            'procedure' => ['label' => 'Procedure', 'icon' => 'fas fa-tasks', 'th_style' => 'width: 180px;'],
            'tm_status' => ['label' => 'TM Status', 'icon' => 'fas fa-info-circle', 'th_style' => 'width: 160px;'],
            'actions' => ['label' => 'Actions', 'icon' => 'fas fa-cog', 'th_style' => 'width: 200px;', 'th_class' => 'text-center'],
        ],
    ],
];

