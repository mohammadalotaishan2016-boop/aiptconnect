@php
    $level = \Modules\TaskOps\Support\TaskOpsSlaRisk::level($workItem);
@endphp
@if($level !== \Modules\TaskOps\Support\TaskOpsSlaRisk::NONE)
    @php
        $cls = match ($level) {
            \Modules\TaskOps\Support\TaskOpsSlaRisk::OVERDUE => 'badge-danger',
            \Modules\TaskOps\Support\TaskOpsSlaRisk::CRITICAL => 'badge-warning text-dark',
            \Modules\TaskOps\Support\TaskOpsSlaRisk::SOON => 'badge-info',
            \Modules\TaskOps\Support\TaskOpsSlaRisk::OK => 'badge-secondary',
            default => 'badge-secondary',
        };
        $text = \Modules\TaskOps\Support\TaskOpsSlaRisk::label($level);
    @endphp
    <span class="badge {{ $cls }} {{ $class ?? '' }}" title="Due date signal (open items)">{{ $text }}</span>
@endif
