{{--
  Usage: @include('taskops::components.create-work-item-button', ['subjectType' => 'trademark_ticket', 'subjectId' => $id])
  Optional: 'workDomain' => 'trademarks' — pre-selects that domain (with subject-derived domain on the create form).
--}}
@can('taskops-work-item-create')
    @php
        $wd = $workDomain ?? \Modules\TaskOps\Services\WorkDomainResolver::domainFromSubjectType($subjectType ?? null);
        $createQuery = array_filter([
            'subject_type' => $subjectType ?? null,
            'subject_id' => $subjectId ?? null,
            'work_domains' => $wd ? [$wd] : null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    @endphp
    <a href="{{ route('taskops.work-items.create', $createQuery) }}"
       class="btn btn-sm {{ $class ?? 'btn-outline-info' }}">
        <i class="fas fa-bolt me-1"></i> {{ $label ?? 'Operations task' }}
    </a>
@endcan
