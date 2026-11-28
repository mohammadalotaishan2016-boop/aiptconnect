@extends("hr::layouts.app")

@section('title', 'Edit Attendance')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-clock me-2"></i>
                        Edit Attendance Record
                    </h1>
                    <p class="text-muted mb-0">Update attendance information for {{ $attendance->employee->first_name }} {{ $attendance->employee->last_name }}</p>
                </div>
                <div>
                    <a href="{{ route('hr.attendances.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-edit me-2"></i>Attendance Information
                    </h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.attendances.update', $attendance->id) }}" method="POST" id="attendanceForm">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <!-- Employee Selection -->
                            <div class="col-md-6 mb-3">
                                <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                                <select class="form-select @error('employee_id') is-invalid @enderror" id="employee_id" name="employee_id" required>
                                    <option value="">Select Employee</option>
                                    @foreach($employees as $employee)
                                        <option value="{{ $employee->id }}" {{ old('employee_id', $attendance->employee_id) == $employee->id ? 'selected' : '' }}>
                                            {{ $employee->first_name }} {{ $employee->last_name }} ({{ $employee->employee_id }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Date -->
                            <div class="col-md-6 mb-3">
                                <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                                <input type="date" class="form-control @error('date') is-invalid @enderror" 
                                       id="date" name="date" value="{{ old('date', $attendance->date) }}" required>
                                @error('date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Check In Time -->
                            <div class="col-md-6 mb-3">
                                <label for="check_in_time" class="form-label">Check In Time <span class="text-danger">*</span></label>
                                <input type="time" class="form-control @error('check_in_time') is-invalid @enderror" 
                                       id="check_in_time" name="check_in_time" 
                                       value="{{ old('check_in_time', $attendance->check_in_time) }}" required>
                                @error('check_in_time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Check Out Time -->
                            <div class="col-md-6 mb-3">
                                <label for="check_out_time" class="form-label">Check Out Time</label>
                                <input type="time" class="form-control @error('check_out_time') is-invalid @enderror" 
                                       id="check_out_time" name="check_out_time" 
                                       value="{{ old('check_out_time', $attendance->check_out_time) }}">
                                @error('check_out_time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Break Start Time -->
                            <div class="col-md-6 mb-3">
                                <label for="break_start_time" class="form-label">Break Start Time</label>
                                <input type="time" class="form-control @error('break_start_time') is-invalid @enderror" 
                                       id="break_start_time" name="break_start_time" 
                                       value="{{ old('break_start_time', $attendance->break_start_time) }}">
                                @error('break_start_time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Break End Time -->
                            <div class="col-md-6 mb-3">
                                <label for="break_end_time" class="form-label">Break End Time</label>
                                <input type="time" class="form-control @error('break_end_time') is-invalid @enderror" 
                                       id="break_end_time" name="break_end_time" 
                                       value="{{ old('break_end_time', $attendance->break_end_time) }}">
                                @error('break_end_time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Status -->
                            <div class="col-md-6 mb-3">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required>
                                    <option value="">Select Status</option>
                                    <option value="present" {{ old('status', $attendance->status) == 'present' ? 'selected' : '' }}>Present</option>
                                    <option value="absent" {{ old('status', $attendance->status) == 'absent' ? 'selected' : '' }}>Absent</option>
                                    <option value="late" {{ old('status', $attendance->status) == 'late' ? 'selected' : '' }}>Late</option>
                                    <option value="early_departure" {{ old('status', $attendance->status) == 'early_departure' ? 'selected' : '' }}>Early Departure</option>
                                    <option value="overtime" {{ old('status', $attendance->status) == 'overtime' ? 'selected' : '' }}>Overtime</option>
                                    <option value="leave" {{ old('status', $attendance->status) == 'leave' ? 'selected' : '' }}>Leave</option>
                                    <option value="holiday" {{ old('status', $attendance->status) == 'holiday' ? 'selected' : '' }}>Holiday</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Work Location -->
                            <div class="col-md-6 mb-3">
                                <label for="work_location" class="form-label">Work Location</label>
                                <select class="form-select @error('work_location') is-invalid @enderror" id="work_location" name="work_location">
                                    <option value="">Select Location</option>
                                    <option value="office" {{ old('work_location', $attendance->work_location) == 'office' ? 'selected' : '' }}>Office</option>
                                    <option value="remote" {{ old('work_location', $attendance->work_location) == 'remote' ? 'selected' : '' }}>Remote</option>
                                    <option value="field" {{ old('work_location', $attendance->work_location) == 'field' ? 'selected' : '' }}>Field</option>
                                    <option value="client_site" {{ old('work_location', $attendance->work_location) == 'client_site' ? 'selected' : '' }}>Client Site</option>
                                </select>
                                @error('work_location')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row">
                            <!-- Total Work Hours -->
                            <div class="col-md-4 mb-3">
                                <label for="total_work_hours" class="form-label">Total Work Hours</label>
                                <input type="number" step="0.01" class="form-control @error('total_work_hours') is-invalid @enderror" 
                                       id="total_work_hours" name="total_work_hours" 
                                       value="{{ old('total_work_hours', $attendance->total_work_hours) }}">
                                @error('total_work_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Overtime Hours -->
                            <div class="col-md-4 mb-3">
                                <label for="overtime_hours" class="form-label">Overtime Hours</label>
                                <input type="number" step="0.01" class="form-control @error('overtime_hours') is-invalid @enderror" 
                                       id="overtime_hours" name="overtime_hours" 
                                       value="{{ old('overtime_hours', $attendance->overtime_hours) }}">
                                @error('overtime_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Late Minutes -->
                            <div class="col-md-4 mb-3">
                                <label for="late_minutes" class="form-label">Late Minutes</label>
                                <input type="number" class="form-control @error('late_minutes') is-invalid @enderror" 
                                       id="late_minutes" name="late_minutes" 
                                       value="{{ old('late_minutes', $attendance->late_minutes) }}">
                                @error('late_minutes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" 
                                      id="notes" name="notes" rows="3" 
                                      placeholder="Additional notes about this attendance record">{{ old('notes', $attendance->notes) }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary" onclick="history.back()">
                                <i class="fas fa-times me-2"></i>
                                Cancel
                            </button>
                            <div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>
                                    Update Attendance
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
$(document).ready(function() {
    // Form validation
    $('#attendanceForm').submit(function(e) {
        const checkInTime = $('#check_in_time').val();
        const checkOutTime = $('#check_out_time').val();
        const breakStartTime = $('#break_start_time').val();
        const breakEndTime = $('#break_end_time').val();
        
        let isValid = true;

        // Validate check out time is after check in time
        if (checkOutTime && checkInTime && checkOutTime <= checkInTime) {
            alert('Check out time must be after check in time.');
            isValid = false;
        }

        // Validate break end time is after break start time
        if (breakEndTime && breakStartTime && breakEndTime <= breakStartTime) {
            alert('Break end time must be after break start time.');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
        }
    });

    // Auto-calculate work hours when times change
    function calculateWorkHours() {
        const checkIn = $('#check_in_time').val();
        const checkOut = $('#check_out_time').val();
        const breakStart = $('#break_start_time').val();
        const breakEnd = $('#break_end_time').val();

        if (checkIn && checkOut) {
            const checkInTime = new Date(`2000-01-01T${checkIn}`);
            const checkOutTime = new Date(`2000-01-01T${checkOut}`);
            let totalMinutes = (checkOutTime - checkInTime) / (1000 * 60);

            // Subtract break time if provided
            if (breakStart && breakEnd) {
                const breakStartTime = new Date(`2000-01-01T${breakStart}`);
                const breakEndTime = new Date(`2000-01-01T${breakEnd}`);
                const breakMinutes = (breakEndTime - breakStartTime) / (1000 * 60);
                totalMinutes -= breakMinutes;
            }

            const totalHours = totalMinutes / 60;
            $('#total_work_hours').val(totalHours.toFixed(2));
        }
    }

    $('#check_in_time, #check_out_time, #break_start_time, #break_end_time').on('change', calculateWorkHours);
});
</script>
@endpush
@endsection
