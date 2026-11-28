@extends('hr::layouts.app')

@section('title', 'Edit Employee - ' . $employee->first_name . ' ' . $employee->last_name)

@section('content')
<div class="container-fluid">
    @php
        $actorEmployee = auth()->user()?->hrEmployee;
        $isHrTeam = $actorEmployee && $actorEmployee->hr_role === 'hr_team';
        $lockDown = ! $isHrTeam;
        $editableFields = ['date_of_birth', 'email', 'phone'];
        $lockAttr = fn (string $name) => ($lockDown && !in_array($name, $editableFields, true)) ? 'disabled' : '';
    @endphp
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <h4 class="page-title">Edit Employee</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Edit Employee Information</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.employees.update', $employee) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        @if($lockDown)
                            <div class="alert alert-info">
                                You can only edit: <strong>Date of Birth</strong>, <strong>Hire Date</strong>, <strong>Email</strong>, and <strong>Phone</strong>.
                            </div>
                        @endif
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="user_id" class="form-label">User Account <span class="text-muted">(optional)</span></label>
                                    <select name="user_id" id="user_id" class="form-select @error('user_id') is-invalid @enderror" {{ $lockAttr('user_id') }}>
                                        <option value="">Select User Account</option>
                                        @foreach($users ?? [] as $user)
                                            <option value="{{ $user->id }}"
                                                {{ (string)old('user_id', $employee->user_id) === (string)$user->id ? 'selected' : '' }}
                                                data-linked="{{ $user->hrEmployee ? 'true' : 'false' }}">
                                                {{ $user->name }} ({{ $user->email }})
                                                @if($user->hrEmployee && $user->hrEmployee->id !== $employee->id)
                                                    ⚠️ Already Linked to {{ $user->hrEmployee->first_name }} {{ $user->hrEmployee->last_name }}
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="form-text text-muted">
                                        Link this employee to an existing user account for system access.
                                        <strong>Type to search</strong> through all {{ count($users ?? []) }} users.
                                        <br><span class="text-warning">Users marked with ⚠️ are already linked to existing HR employee records.</span>
                                    </small>
                                    @error('user_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="first_name" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" {{ $lockAttr('first_name') }}
                                           value="{{ old('first_name', $employee->first_name) }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="last_name" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" {{ $lockAttr('last_name') }}
                                           value="{{ old('last_name', $employee->last_name) }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="employee_id" class="form-label">Employee ID *</label>
                                    <input type="text" class="form-control" id="employee_id" name="employee_id" {{ $lockAttr('employee_id') }}
                                           value="{{ old('employee_id', $employee->employee_id) }}" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="email" name="email" {{ $lockAttr('email') }}
                                           value="{{ old('email', $employee->email) }}" >
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone</label>
                                    <input type="text" class="form-control" id="phone" name="phone" {{ $lockAttr('phone') }}
                                           value="{{ old('phone', $employee->phone) }}">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="nationality" class="form-label">Nationality</label>
                                    <input type="text" class="form-control" id="nationality" name="nationality" {{ $lockAttr('nationality') }}
                                           value="{{ old('nationality', $employee->nationality) }}" 
                                           placeholder="e.g., American, British, Egyptian">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="date_of_birth" class="form-label">Date of Birth</label>
                                    <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" {{ $lockAttr('date_of_birth') }}
                                           value="{{ old('date_of_birth', $employee->date_of_birth?->format('Y-m-d')) }}">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="image" class="form-label">Profile Image</label>
                                    <input type="file" class="form-control" id="image" name="image" accept="image/*" {{ $lockAttr('image') }}>
                                    @if($employee->image)
                                        <div class="mt-2">
                                            <img src="/public/employee_images/{{ $employee->image }}" alt="Current Image" 
                                                 class="img-thumbnail" style="max-width: 100px; max-height: 100px;"
                                                 onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($employee->first_name . ' ' . $employee->last_name) }}&color=7F9CF5&background=EBF4FF&size=100'">
                                            <small class="text-muted d-block">Current image</small>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="branch_id" class="form-label">Branch</label>
                                    <select class="form-select" id="branch_id" name="branch_id" {{ $lockAttr('branch_id') }}>
                                        <option value="">Select Branch</option>
                                        @foreach($branches as $branch)
                                            <option value="{{ $branch->id }}" 
                                                    {{ old('branch_id', $employee->branch_id) == $branch->id ? 'selected' : '' }}>
                                                {{ $branch->name }} @if($branch->is_head_office) (Head Office) @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="department_id" class="form-label">Department *</label>
                                    <select class="form-select" id="department_id" name="department_id" required {{ $lockAttr('department_id') }}>
                                        <option value="">Select Department</option>
                                        @foreach($departments as $department)
                                            <option value="{{ $department->id }}" 
                                                    {{ old('department_id', $employee->department_id) == $department->id ? 'selected' : '' }}>
                                                {{ $department->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="position_id" class="form-label">Position *</label>
                                    <select class="form-select" id="position_id" name="position_id" required {{ $lockAttr('position_id') }}>
                                        <option value="">Select Position</option>
                                        @foreach($positions as $position)
                                            <option value="{{ $position->id }}" 
                                                    {{ old('position_id', $employee->position_id) == $position->id ? 'selected' : '' }}>
                                                {{ $position->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="hr_role" class="form-label">HR Role *</label>
                                    <select class="form-select" id="hr_role" name="hr_role" required {{ $lockAttr('hr_role') }}>
                                        @include('hr::partials.hr-role-select-options', ['selected' => old('hr_role', $employee->hr_role)])
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="employment_status" class="form-label">Status *</label>
                                    <select class="form-select" id="employment_status" name="employment_status" required {{ $lockAttr('employment_status') }}>
                                        <option value="active" {{ old('employment_status', $employee->employment_status) == 'active' ? 'selected' : '' }}>Active</option>
                                        <option value="inactive" {{ old('employment_status', $employee->employment_status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                        <option value="terminated" {{ old('employment_status', $employee->employment_status) == 'terminated' ? 'selected' : '' }}>Terminated</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="employment_type" class="form-label">Employment Type *</label>
                                    <select class="form-select" id="employment_type" name="employment_type" required {{ $lockAttr('employment_type') }}>
                                        <option value="full_time" {{ old('employment_type', $employee->employment_type) == 'full_time' ? 'selected' : '' }}>Full Time</option>
                                        <option value="part_time" {{ old('employment_type', $employee->employment_type) == 'part_time' ? 'selected' : '' }}>Part Time</option>
                                        <option value="contract" {{ old('employment_type', $employee->employment_type) == 'contract' ? 'selected' : '' }}>Contract</option>
                                        <option value="internship" {{ old('employment_type', $employee->employment_type) == 'internship' ? 'selected' : '' }}>Internship</option>
                                        <option value="freelance" {{ old('employment_type', $employee->employment_type) == 'freelance' ? 'selected' : '' }}>Freelance</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="hire_date" class="form-label">Hire Date *</label>
                                    <input type="date" class="form-control" id="hire_date" name="hire_date" {{ $lockAttr('hire_date') }}
                                           value="{{ old('hire_date', $employee->hire_date?->format('Y-m-d')) }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="social_insurance_status" class="form-label">Social Insurance</label>
                                    <select class="form-select" id="social_insurance_status" name="social_insurance_status" {{ $lockAttr('social_insurance_status') }}>
                                        @foreach(\Modules\HR\Entities\Employee::socialInsuranceStatuses() as $value => $label)
                                            <option value="{{ $value }}" @selected(old('social_insurance_status', $employee->social_insurance_status ?? \Modules\HR\Entities\Employee::NOT_INSURED) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Drives the annual leave rate.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="base_salary" class="form-label">Base Salary <span class="text-danger">*</span></label>
                                    <input type="number" class="form-control" id="base_salary" name="base_salary" {{ $lockAttr('base_salary') }}
                                           value="{{ old('base_salary', $employee->base_salary) }}" step="0.01" min="0" required>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('hr.employees.show', $employee) }}" class="btn btn-secondary">
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                Update Employee
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<style>
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 38px;
    }
    .select2-container {
        width: 100% !important;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    $('#user_id').select2({
        theme: 'bootstrap-5',
        placeholder: 'Search for a user...',
        allowClear: true,
        width: '100%',
        matcher: function(params, data) {
            if ($.trim(params.term) === '') {
                return data;
            }
            if (typeof data.text === 'undefined') {
                return null;
            }
            var normalizeSpaces = function(str) {
                return str.replace(/\s+/g, ' ').trim();
            };
            var searchTerm = normalizeSpaces(params.term.toLowerCase());
            var text = normalizeSpaces(data.text.toLowerCase());
            var searchWords = searchTerm.split(' ');
            var allWordsMatch = searchWords.every(function(word) {
                return text.indexOf(word) > -1;
            });
            if (text.indexOf(searchTerm) > -1 || allWordsMatch) {
                return data;
            }
            return null;
        }
    });
});
</script>
@endpush
