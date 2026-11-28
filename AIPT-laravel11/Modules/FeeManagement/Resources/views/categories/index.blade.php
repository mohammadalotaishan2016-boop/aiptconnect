@extends('feemanagement::layouts.master')

@section('title', 'Fee Categories')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-folder"></i> Fee Categories</h2>
            <p class="text-muted mb-0">Organize fees into logical categories</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.categories.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Category
            </a>
        </div>
    </div>
</div>

<!-- Categories List -->
<div class="card">
    <div class="card-body">
        <div class="row">
            @forelse($categories ?? [] as $category)
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title mb-0">{{ $category->name }}</h5>
                            @if($category->is_active)
                                <span class="badge bg-success">Active</span>
                            @else
                                <span class="badge bg-secondary">Inactive</span>
                            @endif
                        </div>
                        <p class="text-muted small mb-2">
                            <span class="badge bg-secondary">{{ $category->code }}</span>
                        </p>
                        @if($category->description)
                            <p class="text-muted small">{{ Str::limit($category->description, 100) }}</p>
                        @endif
                        <hr>
                        <div class="d-flex justify-content-between text-muted small">
                            <span>
                                @if($category->type == 'official')
                                    <span class="badge bg-info">Official</span>
                                @elseif($category->type == 'attorney')
                                    <span class="badge bg-success">Attorney</span>
                                @else
                                    <span class="badge bg-primary">Both</span>
                                @endif
                            </span>
                            <span>{{ $category->fee_types_count ?? 0 }} fee types</span>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent">
                        <div class="btn-group btn-group-sm w-100">
                            <a href="{{ route('feemanagement.categories.show', $category->id) }}" class="btn btn-outline-primary">
                                <i class="bi bi-eye"></i> View
                            </a>
                            <a href="{{ route('feemanagement.categories.edit', $category->id) }}" class="btn btn-outline-warning">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <form action="{{ route('feemanagement.categories.destroy', $category->id) }}" method="POST" style="display:inline;" onsubmit="return confirmDelete(this)">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="text-center py-5">
                    <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                    <p class="text-muted mt-3">No fee categories found.</p>
                    <a href="{{ route('feemanagement.categories.create') }}" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Create First Category
                    </a>
                </div>
            </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

