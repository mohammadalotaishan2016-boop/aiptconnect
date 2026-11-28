@extends('hr::layouts.app')

@section('title', 'Create Attendance Record')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-plus text-primary me-2"></i>
                        Create Attendance Record
                    </h1>
                                                    <p class="text-muted mb-0">
                                    @if(auth()->user()->hrEmployee)
                                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                            Add a new attendance record for any employee
                                        @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                            Add a new attendance record for your team member
                                        @endif
                                    @else
                                        Add a new attendance record for an employee
                                    @endif
                                </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        @if(auth()->user()->hrEmployee->hr_role === 'manager')
                            <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @endif
                    @endif
                    <a href="{{ route('hr.attendances.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Attendance
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-clock me-2"></i>
                        Attendance Information
                    </h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('hr.attendances.store') }}" id="attendanceForm">
                        @csrf
                        
                        <div class="row">
                            <!-- Employee Selection -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                                    <select class="form-control @error('employee_id') is-invalid @enderror" 
                                            id="employee_id" name="employee_id" required>
                                        <option value="">Select Employee</option>
                                        @foreach($employees as $employee)
                                            <option value="{{ $employee->id }}" 
                                                {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                                {{ $employee->first_name }} {{ $employee->last_name }} 
                                                ({{ $employee->position->title ?? 'N/A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('employee_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Date -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date" class="form-label">Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control @error('date') is-invalid @enderror" 
                                           id="date" name="date" 
                                           value="{{ old('date', date('Y-m-d')) }}" 
                                           max="{{ date('Y-m-d') }}" required>
                                    @error('date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Check In Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="check_in_time" class="form-label">Check In Time</label>
                                    <input type="time" class="form-control @error('check_in_time') is-invalid @enderror" 
                                           id="check_in_time" name="check_in_time" 
                                           value="{{ old('check_in_time', '08:00') }}">
                                    @error('check_in_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Check Out Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="check_out_time" class="form-label">Check Out Time</label>
                                    <input type="time" class="form-control @error('check_out_time') is-invalid @enderror" 
                                           id="check_out_time" name="check_out_time" 
                                           value="{{ old('check_out_time', '17:00') }}">
                                    @error('check_out_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Break Start Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="break_start_time" class="form-label">Break Start Time</label>
                                    <input type="time" class="form-control @error('break_start_time') is-invalid @enderror" 
                                           id="break_start_time" name="break_start_time" 
                                           value="{{ old('break_start_time', '12:00') }}">
                                    @error('break_start_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Break End Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="break_end_time" class="form-label">Break End Time</label>
                                    <input type="time" class="form-control @error('break_end_time') is-invalid @enderror" 
                                           id="break_end_time" name="break_end_time" 
                                           value="{{ old('break_end_time', '13:00') }}">
                                    @error('break_end_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Status -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                    <select class="form-control @error('status') is-invalid @enderror" 
                                            id="status" name="status" required>
                                        <option value="">Select Status</option>
                                        <option value="present" {{ old('status') === 'present' ? 'selected' : '' }}>Present</option>
                                        <option value="absent" {{ old('status') === 'absent' ? 'selected' : '' }}>Absent</option>
                                        <option value="late" {{ old('status') === 'late' ? 'selected' : '' }}>Late</option>
                                        <option value="partial" {{ old('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                                        <option value="remote" {{ old('status') === 'remote' ? 'selected' : '' }}>Remote</option>
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Location -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="location" class="form-label">Location</label>
                                    <input type="text" class="form-control @error('location') is-invalid @enderror" 
                                           id="location" name="location" 
                                           value="{{ old('location', 'Office') }}" 
                                           placeholder="e.g., Office, Remote, Client Site">
                                    @error('location')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control @error('notes') is-invalid @enderror" 
                                      id="notes" name="notes" rows="3" 
                                      placeholder="Additional notes about the attendance record">{{ old('notes') }}</textarea>
                            @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Auto-calculated Fields (Read-only) -->
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Total Working Hours</label>
                                    <input type="text" class="form-control" id="total_working_hours_display" 
                                           readonly placeholder="Will be calculated">
                                    <input type="hidden" name="total_working_hours" id="total_working_hours">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Break Duration</label>
                                    <input type="text" class="form-control" id="break_duration_display" 
                                           readonly placeholder="Will be calculated">
                                    <input type="hidden" name="break_duration" id="break_duration">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label">Overtime Hours</label>
                                    <input type="text" class="form-control" id="overtime_hours_display" 
                                           readonly placeholder="Will be calculated">
                                    <input type="hidden" name="overtime_hours" id="overtime_hours">
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('hr.attendances.index') }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>
                                Cancel
                            </a>
                            <button type="submit" class="btn btn-primary" id="submitBtn">
                                <i class="fas fa-save me-2"></i>
                                Create Attendance Record
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('attendanceForm');
    const checkInTime = document.getElementById('check_in_time');
    const checkOutTime = document.getElementById('check_out_time');
    const breakStartTime = document.getElementById('break_start_time');
    const breakEndTime = document.getElementById('break_end_time');
    const status = document.getElementById('status');
    
    // Function to calculate working hours
    function calculateWorkingHours() {
        if (!checkInTime.value || !checkOutTime.value) {
            document.getElementById('total_working_hours_display').value = '';
            document.getElementById('total_working_hours').value = '';
            return;
        }
        
        const checkIn = new Date(`2000-01-01T${checkInTime.value}`);
        const checkOut = new Date(`2000-01-01T${checkOutTime.value}`);
        
        if (checkOut <= checkIn) {
            alert('Check-out time must be after check-in time');
            checkOutTime.value = '';
            return;
        }
        
        let totalMinutes = (checkOut - checkIn) / (1000 * 60);
        
        // Subtract break time if provided
        if (breakStartTime.value && breakEndTime.value) {
            const breakStart = new Date(`2000-01-01T${breakStartTime.value}`);
            const breakEnd = new Date(`2000-01-01T${breakEndTime.value}`);
            
            if (breakEnd > breakStart) {
                const breakMinutes = (breakEnd - breakStart) / (1000 * 60);
                totalMinutes -= breakMinutes;
            }
        }
        
        const totalHours = totalMinutes / 60;
        const breakDuration = breakStartTime.value && breakEndTime.value ? 
            ((new Date(`2000-01-01T${breakEndTime.value}`) - new Date(`2000-01-01T${breakStartTime.value}`)) / (1000 * 60)) / 60 : 0;
        
        // Calculate overtime (assuming 8-hour workday)
        const standardHours = 8;
        const overtimeHours = Math.max(0, totalHours - standardHours);
        
        // Update display fields
        document.getElementById('total_working_hours_display').value = totalHours.toFixed(2) + ' hours';
        document.getElementById('total_working_hours').value = totalHours.toFixed(2);
        
        document.getElementById('break_duration_display').value = breakDuration.toFixed(2) + ' hours';
        document.getElementById('break_duration').value = breakDuration.toFixed(2);
        
        document.getElementById('overtime_hours_display').value = overtimeHours.toFixed(2) + ' hours';
        document.getElementById('overtime_hours').value = overtimeHours.toFixed(2);
    }
    
    // Add event listeners for time calculations
    checkInTime.addEventListener('change', calculateWorkingHours);
    checkOutTime.addEventListener('change', calculateWorkingHours);
    breakStartTime.addEventListener('change', calculateWorkingHours);
    breakEndTime.addEventListener('change', calculateWorkingHours);
    
    // Auto-set status based on check-in time
    checkInTime.addEventListener('change', function() {
        if (this.value) {
            const checkInHour = parseInt(this.value.split(':')[0]);
            const checkInMinute = parseInt(this.value.split(':')[1]);
            
            if (checkInHour > 8 || (checkInHour === 8 && checkInMinute > 15)) {
                status.value = 'late';
            } else {
                status.value = 'present';
            }
        }
    });
    
    // Form validation
    form.addEventListener('submit', function(e) {
        const employeeId = document.getElementById('employee_id').value;
        const date = document.getElementById('date').value;
        const status = document.getElementById('status').value;
        
        if (!employeeId || !date || !status) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }
        
        // Check if date is not in the future
        const selectedDate = new Date(date);
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        
        if (selectedDate > today) {
            e.preventDefault();
            alert('Attendance date cannot be in the future.');
            return false;
        }
        
        // Check if check-out time is after check-in time
        if (checkInTime.value && checkOutTime.value) {
            const checkIn = new Date(`2000-01-01T${checkInTime.value}`);
            const checkOut = new Date(`2000-01-01T${checkOutTime.value}`);
            
            if (checkOut <= checkIn) {
                e.preventDefault();
                alert('Check-out time must be after check-in time.');
                return false;
            }
        }
    });
});
</script>

<style>
.form-label {
    font-weight: 600;
    color: #374151;
}

.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

.btn {
    font-weight: 500;
}

.invalid-feedback {
    font-size: 0.875rem;
}
</style>
@endsection
