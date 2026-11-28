@extends('hr::layouts.app')

@section('title', 'Edit Leave Type - ' . $leaveType->name_en)

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.leave-types.index') }}">Leave Types</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
                <h4 class="page-title">Edit Leave Type: {{ $leaveType->name_en }} <small class="text-muted">({{ $leaveType->code }})</small></h4>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('hr.leave-types.update', $leaveType) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name_en" class="form-label">Name (English) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name_en" name="name_en" value="{{ old('name_en', $leaveType->name_en) }}" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="name_ar" class="form-label">الاسم (عربي) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="name_ar" name="name_ar" dir="rtl" value="{{ old('name_ar', $leaveType->name_ar) }}" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="category" class="form-label">Category</label>
                        <select class="form-select" id="category" name="category">
                            @foreach(\Modules\HR\Entities\LeaveType::CATEGORIES as $value => $label)
                                <option value="{{ $value }}" {{ old('category', $leaveType->category) === $value ? 'selected' : '' }}>{{ $label['en'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="balance_mode" class="form-label">Balance</label>
                        <select class="form-select" id="balance_mode" name="balance_mode">
                            @foreach([
                                'none' => 'No balance (per request / approval)',
                                'annual' => 'Annual balance (accrued monthly)',
                                'annual_deduct' => 'Deducted from the annual balance',
                                'granted' => 'Granted by HR (day for day)',
                            ] as $value => $label)
                                <option value="{{ $value }}" {{ old('balance_mode', $leaveType->balance_mode) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label for="day_count" class="form-label">Day counting</label>
                        <select class="form-select" id="day_count" name="day_count">
                            <option value="working" {{ old('day_count', $leaveType->day_count) === 'working' ? 'selected' : '' }}>Working days (no Fridays / official holidays)</option>
                            <option value="calendar" {{ old('day_count', $leaveType->day_count) === 'calendar' ? 'selected' : '' }}>Calendar days (consecutive)</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="max_per_request" class="form-label">Max per request</label>
                        <input type="number" class="form-control" id="max_per_request" name="max_per_request" min="1" value="{{ old('max_per_request', $leaveType->max_per_request) }}">
                        <small class="text-muted">Empty = no limit</small>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="max_per_request_unit" class="form-label">Unit</label>
                        <select class="form-select" id="max_per_request_unit" name="max_per_request_unit">
                            <option value="days" {{ old('max_per_request_unit', $leaveType->max_per_request_unit) === 'days' ? 'selected' : '' }}>Days</option>
                            <option value="months" {{ old('max_per_request_unit', $leaveType->max_per_request_unit) === 'months' ? 'selected' : '' }}>Months</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="yearly_cap" class="form-label">Max days per year</label>
                        <input type="number" class="form-control" id="yearly_cap" name="yearly_cap" min="0" step="0.5" value="{{ old('yearly_cap', $leaveType->yearly_cap) }}">
                        <small class="text-muted">e.g. 7 for casual leave</small>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="min_service_years" class="form-label">Min. years of service</label>
                        <input type="number" class="form-control" id="min_service_years" name="min_service_years" min="0" value="{{ old('min_service_years', $leaveType->min_service_years) }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label for="gender" class="form-label">Available to</label>
                        <select class="form-select" id="gender" name="gender">
                            <option value="" {{ old('gender', $leaveType->gender) === null ? 'selected' : '' }}>Everyone</option>
                            <option value="female" {{ old('gender', $leaveType->gender) === 'female' ? 'selected' : '' }}>Female employees</option>
                            <option value="male" {{ old('gender', $leaveType->gender) === 'male' ? 'selected' : '' }}>Male employees</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="sort_order" class="form-label">Sort order</label>
                        <input type="number" class="form-control" id="sort_order" name="sort_order" min="0" value="{{ old('sort_order', $leaveType->sort_order) }}">
                    </div>
                    <div class="col-md-6 mb-3 d-flex flex-wrap align-items-end gap-3">
                        @foreach([
                            'is_paid' => 'Paid',
                            'requires_attachment' => 'Attachment required',
                            'once_per_service' => 'Once per service',
                            'is_active' => 'Active',
                        ] as $field => $label)
                            <div class="form-check">
                                <input type="hidden" name="{{ $field }}" value="0">
                                <input class="form-check-input" type="checkbox" id="{{ $field }}" name="{{ $field }}" value="1"
                                       {{ old($field, $leaveType->$field) ? 'checked' : '' }}
                                       {{ $field === 'is_active' && $leaveType->code === \Modules\HR\Entities\LeaveType::ANNUAL ? 'disabled' : '' }}>
                                <label class="form-check-label" for="{{ $field }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="description_en" class="form-label">Details (English)</label>
                        <textarea class="form-control" id="description_en" name="description_en" rows="3">{{ old('description_en', $leaveType->description_en) }}</textarea>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="description_ar" class="form-label">التفاصيل (عربي)</label>
                        <textarea class="form-control" id="description_ar" name="description_ar" rows="3" dir="rtl">{{ old('description_ar', $leaveType->description_ar) }}</textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="{{ route('hr.leave-types.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
