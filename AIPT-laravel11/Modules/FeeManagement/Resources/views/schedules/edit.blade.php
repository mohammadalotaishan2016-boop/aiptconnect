@extends('feemanagement::layouts.master')

@section('title', 'Edit Fee Schedule')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-calendar-check"></i> Edit Fee Schedule</h2>
            <p class="text-muted mb-0">Update schedule: {{ $schedule->name }}</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.schedules.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form action="{{ route('feemanagement.schedules.update', $schedule->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="name" class="form-label">Schedule Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" 
                           id="name" name="name" value="{{ old('name', $schedule->name) }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6 mb-3">
                    <label for="code" class="form-label">Schedule Code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('code') is-invalid @enderror" 
                           id="code" name="code" value="{{ old('code', $schedule->code) }}" required>
                    @error('code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea class="form-control @error('description') is-invalid @enderror" 
                          id="description" name="description" rows="3">{{ old('description', $schedule->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="category_id" class="form-label">Category</label>
                    <select class="form-select @error('category_id') is-invalid @enderror" 
                            id="category_id" name="category_id">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $schedule->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label for="schedule_type" class="form-label">Schedule Type <span class="text-danger">*</span></label>
                    <select class="form-select @error('schedule_type') is-invalid @enderror" 
                            id="schedule_type" name="schedule_type" required>
                        <option value="standard" {{ old('schedule_type', $schedule->schedule_type) == 'standard' ? 'selected' : '' }}>Standard</option>
                        <option value="promotional" {{ old('schedule_type', $schedule->schedule_type) == 'promotional' ? 'selected' : '' }}>Promotional</option>
                        <option value="custom" {{ old('schedule_type', $schedule->schedule_type) == 'custom' ? 'selected' : '' }}>Custom</option>
                        <option value="contract" {{ old('schedule_type', $schedule->schedule_type) == 'contract' ? 'selected' : '' }}>Contract</option>
                    </select>
                    @error('schedule_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label for="client_id" class="form-label">Client (Optional)</label>
                    <select class="form-select @error('client_id') is-invalid @enderror" 
                            id="client_id" name="client_id">
                        <option value="">All Clients</option>
                        @foreach($clients as $client)
                            <option value="{{ $client->id }}" {{ old('client_id', $schedule->client_id) == $client->id ? 'selected' : '' }}>
                                {{ $client->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('client_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="valid_from" class="form-label">Valid From <span class="text-danger">*</span></label>
                    <input type="date" class="form-control @error('valid_from') is-invalid @enderror" 
                           id="valid_from" name="valid_from" value="{{ old('valid_from', $schedule->valid_from->format('Y-m-d')) }}" required>
                    @error('valid_from')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label for="valid_to" class="form-label">Valid To</label>
                    <input type="date" class="form-control @error('valid_to') is-invalid @enderror" 
                           id="valid_to" name="valid_to" value="{{ old('valid_to', $schedule->valid_to?->format('Y-m-d')) }}">
                    @error('valid_to')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4 mb-3">
                    <label for="priority" class="form-label">Priority</label>
                    <input type="number" class="form-control @error('priority') is-invalid @enderror" 
                           id="priority" name="priority" value="{{ old('priority', $schedule->priority) }}" min="0" max="100">
                    @error('priority')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mb-3">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" 
                           {{ old('is_active', $schedule->is_active) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">
                        Active
                    </label>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle"></i> Update Schedule
                </button>
                <a href="{{ route('feemanagement.schedules.index') }}" class="btn btn-secondary">
                    <i class="bi bi-x-circle"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>
@endsection

