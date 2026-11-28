@extends('hr::layouts.app')

@section('title', 'Leave Balances')

@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <style>
        /* Make Select2 match Bootstrap height */
        .select2-container .select2-selection--multiple {
            min-height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            margin-top: 6px;
        }
        .select2-container--default.select2-container--focus .select2-selection--multiple {
            border-color: #86b7fe;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
    </style>
@endpush

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Leave Balances</h1>
            <p class="text-muted mb-0">Manage annual leave balances per employee and leave type</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('hr.leave-balances.dashboard') }}" class="btn btn-outline-secondary">
                <i class="fas fa-chart-pie me-2"></i>Dashboard
            </a>
            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#bulkAddModal">
                    <i class="fas fa-users me-2"></i>Bulk Add Days
                </button>
                <a href="{{ route('hr.leave-balances.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>New Balance
                </a>
            @endif
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('hr.leave-balances.index') }}" class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Employee</label>
                    <select class="form-select" id="filter_employee_id" name="employee_id">
                        <option value="">All</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected(request('employee_id') == $emp->id)>
                                {{ $emp->employee_id }} - {{ $emp->first_name }} {{ $emp->last_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Year</label>
                    <select class="form-select" name="year">
                        <option value="">All</option>
                        @foreach($years as $year)
                            <option value="{{ $year }}" @selected(request('year') == $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Leave Type</label>
                    <select class="form-select" name="leave_type">
                        <option value="">All</option>
                        @foreach($leaveTypes as $type)
                            <option value="{{ $type }}" @selected(request('leave_type') == $type)>{{ \Modules\HR\Entities\LeaveType::labelFor($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" type="submit">
                        <i class="fas fa-filter me-2"></i>Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            @if($leaveBalances->count() === 0)
                <div class="text-center py-5">
                    <i class="fas fa-balance-scale fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No leave balances found</h5>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                        <tr>
                            <th>Employee</th>
                            <th>Department</th>
                            <th>Type</th>
                            <th>Year</th>
                            <th class="text-end">Total</th>
                            <th class="text-end">Used</th>
                            <th class="text-end">Remaining</th>
                            <th>Active</th>
                            <th class="text-end">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($leaveBalances as $balance)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $balance->employee?->first_name }} {{ $balance->employee?->last_name }}</div>
                                    <div class="text-muted small">{{ $balance->employee?->employee_id }}</div>
                                </td>
                                <td>{{ $balance->employee?->department?->name ?? 'N/A' }}</td>
                                <td><span class="badge bg-info">{{ \Modules\HR\Entities\LeaveType::labelFor($balance->leave_type) }}</span></td>
                                <td>{{ $balance->year }}</td>
                                <td class="text-end">{{ number_format((float)$balance->total_days, 2) }}</td>
                                <td class="text-end">{{ number_format((float)$balance->used_days, 2) }}</td>
                                <td class="text-end">
                                    <span class="badge {{ $balance->is_low ? 'bg-warning text-dark' : 'bg-success' }}">
                                        {{ number_format((float)$balance->computed_remaining_days, 2) }}
                                    </span>
                                </td>
                                <td>
                                    @if($balance->is_active)
                                        <span class="badge bg-success">Yes</span>
                                    @else
                                        <span class="badge bg-secondary">No</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="btn-group" role="group">
                                        <a class="btn btn-sm btn-info" title="View" href="{{ route('hr.leave-balances.show', $balance->id) }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                            <a class="btn btn-sm btn-warning" title="Edit" href="{{ route('hr.leave-balances.edit', $balance->id) }}">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form method="POST" action="{{ route('hr.leave-balances.destroy', $balance->id) }}"
                                                  onsubmit="return confirm('Delete this leave balance?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn-sm btn-danger" title="Delete" type="submit">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-center mt-3">
                    {{ $leaveBalances->links() }}
                </div>
            @endif
        </div>
    </div>
</div>

@if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
<!-- Bulk Add Modal -->
<div class="modal fade" id="bulkAddModal" tabindex="-1" aria-labelledby="bulkAddModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bulkAddModalLabel">
                    <i class="fas fa-users me-2"></i>Bulk Add Days
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="bulkAddForm">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Add days to selected employees’ leave balances for the selected leave type and year.
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Employees <span class="text-danger">*</span></label>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="1" id="bulk_all_employees" name="all_employees" checked>
                            <label class="form-check-label" for="bulk_all_employees">
                                All active employees
                            </label>
                        </div>

                        <div id="bulk_employee_picker" class="d-none">
                            <select class="form-select" id="bulk_employee_ids" name="employee_ids[]" multiple>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">
                                        {{ $emp->employee_id }} - {{ $emp->first_name }} {{ $emp->last_name }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">Select one or more employees (leave empty to add to none).</small>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="bulk_leave_type" class="form-label">Leave Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="bulk_leave_type" name="leave_type" required>
                            <option value="">Select Leave Type</option>
                            @foreach(\Modules\HR\Entities\LeaveType::allByCode()->whereIn('balance_mode', ['annual', 'granted']) as $balanceType)
                                <option value="{{ $balanceType->code }}">{{ $balanceType->display_name }}</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Annual: days are added on top of the monthly accrual. Comp-off: day-for-day grant.</small>
                    </div>

                    <div class="mb-3 d-none" id="bulk_egypt_holiday_wrap">
                        <label for="bulk_egypt_holiday" class="form-label">Egypt Annual Vacation (optional)</label>
                        <select class="form-select" id="bulk_egypt_holiday" name="egypt_holiday">
                            <option value="">Select holiday (optional)</option>
                            <option value="Coptic Christmas Day | عيد الميلاد المجيد">Coptic Christmas Day (عيد الميلاد المجيد)</option>
                            <option value="Jan 25th Revolution | ثورة ٢٥ يناير / عيد الشرطة">Jan 25th Revolution (ثورة ٢٥ يناير / عيد الشرطة)</option>
                            <option value="Eid Al-Fitr Eve | وقفة عيد الفطر">Eid Al-Fitr Eve (وقفة عيد الفطر)</option>
                            <option value="First Day of Eid Al-Fitr | أول يوم عيد الفطر">First Day of Eid Al-Fitr (أول يوم عيد الفطر)</option>
                            <option value="Second Day of Eid Al-Fitr | ثاني يوم عيد الفطر">Second Day of Eid Al-Fitr (ثاني يوم عيد الفطر)</option>
                            <option value="Third Day of Eid Al-Fitr | ثالث يوم عيد الفطر">Third Day of Eid Al-Fitr (ثالث يوم عيد الفطر)</option>
                            <option value="Sham El-Nessim | شم النسيم">Sham El-Nessim (شم النسيم)</option>
                            <option value="Sinai Liberation Day | عيد تحرير سيناء">Sinai Liberation Day (عيد تحرير سيناء)</option>
                            <option value="Labor Day | عيد العمال">Labor Day (عيد العمال)</option>
                            <option value="Arafat Day (Eid Eve) | وقفة عيد الأضحى (عرفات)">Arafat Day (Eid Eve) (وقفة عيد الأضحى (عرفات))</option>
                            <option value="First Day of Eid Al-Adha | أول يوم عيد الأضحى">First Day of Eid Al-Adha (أول يوم عيد الأضحى)</option>
                            <option value="Second Day of Eid Al-Adha | ثاني يوم عيد الأضحى">Second Day of Eid Al-Adha (ثاني يوم عيد الأضحى)</option>
                            <option value="Third Day of Eid Al-Adha | ثالث يوم عيد الأضحى">Third Day of Eid Al-Adha (ثالث يوم عيد الأضحى)</option>
                            <option value="Fourth Day of Eid Al-Adha | رابع يوم عيد الأضحى">Fourth Day of Eid Al-Adha (رابع يوم عيد الأضحى)</option>
                            <option value="Islamic New Year | رأس السنة الهجرية">Islamic New Year (رأس السنة الهجرية)</option>
                            <option value="June 30th Revolution | ثورة ٣٠ يونيو">June 30th Revolution (ثورة ٣٠ يونيو)</option>
                            <option value="July 23rd Revolution | ثورة ٢٣ يوليو">July 23rd Revolution (ثورة ٢٣ يوليو)</option>
                            <option value="Prophet Muhammad's Birthday | المولد النبوي الشريف">Prophet Muhammad's Birthday (المولد النبوي الشريف)</option>
                            <option value="Armed Forces Day (6 October) | عيد القوات المسلحة (٦ أكتوبر)">Armed Forces Day (6 October) (عيد القوات المسلحة (٦ أكتوبر))</option>
                        </select>
                        <small class="form-text text-muted">Shown only when Leave Type is Vacation.</small>
                    </div>

                    <div class="mb-3">
                        <label for="bulk_year" class="form-label">Year <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="bulk_year" name="year" 
                               value="{{ date('Y') }}" min="2020" max="2100" required>
                    </div>

                    <div class="mb-3">
                        <label for="bulk_days" class="form-label">Days to Add <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="bulk_days" name="days" 
                               step="0.5" min="0.5" max="365" placeholder="e.g., 2.5" required>
                        <small class="form-text text-muted">Enter the number of days to add to each employee's balance (0.5 for half day)</small>
                    </div>

                    <div class="mb-3">
                        <label for="bulk_notes" class="form-label">Notes</label>
                        <textarea class="form-control" id="bulk_notes" name="notes" rows="3" 
                                  placeholder="Optional notes about this bulk addition"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-check me-2"></i>Add Days
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    function initEmployeesSelect2() {
        if (!$.fn.select2) return;

        const $el = $('#bulk_employee_ids');
        if (!$el.length) return;

        // Prevent double-init
        if ($el.data('select2')) return;

        $el.select2({
            width: '100%',
            placeholder: 'Select employees',
            closeOnSelect: false,
            dropdownParent: $('#bulkAddModal')
        });
    }

    function initEmployeeFilterSelect2() {
        if (!$.fn.select2) return;

        const $el = $('#filter_employee_id');
        if (!$el.length) return;

        if ($el.data('select2')) return;

        $el.select2({
            width: '100%',
            placeholder: 'All',
            allowClear: true
        });
    }

    function syncEmployeePicker() {
        const allEmployees = $('#bulk_all_employees').is(':checked');
        $('#bulk_employee_picker').toggleClass('d-none', allEmployees);
        if (allEmployees) {
            $('#bulk_employee_ids').val([]); // clear selection to avoid confusion
        }
    }

    function syncEgyptHoliday() {
        const leaveType = $('#bulk_leave_type').val();
        const show = leaveType === 'vacation';
        $('#bulk_egypt_holiday_wrap').toggleClass('d-none', !show);
        if (!show) {
            $('#bulk_egypt_holiday').val('');
        }
    }

    $('#bulk_all_employees').on('change', syncEmployeePicker);
    $('#bulk_leave_type').on('change', syncEgyptHoliday);
    $('#bulkAddModal').on('shown.bs.modal', function() {
        initEmployeesSelect2();
    });
    initEmployeeFilterSelect2();
    syncEmployeePicker();
    syncEgyptHoliday();

    $('#bulkAddForm').on('submit', function(e) {
        e.preventDefault();
        
        const form = $(this);
        const submitBtn = form.find('button[type="submit"]');
        const originalText = submitBtn.html();
        
        // Disable submit button
        submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Processing...');
        
        $.ajax({
            url: '{{ route("hr.leave-balances.bulk-add") }}',
            method: 'POST',
            data: form.serialize(),
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                // Show success message
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    html: response.message + '<br><br>' +
                          '<strong>Updated:</strong> ' + response.updated_count + ' balances<br>' +
                          '<strong>Created:</strong> ' + response.created_count + ' balances<br>' +
                          '<strong>Total Employees:</strong> ' + response.total_employees,
                    confirmButtonText: 'OK'
                }).then(() => {
                    // Close modal and reload page
                    $('#bulkAddModal').modal('hide');
                    location.reload();
                });
            },
            error: function(xhr) {
                let errorMessage = 'An error occurred';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMessage = xhr.responseJSON.error;
                } else if (xhr.responseText) {
                    errorMessage = xhr.responseText;
                }
                
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: errorMessage,
                    confirmButtonText: 'OK'
                });
            },
            complete: function() {
                // Re-enable submit button
                submitBtn.prop('disabled', false).html(originalText);
            }
        });
    });
});
</script>
@endpush
@endif
@endsection