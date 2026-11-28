@extends('taskops::layouts.master')

@section('title', 'Task templates')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 font-weight-bold mb-1">Task templates</h1>
        <p class="text-ops-muted small mb-0">Defaults by department, plus optional shared checklist and per-template dynamic checklist steps.</p>
        <p class="text-ops-muted small mb-0 mt-2">When creating a work item, users only see templates that are <strong>Active</strong> and either <strong>All departments</strong> or their own department. Users with <em>taskops-task-template-manage</em> see every active template there.</p>
    </div>
    @can('create', \Modules\TaskOps\Entities\TaskTemplate::class)
        <a href="{{ route('taskops.task-templates.create') }}" class="btn btn-light font-weight-bold">+ New template</a>
    @endcan
</div>

<div class="card taskops-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-light">
                <thead>
                    <tr class="text-ops-muted small">
                        <th class="pl-4">Name</th>
                        <th>Department</th>
                        <th>Default title</th>
                        <th>Due offset</th>
                        <th>Expected</th>
                        <th>Checklist</th>
                        <th>Assignee</th>
                        <th>Active</th>
                        <th>Recurring</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        <tr>
                            <td class="pl-4 font-weight-bold">{{ $row->name }}</td>
                            <td>{{ $row->department->department_name ?? 'All departments' }}</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($row->default_title, 48) }}</td>
                            <td class="small">
                                @if($row->due_relative_minutes)
                                    +{{ $row->due_relative_minutes }} min
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small">
                                @if($row->expected_duration_minutes)
                                    {{ $row->expected_duration_minutes }} min
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small">
                                @if($row->checklistTemplate)
                                    <span title="Shared checklist template">{{ $row->checklistTemplate->name }}</span>
                                @else
                                    —
                                @endif
                                @if(($row->checklist_lines_count ?? 0) > 0)
                                    <div class="text-ops-muted mt-1">+ {{ $row->checklist_lines_count }} dynamic step(s)</div>
                                @endif
                            </td>
                            <td>{{ $row->require_assignee ? 'Required' : 'Optional' }}</td>
                            <td>{{ $row->is_active ? 'Yes' : 'No' }}</td>
                            <td class="small">
                                @if($row->recurringSeries && $row->recurringSeries->is_active)
                                    <span class="badge badge-info">{{ $row->recurringSeries->frequency }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-right pr-3">
                                @can('update', $row)
                                    <a href="{{ route('taskops.task-templates.edit', $row) }}" class="btn btn-sm btn-outline-light">Edit</a>
                                @endcan
                                @can('delete', $row)
                                    <form method="post" action="{{ route('taskops.task-templates.destroy', $row) }}" class="d-inline" onsubmit="return confirm('Delete this template?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="pl-4 text-ops-muted py-4">No templates yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $items->links() }}</div>
    </div>
</div>
@endsection
