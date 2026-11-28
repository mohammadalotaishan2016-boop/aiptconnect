@extends('taskops::layouts.master')

@section('title', 'Edit '.$workItem->reference)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 font-weight-bold mb-4">Edit {{ $workItem->reference }}</h1>
        <form method="post" action="{{ route('taskops.work-items.update', $workItem) }}" class="taskops-card p-4">
            @csrf
            @method('PUT')
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" class="form-control bg-dark text-light border-secondary" value="{{ old('title', $workItem->title) }}" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4" class="form-control bg-dark text-light border-secondary">{{ old('description', $workItem->description) }}</textarea>
            </div>
            <div class="form-group">
                <label>Work domains (ERP modules)</label>
                @php
                    $wdEdit = old('work_domains', $workItem->workDomains->pluck('domain')->all());
                    if (! is_array($wdEdit)) {
                        $wdEdit = [$wdEdit];
                    }
                @endphp
                <div class="d-flex flex-wrap">
                    @foreach($workDomains as $key => $label)
                        <div class="form-check form-check-inline">
                            <input type="checkbox" name="work_domains[]" value="{{ $key }}" class="form-check-input" id="wd-edit-{{ $key }}"
                                @checked(in_array($key, $wdEdit, true))>
                            <label class="form-check-label" for="wd-edit-{{ $key }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Priority</label>
                    <select name="priority" class="form-control bg-dark text-light border-secondary">
                        @foreach(config('taskops.priorities', []) as $p)
                            <option value="{{ $p }}" @selected(old('priority', $workItem->priority)==$p)>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label>Due</label>
                    <input type="datetime-local" name="due_at" class="form-control bg-dark text-light border-secondary"
                           value="{{ old('due_at', $workItem->due_at?->format('Y-m-d\TH:i')) }}">
                </div>
            </div>
            <div class="form-group">
                <label>Expected time (minutes)</label>
                <input type="number" name="expected_duration_minutes" class="form-control bg-dark text-light border-secondary" min="1" max="525600"
                       value="{{ old('expected_duration_minutes', $workItem->expected_duration_minutes) }}" placeholder="Optional">
                <small class="text-ops-muted">Rough estimate for this task; used to compare with logged time.</small>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Linked subject</label>
                    <select name="subject_type" class="form-control bg-dark text-light border-secondary">
                        <option value="">—</option>
                        @php $st = old('subject_type', $workItem->subject_type); @endphp
                        <option value="trademark_ticket" @selected($st=='trademark_ticket')>Trademark</option>
                        <option value="patent_ticket" @selected($st=='patent_ticket')>Patent</option>
                        <option value="secretary_ticket" @selected($st=='secretary_ticket')>Secretary ticket</option>
                        <option value="litigation_case" @selected($st=='litigation_case')>Litigation case</option>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label>Subject ID</label>
                    <input type="number" name="subject_id" class="form-control bg-dark text-light border-secondary" value="{{ old('subject_id', $workItem->subject_id) }}" min="1">
                </div>
            </div>
            <button type="submit" class="btn btn-light font-weight-bold">Save</button>
            <a href="{{ route('taskops.work-items.show', $workItem) }}" class="btn btn-link text-ops-muted">Back</a>
        </form>
    </div>
</div>
@endsection
