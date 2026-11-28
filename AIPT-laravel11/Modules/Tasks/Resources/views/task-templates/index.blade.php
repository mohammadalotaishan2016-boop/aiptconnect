@extends('tasks::layouts.app')

@section('title', 'Task templates')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h2 class="mb-1">Task templates</h2>
            <p class="text-muted small mb-0">Defaults and checklists applied when someone creates a task from a template. Global templates apply to every workspace; workspace-scoped templates only appear in that workspace.</p>
        </div>
        @can('create', \Modules\Tasks\Entities\TaskTemplate::class)
            <a href="{{ route('tasks.task-templates.create') }}" class="btn-tk"><i class="fa-solid fa-plus me-1"></i> New template</a>
        @endcan
    </div>

    <div class="tk-card tk-card-padded p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr class="small text-muted text-uppercase">
                        <th class="ps-4">Name</th>
                        <th>Scope</th>
                        <th>Default title</th>
                        <th>Checklist</th>
                        <th>Priority</th>
                        <th>Active</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $row)
                        <tr>
                            <td class="ps-4 fw-semibold">{{ $row->name }}</td>
                            <td class="small">
                                @if($row->workspace_id === null)
                                    <span class="tk-chip">All workspaces</span>
                                @else
                                    {{ $row->workspace?->name ?? 'Workspace #'.$row->workspace_id }}
                                @endif
                            </td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($row->defaultTitle() ?? '—', 48) }}</td>
                            <td class="small">{{ $row->checklistStepCount() }} step(s)</td>
                            <td class="small">{{ $row->defaultPriority() ?? '—' }}</td>
                            <td>{{ $row->is_active ? 'Yes' : 'No' }}</td>
                            <td class="text-end pe-4">
                                @can('update', $row)
                                    <a href="{{ route('tasks.task-templates.edit', $row) }}" class="btn-tk-ghost btn-sm">Edit</a>
                                @endcan
                                @can('delete', $row)
                                    <form method="post" action="{{ route('tasks.task-templates.destroy', $row) }}" class="d-inline" onsubmit="return confirm('Delete this template?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="ps-4 py-5 text-muted">No templates yet. Create one to standardise recurring work (for example trademark filing).</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="p-3 border-top">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
