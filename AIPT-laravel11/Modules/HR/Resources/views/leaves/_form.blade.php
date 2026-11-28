{{-- Shared leave request fields. Expects: $leaveTypes (grouped by category), $leaveBalance, optional $leave. --}}
@php
    $leave = $leave ?? null;
    $selectedType = old('leave_type', $leave?->leave_type);
    $isHalfDay = (bool) old('is_half_day', $leave?->half_day);
    $annual = $leaveBalance['annual'];
    $categories = \Modules\HR\Entities\LeaveType::CATEGORIES;
@endphp

<div class="row">
    <div class="col-md-8 mb-3">
        <label for="leave_type" class="form-label">Leave Type | نوع الإجازة <span class="text-danger">*</span></label>
        <select class="form-select @error('leave_type') is-invalid @enderror" id="leave_type" name="leave_type" required>
            <option value="">Select Leave Type</option>
            @foreach($leaveTypes as $category => $types)
                <optgroup label="{{ $categories[$category]['en'] ?? $category }} | {{ $categories[$category]['ar'] ?? '' }}">
                    @foreach($types as $type)
                        <option value="{{ $type->code }}" {{ $selectedType === $type->code ? 'selected' : '' }}
                                data-day-count="{{ $type->day_count }}"
                                data-attachment="{{ $type->requires_attachment ? 1 : 0 }}"
                                data-medical="{{ $type->category === 'medical' ? 1 : 0 }}"
                                data-allowance="{{ $type->allowance_text }}"
                                data-description="{{ $type->description_en }}"
                                data-description-ar="{{ $type->description_ar }}">
                            {{ $type->name_en }} | {{ $type->name_ar }}
                        </option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <div id="leave-type-info" class="form-text"></div>
    </div>

    <div class="col-md-4 mb-3">
        <label for="priority" class="form-label">Priority</label>
        <select class="form-select" id="priority" name="priority">
            @foreach(['normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                <option value="{{ $value }}" {{ old('priority', $leave?->priority ?? 'normal') === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <label for="start_date" class="form-label">Start Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control @error('start_date') is-invalid @enderror" id="start_date" name="start_date"
               value="{{ old('start_date', $leave?->start_date?->format('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label for="end_date" class="form-label">End Date <span class="text-danger">*</span></label>
        <input type="date" class="form-control @error('end_date') is-invalid @enderror" id="end_date" name="end_date"
               value="{{ old('end_date', $leave?->end_date?->format('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
    </div>
    <div class="col-md-4 mb-3">
        <label class="form-label">Days</label>
        <div class="form-control bg-light" id="days_estimate">-</div>
        <small class="form-text text-muted" id="days_hint">Calculated on submit.</small>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-3">
        <div class="form-check mt-md-4">
            <input type="hidden" name="is_half_day" value="0">
            <input class="form-check-input" type="checkbox" id="is_half_day" name="is_half_day" value="1" {{ $isHalfDay ? 'checked' : '' }}>
            <label class="form-check-label" for="is_half_day">Half day (single day only)</label>
        </div>
    </div>
    <div class="col-md-4 mb-3" id="half_day_type_group" style="{{ $isHalfDay ? '' : 'display:none' }}">
        <label for="half_day_type" class="form-label">Half</label>
        <select class="form-select" id="half_day_type" name="half_day_type">
            <option value="morning" {{ old('half_day_type', $leave?->half_day_type) === 'morning' ? 'selected' : '' }}>Morning</option>
            <option value="afternoon" {{ old('half_day_type', $leave?->half_day_type) === 'afternoon' ? 'selected' : '' }}>Afternoon</option>
        </select>
    </div>
    <div class="col-md-4 mb-3">
        <div class="form-check mt-md-4">
            <input type="hidden" name="is_emergency" value="0">
            <input class="form-check-input" type="checkbox" id="is_emergency" name="is_emergency" value="1" {{ old('is_emergency', $leave?->is_emergency) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_emergency">Emergency</label>
        </div>
    </div>
</div>

<div class="mb-3">
    <label for="reason" class="form-label">Reason for Leave <span class="text-danger">*</span></label>
    <textarea class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" rows="3" required
              placeholder="Please provide a reason for your leave request...">{{ old('reason', $leave?->reason) }}</textarea>
</div>

<div class="mb-3">
    <label for="attachment" class="form-label">
        Attachment <span id="attachment-required" class="text-danger" style="display:none">* (required for this type)</span>
    </label>
    <input type="file" class="form-control @error('attachment') is-invalid @enderror" id="attachment" name="attachment" accept=".pdf,.jpg,.jpeg,.png">
    <small class="form-text text-muted">Medical report, exam schedule... (PDF / JPG / PNG, max 5 MB)</small>
    @if($leave && !empty($leave->attachments))
        <ul class="mb-0 mt-2 small">
            @foreach($leave->attachments as $i => $file)
                <li><a href="{{ route('hr.leaves.attachment', [$leave, $i]) }}"><i class="fas fa-paperclip"></i> {{ $file['name'] ?? 'Attachment ' . ($i + 1) }}</a></li>
            @endforeach
        </ul>
    @endif
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="emergency_contact_name" class="form-label">Emergency Contact Name</label>
        <input type="text" class="form-control" id="emergency_contact_name" name="emergency_contact_name"
               value="{{ old('emergency_contact_name', $leave?->emergency_contact) }}">
    </div>
    <div class="col-md-6 mb-3">
        <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone</label>
        <input type="tel" class="form-control" id="emergency_contact_phone" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}">
    </div>
</div>

<div class="mb-3">
    <label for="additional_info" class="form-label">Additional Information</label>
    <textarea class="form-control" id="additional_info" name="additional_info" rows="2">{{ old('additional_info', $leave?->description) }}</textarea>
</div>

@include('hr::leaves._balance-box', ['leaveBalance' => $leaveBalance])

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeSelect = document.getElementById('leave_type');
    const startInput = document.getElementById('start_date');
    const endInput = document.getElementById('end_date');
    const halfDay = document.getElementById('is_half_day');
    const halfDayGroup = document.getElementById('half_day_type_group');
    const estimate = document.getElementById('days_estimate');
    const hint = document.getElementById('days_hint');
    const info = document.getElementById('leave-type-info');
    const attachmentRequired = document.getElementById('attachment-required');
    const today = '{{ date('Y-m-d') }}';
    const FRIDAY = 5;

    function selectedOption() {
        return typeSelect.options[typeSelect.selectedIndex];
    }

    function refreshType() {
        const opt = selectedOption();
        if (!opt || !opt.value) {
            info.innerHTML = '';
            attachmentRequired.style.display = 'none';
            return;
        }
        // Leave type texts are editable by HR. Insert them as text, never as HTML.
        const strong = document.createElement('strong');
        strong.textContent = opt.dataset.allowance || '';
        const arabic = document.createElement('div');
        arabic.dir = 'rtl';
        arabic.textContent = opt.dataset.descriptionAr || '';
        info.replaceChildren(strong, document.createTextNode(' — ' + (opt.dataset.description || '')), arabic);
        attachmentRequired.style.display = opt.dataset.attachment === '1' ? '' : 'none';
        // Medical leave can be requested after the fact.
        const min = opt.dataset.medical === '1' ? '' : today;
        startInput.min = min;
        endInput.min = startInput.value || min;
        refreshDays();
    }

    function refreshDays() {
        halfDayGroup.style.display = halfDay.checked ? '' : 'none';
        if (!startInput.value || !endInput.value) {
            estimate.textContent = '-';
            return;
        }
        const start = new Date(startInput.value + 'T00:00:00');
        const end = new Date(endInput.value + 'T00:00:00');
        if (end < start) {
            estimate.textContent = '-';
            return;
        }
        const opt = selectedOption();
        const working = !opt || opt.dataset.dayCount !== 'calendar';
        let days = 0;
        for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
            if (!working || d.getDay() !== FRIDAY) {
                days++;
            }
        }
        if (halfDay.checked && days > 0) {
            days -= 0.5;
        }
        estimate.textContent = days + ' day(s)';
        hint.textContent = working
            ? 'Fridays excluded; official holidays are also excluded on submit.'
            : 'Calendar days (consecutive).';
    }

    typeSelect.addEventListener('change', refreshType);
    startInput.addEventListener('change', function () { endInput.min = startInput.value; refreshDays(); });
    endInput.addEventListener('change', refreshDays);
    halfDay.addEventListener('change', refreshDays);
    refreshType();
    refreshDays();
});
</script>
@endpush
