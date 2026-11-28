@extends('taskops::layouts.master')

@section('title', 'Responsibilities')

@section('content')
<div class="content-wrapper" style="background: transparent;">
    <section class="content pt-3">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h4 mb-1">Responsibilities</h1>
                    <div class="text-ops-muted small">{{ $employeeUser->name }} (User #{{ $employeeUser->id }})</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('taskops.work-items.index') }}" class="btn btn-sm btn-outline-light">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                    @if(auth()->id() && (int) $employeeUser->manger_id === (int) auth()->id())
                        <a href="{{ route('taskops.responsibilities.weekly', $employeeUser) }}" class="btn btn-sm btn-info">
                            <i class="fas fa-clipboard-check me-1"></i> Weekly evaluation
                        </a>
                    @endif
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="row">
                <div class="col-lg-4">
                    <div class="card taskops-card">
                        <div class="card-header">
                            <strong>Add responsibility</strong>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('taskops.responsibilities.store', $employeeUser) }}">
                                @csrf
                                <div class="form-group">
                                    <label>Title</label>
                                    <input name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title') }}" required>
                                    @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="description" rows="4" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="form-row">
                                    <div class="form-group col-6">
                                        <label>Weight</label>
                                        <input name="weight" type="number" min="1" max="100" class="form-control @error('weight') is-invalid @enderror" value="{{ old('weight') }}">
                                        @error('weight')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="form-group col-6">
                                        <label>Active</label>
                                        <select name="is_active" class="form-control @error('is_active') is-invalid @enderror">
                                            <option value="1" {{ old('is_active', '1') === '1' ? 'selected' : '' }}>Yes</option>
                                            <option value="0" {{ old('is_active') === '0' ? 'selected' : '' }}>No</option>
                                        </select>
                                        @error('is_active')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                <button class="btn btn-primary btn-sm">
                                    <i class="fas fa-plus me-1"></i> Add
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8">
                    <div class="card taskops-card">
                        <div class="card-header">
                            <strong>Current responsibilities</strong>
                        </div>
                        <div class="card-body">
                            @if($responsibilities->count() === 0)
                                <div class="text-ops-muted">No responsibilities yet.</div>
                            @else
                                <div class="table-responsive">
                                    <table class="table table-sm table-dark">
                                        <thead>
                                            <tr>
                                                <th>Title</th>
                                                <th class="text-center" style="width:80px;">Weight</th>
                                                <th class="text-center" style="width:90px;">Active</th>
                                                <th class="text-center" style="width:110px;">Evaluations</th>
                                                <th class="text-right" style="width:160px;">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($responsibilities as $r)
                                                <tr>
                                                    <td>
                                                        <strong>{{ $r->title }}</strong>
                                                        @if($r->description)
                                                            <div class="text-ops-muted small">{{ \Illuminate\Support\Str::limit($r->description, 160) }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="text-center">{{ $r->weight ?? '-' }}</td>
                                                    <td class="text-center">
                                                        @if($r->is_active)
                                                            <span class="badge badge-success">Yes</span>
                                                        @else
                                                            <span class="badge badge-secondary">No</span>
                                                        @endif
                                                    </td>
                                                    <td class="text-center">{{ $r->weekly_evaluations_count }}</td>
                                                    <td class="text-right">
                                                        <button class="btn btn-xs btn-outline-info" type="button" data-toggle="collapse" data-target="#edit-r-{{ $r->id }}">
                                                            Edit
                                                        </button>
                                                        <form class="d-inline" method="POST" action="{{ route('taskops.responsibilities.destroy', [$employeeUser, $r]) }}" onsubmit="return confirm('Delete this responsibility?')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button class="btn btn-xs btn-outline-danger">Delete</button>
                                                        </form>
                                                    </td>
                                                </tr>
                                                <tr class="collapse" id="edit-r-{{ $r->id }}">
                                                    <td colspan="5">
                                                        <form method="POST" action="{{ route('taskops.responsibilities.update', [$employeeUser, $r]) }}">
                                                            @csrf
                                                            @method('PUT')
                                                            <div class="form-row">
                                                                <div class="form-group col-md-5">
                                                                    <label>Title</label>
                                                                    <input name="title" class="form-control form-control-sm" value="{{ $r->title }}" required>
                                                                </div>
                                                                <div class="form-group col-md-2">
                                                                    <label>Weight</label>
                                                                    <input name="weight" type="number" min="1" max="100" class="form-control form-control-sm" value="{{ $r->weight }}">
                                                                </div>
                                                                <div class="form-group col-md-2">
                                                                    <label>Active</label>
                                                                    <select name="is_active" class="form-control form-control-sm">
                                                                        <option value="1" {{ $r->is_active ? 'selected' : '' }}>Yes</option>
                                                                        <option value="0" {{ ! $r->is_active ? 'selected' : '' }}>No</option>
                                                                    </select>
                                                                </div>
                                                                <div class="form-group col-md-12">
                                                                    <label>Description</label>
                                                                    <textarea name="description" rows="3" class="form-control form-control-sm">{{ $r->description }}</textarea>
                                                                </div>
                                                            </div>
                                                            <button class="btn btn-sm btn-primary">
                                                                <i class="fas fa-save me-1"></i> Save
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

