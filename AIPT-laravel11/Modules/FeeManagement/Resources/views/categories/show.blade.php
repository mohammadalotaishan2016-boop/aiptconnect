@extends('feemanagement::layouts.master')

@section('title', 'View Category')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-folder"></i> {{ $category->name }}</h2>
            <p class="text-muted mb-0">
                <span class="badge bg-secondary">{{ $category->code }}</span>
                @if($category->is_active)
                    <span class="badge bg-success">Active</span>
                @else
                    <span class="badge bg-secondary">Inactive</span>
                @endif
            </p>
        </div>
        <div>
            <a href="{{ route('feemanagement.categories.edit', $category->id) }}" class="btn btn-warning">
                <i class="bi bi-pencil"></i> Edit
            </a>
            <a href="{{ route('feemanagement.categories.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Category Details</h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-6">
                        <strong>Name:</strong><br>
                        {{ $category->name }}
                    </div>
                    <div class="col-md-6">
                        <strong>Code:</strong><br>
                        <span class="badge bg-secondary">{{ $category->code }}</span>
                    </div>
                </div>

                @if($category->description)
                <div class="mb-3">
                    <strong>Description:</strong><br>
                    {{ $category->description }}
                </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <strong>Type:</strong><br>
                        @if($category->type == 'official')
                            <span class="badge bg-info">Official Fees Only</span>
                        @elseif($category->type == 'attorney')
                            <span class="badge bg-success">Attorney Fees Only</span>
                        @else
                            <span class="badge bg-primary">Both Types</span>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <strong>Display Order:</strong><br>
                        {{ $category->display_order }}
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Procedures in this Category</h5>
                    <span class="badge bg-primary">{{ $category->feeTypes->count() }}</span>
                </div>
            </div>
            <div class="card-body">
                @if($category->feeTypes->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Code</th>
                                    <th>Classification</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($category->feeTypes as $feeType)
                                <tr>
                                    <td>{{ $feeType->name }}</td>
                                    <td><span class="badge bg-secondary">{{ $feeType->code }}</span></td>
                                    <td>
                                        @if($feeType->classification == 'official')
                                            <span class="badge bg-info">Official</span>
                                        @else
                                            <span class="badge bg-success">Attorney</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($feeType->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('feemanagement.fee-types.show', $feeType->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-center text-muted my-3">No fee types in this category yet.</p>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Statistics</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Total Procedures:</strong><br>
                    <h3 class="mb-0">{{ $category->feeTypes->count() }}</h3>
                </div>
                <div class="mb-2">
                    <strong>Active Procedures:</strong><br>
                    <h3 class="mb-0 text-success">{{ $category->activeFeeTypes->count() }}</h3>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0">Metadata</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Created By:</strong><br>
                    {{ $category->creator->name ?? 'System' }}
                </div>
                <div class="mb-2">
                    <strong>Created At:</strong><br>
                    {{ $category->created_at->format('Y-m-d H:i') }}
                </div>
                @if($category->updater)
                <div>
                    <strong>Last Updated By:</strong><br>
                    {{ $category->updater->name }}
                </div>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('feemanagement.categories.edit', $category->id) }}" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Edit Category
                    </a>
                    <form action="{{ route('feemanagement.categories.destroy', $category->id) }}" method="POST" onsubmit="return confirmDelete(this)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger w-100">
                            <i class="bi bi-trash"></i> Delete Category
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
