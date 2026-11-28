@php
    $t = $taskTemplate;
    $oldReq = old('require_assignee', $t ? ($t->require_assignee ? '1' : '0') : '1');
    $oldActive = old('is_active', $t ? ($t->is_active ? '1' : '0') : '1');
    $clRows = old('checklist_lines');
    if (! is_array($clRows)) {
        $clRows = ($t !== null)
            ? $t->checklistLines->sortBy('position')->pluck('label')->values()->all()
            : [''];
    }
    if (count($clRows) === 0) {
        $clRows = [''];
    }
    $rec = $t?->recurringSeries;
    $oldRecurring = old('recurring_enabled', $rec ? '1' : '0');
    $oldFreq = old('recurring_frequency', $rec->frequency ?? 'daily');
    $runAtOld = old('recurring_run_at');
    if ($runAtOld === null && $rec && $rec->run_at_time !== null) {
        $runAtOld = strlen((string) $rec->run_at_time) >= 5 ? substr((string) $rec->run_at_time, 0, 5) : '09:00';
    }
    $runAtOld = $runAtOld ?? '09:00';
    $oldDow = old('recurring_day_of_week', $rec->day_of_week ?? 1);
    $oldDom = old('recurring_day_of_month', $rec->day_of_month ?? 1);
    $oldRecAssignee = old('recurring_default_assignee_id', $rec->default_assignee_id ?? '');
@endphp
<div class="form-group">
    <label>Template name</label>
    <input type="text" name="name" class="form-control bg-dark text-light border-secondary" value="{{ old('name', $t->name ?? '') }}" required maxlength="255">
</div>
<div class="form-group">
    <label>Department</label>
    <select name="department_id" class="form-control bg-dark text-light border-secondary">
        <option value="">— All departments (global) —</option>
        @foreach($departments as $d)
            <option value="{{ $d->id }}" @selected(old('department_id', $t->department_id ?? '') == $d->id)>{{ $d->department_name }}</option>
        @endforeach
    </select>
    <small class="text-ops-muted">Users only see templates for their department plus global templates.</small>
</div>
<div class="form-group">
    <label>Default task title</label>
    <input type="text" name="default_title" class="form-control bg-dark text-light border-secondary" value="{{ old('default_title', $t->default_title ?? '') }}" required maxlength="500">
</div>
<div class="form-group">
    <label>Default description</label>
    <textarea name="default_description" rows="4" class="form-control bg-dark text-light border-secondary">{{ old('default_description', $t->default_description ?? '') }}</textarea>
</div>
<div class="form-row">
    <div class="form-group col-md-4">
        <label>Default priority</label>
        <select name="default_priority" class="form-control bg-dark text-light border-secondary">
            @foreach(config('taskops.priorities', []) as $p)
                <option value="{{ $p }}" @selected(old('default_priority', $t->default_priority ?? 'medium') === $p)>{{ $p }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-4">
        <label>Default work domain</label>
        <select name="default_work_domain" class="form-control bg-dark text-light border-secondary">
            <option value="">—</option>
            @foreach($workDomains as $key => $label)
                <option value="{{ $key }}" @selected(old('default_work_domain', $t->default_work_domain ?? '') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-4">
        <label>Due date offset (minutes)</label>
        <input type="number" name="due_relative_minutes" class="form-control bg-dark text-light border-secondary" min="1" max="525600"
               value="{{ old('due_relative_minutes', $t->due_relative_minutes ?? '') }}" placeholder="e.g. 2880 (48h)">
        <small class="text-ops-muted">Empty = no suggested deadline.</small>
    </div>
</div>
<div class="form-row">
    <div class="form-group col-md-6">
        <label>Expected time (minutes)</label>
        <input type="number" name="expected_duration_minutes" class="form-control bg-dark text-light border-secondary" min="1" max="525600"
               value="{{ old('expected_duration_minutes', $t->expected_duration_minutes ?? '') }}" placeholder="e.g. 120">
        <small class="text-ops-muted">Suggested effort for tasks created from this template.</small>
    </div>
</div>
<div class="form-row">
    <div class="form-group col-md-6">
        <label>Checklist template</label>
        <select name="checklist_template_id" class="form-control bg-dark text-light border-secondary">
            <option value="">—</option>
            @foreach($checklistTemplates as $ct)
                <option value="{{ $ct->id }}" @selected(old('checklist_template_id', $t->checklist_template_id ?? '') == $ct->id)>{{ $ct->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-3">
        <label>Sort order</label>
        <input type="number" name="sort_order" class="form-control bg-dark text-light border-secondary" min="0" max="65535" value="{{ old('sort_order', $t->sort_order ?? 0) }}">
    </div>
</div>
<div class="form-group">
    <label>Dynamic checklist (optional)</label>
    <small class="d-block text-ops-muted mb-2">Custom steps for this template only. Applied after the shared checklist template when a work item is created.</small>
    <div id="taskops-tpl-checklist-rows">
        @foreach($clRows as $line)
            <div class="input-group mb-2 taskops-tpl-cl-row">
                <input type="text" name="checklist_lines[]" class="form-control bg-dark text-light border-secondary" value="{{ $line }}" placeholder="Checklist step" maxlength="500">
                <div class="input-group-append">
                    <button type="button" class="btn btn-outline-danger taskops-tpl-cl-remove" title="Remove">&times;</button>
                </div>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-sm btn-outline-light" id="taskops-tpl-cl-add"><i class="fas fa-plus me-1"></i> Add step</button>
</div>
<hr class="border-secondary">
<h6 class="text-ops-muted mb-3">Recurring schedule (optional)</h6>
<p class="small text-ops-muted">When enabled, the scheduler creates a new work item from this template on each run (cron: <code class="text-light">taskops:run-recurring</code>).</p>
<div class="form-group form-check mb-3">
    <input type="hidden" name="recurring_enabled" value="0">
    <input type="checkbox" class="form-check-input" name="recurring_enabled" id="recurring_enabled" value="1" @checked($oldRecurring === '1')>
    <label class="form-check-label" for="recurring_enabled">Enable recurring instances</label>
</div>
<div id="taskops-recurring-fields" class="@if($oldRecurring !== '1') d-none @endif">
    <div class="form-row">
        <div class="form-group col-md-4">
            <label>Frequency</label>
            <select name="recurring_frequency" id="recurring_frequency" class="form-control bg-dark text-light border-secondary">
                <option value="daily" @selected($oldFreq === 'daily')>Daily</option>
                <option value="weekly" @selected($oldFreq === 'weekly')>Weekly</option>
                <option value="monthly" @selected($oldFreq === 'monthly')>Monthly</option>
            </select>
        </div>
        <div class="form-group col-md-4">
            <label>Run at (local time)</label>
            <input type="time" name="recurring_run_at" class="form-control bg-dark text-light border-secondary" value="{{ $runAtOld }}">
        </div>
        <div class="form-group col-md-4">
            <label>Default assignee</label>
            <select name="recurring_default_assignee_id" class="form-control bg-dark text-light border-secondary">
                <option value="">—</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string) $oldRecAssignee === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <small class="text-ops-muted">Used for each generated task. Required if “Require assignee” is on.</small>
        </div>
    </div>
    <div class="form-row" id="taskops-recurring-weekly" style="display: none;">
        <div class="form-group col-md-4">
            <label>Day of week</label>
            <select name="recurring_day_of_week" class="form-control bg-dark text-light border-secondary">
                <option value="0" @selected((string) $oldDow === '0')>Sunday</option>
                <option value="1" @selected((string) $oldDow === '1')>Monday</option>
                <option value="2" @selected((string) $oldDow === '2')>Tuesday</option>
                <option value="3" @selected((string) $oldDow === '3')>Wednesday</option>
                <option value="4" @selected((string) $oldDow === '4')>Thursday</option>
                <option value="5" @selected((string) $oldDow === '5')>Friday</option>
                <option value="6" @selected((string) $oldDow === '6')>Saturday</option>
            </select>
        </div>
    </div>
    <div class="form-row" id="taskops-recurring-monthly" style="display: none;">
        <div class="form-group col-md-4">
            <label>Day of month (1–28)</label>
            <input type="number" name="recurring_day_of_month" class="form-control bg-dark text-light border-secondary" min="1" max="28" value="{{ $oldDom }}">
        </div>
    </div>
</div>
<div class="form-group form-check">
    <input type="hidden" name="require_assignee" value="0">
    <input type="checkbox" class="form-check-input" name="require_assignee" id="require_assignee" value="1" @checked($oldReq === '1')>
    <label class="form-check-label" for="require_assignee">Require assignee when creating from this template</label>
</div>
<div class="form-group form-check">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" class="form-check-input" name="is_active" id="is_active" value="1" @checked($oldActive === '1')>
    <label class="form-check-label" for="is_active">Active (shown in “New work item”)</label>
</div>
@push('scripts')
<script>
(function () {
    function syncRecurringPanels() {
        var freq = document.getElementById('recurring_frequency');
        var w = document.getElementById('taskops-recurring-weekly');
        var m = document.getElementById('taskops-recurring-monthly');
        if (!freq || !w || !m) return;
        var v = freq.value;
        w.style.display = v === 'weekly' ? '' : 'none';
        m.style.display = v === 'monthly' ? '' : 'none';
    }
    var en = document.getElementById('recurring_enabled');
    var wrap = document.getElementById('taskops-recurring-fields');
    if (en && wrap) {
        function toggleWrap() {
            if (en.checked) wrap.classList.remove('d-none'); else wrap.classList.add('d-none');
        }
        en.addEventListener('change', toggleWrap);
        toggleWrap();
    }
    var rf = document.getElementById('recurring_frequency');
    if (rf) {
        rf.addEventListener('change', syncRecurringPanels);
        syncRecurringPanels();
    }
})();
(function () {
    var root = document.getElementById('taskops-tpl-checklist-rows');
    var addBtn = document.getElementById('taskops-tpl-cl-add');
    if (!root || !addBtn) return;
    function bindRemove(row) {
        var btn = row.querySelector('.taskops-tpl-cl-remove');
        if (btn) btn.addEventListener('click', function () {
            if (root.querySelectorAll('.taskops-tpl-cl-row').length <= 1) {
                row.querySelector('input').value = '';
                return;
            }
            row.remove();
        });
    }
    root.querySelectorAll('.taskops-tpl-cl-row').forEach(bindRemove);
    addBtn.addEventListener('click', function () {
        var wrap = document.createElement('div');
        wrap.className = 'input-group mb-2 taskops-tpl-cl-row';
        wrap.innerHTML = '<input type="text" name="checklist_lines[]" class="form-control bg-dark text-light border-secondary" value="" placeholder="Checklist step" maxlength="500">' +
            '<div class="input-group-append"><button type="button" class="btn btn-outline-danger taskops-tpl-cl-remove" title="Remove">&times;</button></div>';
        root.appendChild(wrap);
        bindRemove(wrap);
        wrap.querySelector('input').focus();
    });
})();
</script>
@endpush
