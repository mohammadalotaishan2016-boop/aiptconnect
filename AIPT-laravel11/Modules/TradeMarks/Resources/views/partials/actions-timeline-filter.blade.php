@php
    $mode = $mode ?? null; // 'checkbox' | 'date_range'
@endphp

@if ($mode === 'checkbox')
    <div class="filter-item" data-filter="include_actions_timeline">
        <div class="filter-header">
            <div class="filter-icon-box"><i class="fas fa-stream"></i></div>
            Include Actions Timeline
        </div>
        <div class="d-flex align-items-center" style="gap: 0.75rem;">
            <input type="checkbox" id="include_actions_timeline" name="include_actions_timeline" value="1"
                style="width: 18px; height: 18px;"
                {{ request()->boolean('include_actions_timeline') ? 'checked' : '' }}>
            <label for="include_actions_timeline" style="margin: 0; font-weight: 600; color: #2c3e50;">
                Add audit-based status/procedure actions (done date + due date)
            </label>
        </div>
    </div>
@elseif ($mode === 'date_range')
    <div class="date-range-card" data-range="actions_audit">
        <div class="date-card-title">
            <i class="fas fa-stream"></i>
            Actions (Audit) Date Range
        </div>
        <div class="date-row">
            <div class="date-field">
                <label>From Date</label>
                <input type="date" name="actions_from" class="date-input" value="{{ request('actions_from') }}">
            </div>
            <div class="date-field">
                <label>To Date</label>
                <input type="date" name="actions_to" class="date-input" value="{{ request('actions_to') }}">
            </div>
        </div>
        <small class="text-muted d-block mt-2">
            This filters by the audit “Action date” (the date you enter when changing Status/Procedure).
        </small>
    </div>
@endif

