@extends('tasks::layouts.app')

@section('title', 'Workspaces')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="mb-1">Workspaces</h2>
            <div class="text-muted small">A workspace is a project, team, or department's task space.</div>
        </div>
        <a href="{{ route('tasks.workspaces.create') }}" class="btn-tk"><i class="fa-solid fa-plus me-1"></i> New workspace</a>
    </div>

    <div class="row g-3">
        @forelse($workspaces as $ws)
            <div class="col-md-6 col-lg-4 col-xl-3">
                <a href="{{ route('tasks.board', $ws) }}" class="tk-card tk-card-padded d-block text-decoration-none" style="color: var(--tk-text);">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span style="display:inline-block; width:28px; height:28px; border-radius:8px; background: {{ $ws->color }}; color:#fff; text-align:center; line-height:28px;">
                            <i class="fa-solid fa-folder"></i>
                        </span>
                        <strong>{{ $ws->name }}</strong>
                    </div>
                    <div class="text-muted small mb-3" style="min-height:38px;">{{ $ws->description ? \Illuminate\Support\Str::limit($ws->description, 96) : 'No description.' }}</div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="tk-chip"><i class="fa-solid fa-list-check"></i> {{ $ws->open_tasks_count }} open</span>
                        <span class="text-muted small">Updated {{ $ws->updated_at->diffForHumans() }}</span>
                    </div>
                </a>
            </div>
        @empty
            <div class="col-12">
                <div class="tk-card tk-card-padded text-center py-5">
                    <i class="fa-solid fa-rocket fa-2x text-muted mb-2"></i>
                    <h5>No workspaces yet</h5>
                    <p class="text-muted">Create your first workspace to start organising tasks.</p>
                    <a href="{{ route('tasks.workspaces.create') }}" class="btn-tk">Create workspace</a>
                </div>
            </div>
        @endforelse
    </div>
@endsection
