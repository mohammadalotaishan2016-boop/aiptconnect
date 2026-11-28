@extends('hr::layouts.app')

@section('title', 'Create Leave Balance')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Create Leave Balance</h1>
        <a href="{{ route('hr.leave-balances.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
    </div>

    <div class="card">
        <div class="card-body">
                <div class="alert alert-info small">
                    <i class="fas fa-info-circle"></i>
                    <strong>Annual leave</strong> is calculated automatically from the start of service (days earned month by month,
                    unused days carried over, approved requests). A total entered here is kept as an HR adjustment on top of the accrual,
                    and used days are recalculated.
                    <strong>Comp-off</strong>: enter the days granted (day for day).
                </div>
            <form method="POST" action="{{ route('hr.leave-balances.store') }}">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Employee</label>
                        <select name="employee_id" class="form-select" required>
                            <option value="">Select employee</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" @selected(old('employee_id') == $emp->id)>
                                    {{ $emp->employee_id }} - {{ $emp->first_name }} {{ $emp->last_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Leave Type</label>
                        <select name="leave_type" class="form-select" required>
                            @foreach($leaveTypes as $type)
                                <option value="{{ $type }}" @selected(old('leave_type') == $type)>{{ \Modules\HR\Entities\LeaveType::labelFor($type) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Year</label>
                        <select name="year" class="form-select" required>
                            @foreach($years as $year)
                                <option value="{{ $year }}" @selected(old('year', date('Y')) == $year)>{{ $year }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Total Days</label>
                        <input type="number" step="0.5" min="0" name="total_days" class="form-control"
                               value="{{ old('total_days') }}" placeholder="Auto (annual leave)">
                        <div class="form-text">Annual leave: leave empty to use the accrued days from hire date / insurance. A number here overrides it.</div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Used Days</label>
                        <input type="number" step="0.5" min="0" name="used_days" class="form-control"
                               value="{{ old('used_days', 0) }}" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Carried Over Days</label>
                        <input type="number" step="0.5" min="0" name="carried_over_days" class="form-control"
                               value="{{ old('carried_over_days', 0) }}">
                    </div>

                    <div class="col-md-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="mt-4">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-save me-2"></i>Create
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
