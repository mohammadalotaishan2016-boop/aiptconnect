@include('hr::audit-logs._list', [
    'title' => 'Audit logs: ' . \Illuminate\Support\Str::headline($modelType) . ' #' . $modelId . ($model ? '' : ' (record no longer exists)'),
])
