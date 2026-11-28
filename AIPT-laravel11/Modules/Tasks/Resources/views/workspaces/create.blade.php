@extends('tasks::layouts.app')

@section('title', 'New workspace')

@section('content')
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('tasks.workspaces.index') }}" class="text-muted me-3"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="mb-0">New workspace</h2>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <form method="post" action="{{ route('tasks.workspaces.store') }}" class="tk-card tk-card-padded">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Name</label>
                    <input type="text" name="name" class="form-control" required maxlength="150" placeholder="e.g. Trademarks Operations">
                </div>
                <div class="mb-3">
                    <label class="form-label">Description (optional)</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="What lives here?"></textarea>
                </div>
                <div class="row g-2">
                    <div class="col-sm-6">
                        <label class="form-label">Color</label>
                        <input type="color" name="color" class="form-control form-control-color" value="#0d6efd">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label">Icon class (FA)</label>
                        <input type="text" name="icon" class="form-control" placeholder="fa-folder">
                    </div>
                </div>
                <div class="text-end mt-4">
                    <a href="{{ route('tasks.workspaces.index') }}" class="btn-tk-ghost">Cancel</a>
                    <button class="btn-tk">Create workspace</button>
                </div>
            </form>
        </div>
        <div class="col-lg-5">
            <div class="tk-card tk-card-padded">
                <h6 class="mb-2"><i class="fa-solid fa-lightbulb text-warning me-1"></i> Tips</h6>
                <ul class="text-muted small ps-3 mb-0">
                    <li>Each workspace gets its own Kanban columns and tags.</li>
                    <li>Tasks can be linked or spawn records in TradeMarks, Patent, Litigation, Accounting, HR, and TeamWatch.</li>
                    <li>Add team members from <em>Settings</em> after creation.</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
