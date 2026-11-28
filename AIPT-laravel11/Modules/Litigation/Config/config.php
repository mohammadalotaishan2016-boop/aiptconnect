<?php

return [
    'name' => 'Litigation',

    // Users in this department are the litigation attorneys (assignee and report filter lists).
    'attorney_department_id' => (int) env('LITIGATION_ATTORNEY_DEPARTMENT_ID', 8),
];
