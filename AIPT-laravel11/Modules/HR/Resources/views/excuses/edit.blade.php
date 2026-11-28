@extends('hr::layouts.app')

@section('title', 'Edit Excuse')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-edit text-primary me-2"></i>
                        Edit Excuse
                    </h1>
                    <p class="text-muted mb-0">Update excuse request information</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('hr.excuses.show', $excuse) }}" class="btn btn-info">
                        <i class="fas fa-eye me-2"></i>
                        View Details
                    </a>
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                        <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Dashboard
                        </a>
                    @else
                        <a href="{{ route('hr.excuses.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>
                            Back to Excuses
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-edit me-2"></i>
                        Edit Excuse Details
                    </h6>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.excuses.update', $excuse) }}" method="POST" id="editExcuseForm">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <!-- Excuse Type -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="type" class="form-label">Excuse Type <span class="text-danger">*</span></label>
                                    <select class="form-control @error('type') is-invalid @enderror" 
                                            id="type" name="type" required>
                                        <option value="">Select Excuse Type</option>
                                        @foreach($excuseTypes as $value => $label)
                                            <option value="{{ $value }}" {{ old('type', $excuse->type) == $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('type')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Priority -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="priority" class="form-label">Priority</label>
                                    <select class="form-control @error('priority') is-invalid @enderror" 
                                            id="priority" name="priority">
                                        @foreach($priorities as $value => $label)
                                            <option value="{{ $value }}" {{ old('priority', $excuse->priority) == $value ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('priority')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Excuse Date -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                                                <label for="date" class="form-label">Excuse Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control @error('date') is-invalid @enderror" 
                                   id="date" name="date" 
                                   value="{{ old('date', $excuse->date ? $excuse->date->format('Y-m-d') : date('Y-m-d')) }}" 
                                   max="{{ date('Y-m-d') }}" required>
                            @error('date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                                </div>
                            </div>

                            <!-- Duration -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="duration_hours" class="form-label">Duration (Hours)</label>
                                    <input type="number" class="form-control @error('duration_hours') is-invalid @enderror" 
                                           id="duration_hours" name="duration_hours" 
                                           value="{{ old('duration_hours', $excuse->duration_hours) }}" 
                                           min="0.5" max="24" step="0.5" placeholder="e.g., 2.5">
                                    @error('duration_hours')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Start Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="start_time" class="form-label">Start Time</label>
                                    <input type="time" class="form-control @error('start_time') is-invalid @enderror" 
                                           id="start_time" name="start_time" 
                                           value="{{ old('start_time', $excuse->start_time ? \Carbon\Carbon::parse($excuse->start_time)->format('H:i') : '') }}">
                                    @error('start_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- End Time -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="end_time" class="form-label">End Time</label>
                                    <input type="time" class="form-control @error('end_time') is-invalid @enderror" 
                                           id="end_time" name="end_time" 
                                           value="{{ old('end_time', $excuse->end_time ? \Carbon\Carbon::parse($excuse->end_time)->format('H:i') : '') }}">
                                    @error('end_time')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Reason -->
                        <div class="mb-3">
                            <label for="reason" class="form-label">Reason <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('reason') is-invalid @enderror" 
                                      id="reason" name="reason" rows="4" 
                                      placeholder="Please provide a detailed reason for your excuse..." required>{{ old('reason', $excuse->reason) }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Supporting Documents -->
                        <div class="mb-3">
                            <label for="supporting_documents" class="form-label">Supporting Documents</label>
                            <textarea class="form-control @error('supporting_documents') is-invalid @enderror" 
                                      id="supporting_documents" name="supporting_documents" rows="3" 
                                      placeholder="List any supporting documents or evidence...">{{ old('supporting_documents', $excuse->supporting_documents) }}</textarea>
                            @error('supporting_documents')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Additional Notes -->
                        <div class="mb-3">
                            <label for="additional_notes" class="form-label">Additional Notes</label>
                            <textarea class="form-control @error('additional_notes') is-invalid @enderror" 
                                      id="additional_notes" name="additional_notes" rows="3" 
                                      placeholder="Any additional information or context...">{{ old('additional_notes', $excuse->additional_notes) }}</textarea>
                            @error('additional_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>
                                Update Excuse
                            </button>
                            <a href="{{ route('hr.excuses.show', $excuse) }}" class="btn btn-secondary">
                                <i class="fas fa-times me-2"></i>
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <!-- Current Status -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle me-2"></i>
                        Current Status
                    </h6>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        @if($excuse->status === 'pending')
                            <span class="badge bg-warning text-dark fs-6">
                                <i class="fas fa-clock me-1"></i>
                                Pending Review
                            </span>
                        @elseif($excuse->status === 'approved')
                            <span class="badge bg-success text-white fs-6">
                                <i class="fas fa-check-circle me-1"></i>
                                Approved
                            </span>
                        @elseif($excuse->status === 'rejected')
                            <span class="badge bg-danger text-white fs-6">
                                <i class="fas fa-times-circle me-1"></i>
                                Rejected
                            </span>
                        @endif
                    </div>
                    
                    <hr>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <h6 class="text-muted">Applied On</h6>
                            <p class="mb-0">{{ $excuse->created_at ? $excuse->created_at->format('M d, Y') : 'N/A' }}</p>
                        </div>
                        <div class="col-6">
                            <h6 class="text-muted">Last Updated</h6>
                            <p class="mb-0">{{ $excuse->updated_at ? $excuse->updated_at->format('M d, Y') : 'N/A' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Guidelines -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-info-circle me-2"></i>
                        Editing Guidelines
                    </h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Only pending excuses can be edited
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Provide clear and detailed reasons
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Include supporting documents if available
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Be accurate with dates and times
                        </li>
                        <li>
                            <i class="fas fa-check text-success me-2"></i>
                            Changes will be reviewed by your manager
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="fas fa-bolt me-2"></i>
                        Quick Actions
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('hr.excuses.show', $excuse) }}" class="btn btn-outline-info">
                            <i class="fas fa-eye me-2"></i>
                            View Details
                        </a>
                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                            <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-list me-2"></i>
                                Back to Dashboard
                            </a>
                        @else
                            <a href="{{ route('hr.excuses.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-list me-2"></i>
                                Back to List
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-calculate duration when start and end times are set
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    const durationInput = document.getElementById('duration_hours');

    function calculateDuration() {
        if (startTimeInput.value && endTimeInput.value) {
            const startTime = new Date(`2000-01-01T${startTimeInput.value}`);
            const endTime = new Date(`2000-01-01T${endTimeInput.value}`);
            
            if (endTime > startTime) {
                const diffMs = endTime - startTime;
                const diffHours = diffMs / (1000 * 60 * 60);
                durationInput.value = diffHours.toFixed(1);
            }
        }
    }

    startTimeInput.addEventListener('change', calculateDuration);
    endTimeInput.addEventListener('change', calculateDuration);

    // Form validation
    const form = document.getElementById('editExcuseForm');
    form.addEventListener('submit', function(e) {
        const excuseType = document.getElementById('excuse_type').value;
        const excuseDate = document.getElementById('date').value;
        const reason = document.getElementById('reason').value;

        if (!excuseType || !excuseDate || !reason.trim()) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }

        // Check if date is not in the future
        const selectedDate = new Date(excuseDate);
        const today = new Date();
        today.setHours(0, 0, 0, 0);

        if (selectedDate > today) {
            e.preventDefault();
            alert('Excuse date cannot be in the future.');
            return false;
        }
    });

    console.log('Excuse edit form loaded successfully');
});
</script>
@endpush
