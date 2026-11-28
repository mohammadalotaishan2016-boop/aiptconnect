@extends('taskops::layouts.master')

@section('title', 'New work item')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h3 font-weight-bold mb-4">New work item</h1>
        <form method="post" action="{{ route('taskops.work-items.store') }}" class="taskops-card p-4">
            @csrf
            @isset($taskTemplates)
            <div class="form-group">
                <label>Task template (optional)</label>
                @if($taskTemplates->isNotEmpty())
                <select id="taskops-task-template" name="task_template_id" class="form-control bg-dark text-light border-secondary">
                    <option value="">— None —</option>
                    @foreach($taskTemplates as $tpl)
                        <option value="{{ $tpl->id }}" @selected(old('task_template_id') == $tpl->id)>
                            {{ $tpl->name }}{{ $tpl->department ? ' — '.$tpl->department->department_name : '' }}
                        </option>
                    @endforeach
                </select>
                <small class="text-ops-muted">Prefills fields and checklist defaults; you can still add a shared checklist template, extra checklist lines, and edit everything before creating. Some templates require an assignee.</small>
                @else
                <p class="small text-ops-muted mb-0">No task templates apply to your account right now (they must be active and either all-department or match your department). Users who manage templates see every active template here.</p>
                @endif
            </div>
            @endisset
            <div class="form-group">
                <label>Title</label>
                <input type="text" id="taskops-title" name="title" class="form-control bg-dark text-light border-secondary" value="{{ old('title') }}" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4" class="form-control bg-dark text-light border-secondary">{{ old('description') }}</textarea>
            </div>
            <div class="form-group">
                <label>Work domains (ERP modules)</label>
                @php
                    $wdSel = old('work_domains', $workDomainsPreset ?? ['general']);
                    if (! is_array($wdSel)) {
                        $wdSel = [$wdSel];
                    }
                @endphp
                <div class="d-flex flex-wrap" id="taskops-work-domains">
                    @foreach($workDomains as $key => $label)
                        <div class="form-check form-check-inline">
                            <input type="checkbox" name="work_domains[]" value="{{ $key }}" class="form-check-input" id="wd-create-{{ $key }}"
                                @checked(in_array($key, $wdSel, true))>
                            <label class="form-check-label" for="wd-create-{{ $key }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </div>
                <small class="text-ops-muted">Select every area this task touches. Domains are tags and routing context (hub filters, per-domain “done” on the work item); there is still one assignee who owns delivery—use comments and handoff in the description if several teams contribute.</small>
            </div>
            <div class="form-row">
                <div class="form-group col-md-4">
                    <label>Priority</label>
                    <select name="priority" class="form-control bg-dark text-light border-secondary">
                        @foreach(config('taskops.priorities', []) as $p)
                            <option value="{{ $p }}" @selected(old('priority', 'medium')==$p)>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Assignee</label>
                    <select name="assignee_id" id="taskops-assignee" class="form-control bg-dark text-light border-secondary">
                        <option value="">—</option>
                        @foreach(\App\Models\User::orderBy('name')->limit(500)->get() as $u)
                            <option value="{{ $u->id }}" @selected(old('assignee_id')==$u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-4">
                    <label>Due</label>
                    <input type="datetime-local" id="taskops-due-at" name="due_at" class="form-control bg-dark text-light border-secondary" value="{{ old('due_at') }}">
                </div>
            </div>
            <div class="form-group">
                <label>Expected time (minutes)</label>
                <input type="number" name="expected_duration_minutes" id="taskops-expected-min" class="form-control bg-dark text-light border-secondary" min="1" max="525600"
                       value="{{ old('expected_duration_minutes') }}" placeholder="Optional">
                <small class="text-ops-muted">Suggested effort; filled from template when selected.</small>
            </div>
            <div class="form-row">
                <div class="form-group col-md-6">
                    <label>Linked subject (optional)</label>
                    <select name="subject_type" class="form-control bg-dark text-light border-secondary">
                        <option value="">— None —</option>
                        <option value="trademark_ticket" @selected(old('subject_type', $subjectType)=='trademark_ticket')>Trademark</option>
                        <option value="patent_ticket" @selected(old('subject_type', $subjectType)=='patent_ticket')>Patent</option>
                        <option value="secretary_ticket" @selected(old('subject_type', $subjectType)=='secretary_ticket')>Secretary ticket</option>
                        <option value="litigation_case" @selected(old('subject_type', $subjectType)=='litigation_case')>Litigation case</option>
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label>Subject ID</label>
                    <input type="number" name="subject_id" class="form-control bg-dark text-light border-secondary" value="{{ old('subject_id', $subjectId) }}" min="1">
                </div>
            </div>
            <div class="form-group">
                <label>Checklist template</label>
                <select name="checklist_template_id" id="taskops-checklist-template-id" class="form-control bg-dark text-light border-secondary">
                    <option value="">—</option>
                    @foreach($templates as $t)
                        <option value="{{ $t->id }}" @selected(old('checklist_template_id')==$t->id)>{{ $t->name }}</option>
                    @endforeach
                </select>
                <small class="text-ops-muted">Shared steps applied first when you pick one.</small>
            </div>
            @php
                $extraClRows = old('checklist_extra_lines');
                if (! is_array($extraClRows)) {
                    $extraClRows = [''];
                }
                if (count($extraClRows) === 0) {
                    $extraClRows = [''];
                }
            @endphp
            <div class="form-group">
                <label>Extra checklist steps (optional)</label>
                <small class="d-block text-ops-muted mb-2">Your own lines, added after the shared checklist template and any steps from the task template above.</small>
                <div id="taskops-create-extra-cl-rows">
                    @foreach($extraClRows as $line)
                        <div class="input-group mb-2 taskops-create-extra-cl-row">
                            <input type="text" name="checklist_extra_lines[]" class="form-control bg-dark text-light border-secondary" value="{{ $line }}" placeholder="Extra step" maxlength="500">
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-danger taskops-create-extra-cl-remove" title="Remove">&times;</button>
                            </div>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-sm btn-outline-light" id="taskops-create-extra-cl-add"><i class="fas fa-plus me-1"></i> Add step</button>
            </div>
            <button type="submit" class="btn btn-light font-weight-bold">Create</button>
            <a href="{{ route('taskops.work-items.index') }}" class="btn btn-link text-ops-muted">Cancel</a>
        </form>
    </div>
</div>
@push('scripts')
<script>
(function () {
    var root = document.getElementById('taskops-create-extra-cl-rows');
    var addBtn = document.getElementById('taskops-create-extra-cl-add');
    if (root && addBtn) {
        function bindRemove(row) {
            var btn = row.querySelector('.taskops-create-extra-cl-remove');
            if (btn) btn.addEventListener('click', function () {
                if (root.querySelectorAll('.taskops-create-extra-cl-row').length <= 1) {
                    var inp = row.querySelector('input');
                    if (inp) inp.value = '';
                    return;
                }
                row.remove();
            });
        }
        root.querySelectorAll('.taskops-create-extra-cl-row').forEach(bindRemove);
        addBtn.addEventListener('click', function () {
            var wrap = document.createElement('div');
            wrap.className = 'input-group mb-2 taskops-create-extra-cl-row';
            wrap.innerHTML = '<input type="text" name="checklist_extra_lines[]" class="form-control bg-dark text-light border-secondary" value="" placeholder="Extra step" maxlength="500">' +
                '<div class="input-group-append"><button type="button" class="btn btn-outline-danger taskops-create-extra-cl-remove" title="Remove">&times;</button></div>';
            root.appendChild(wrap);
            bindRemove(wrap);
            wrap.querySelector('input').focus();
        });
    }
})();
</script>
@endpush
@if(isset($taskTemplatesPayload))
@push('scripts')
<script>
(function () {
    var payload = @json($taskTemplatesPayload);
    var sel = document.getElementById('taskops-task-template');
    if (!sel || !payload) return;
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function apply(id) {
        if (!id || !payload[id]) {
            var asg = document.getElementById('taskops-assignee');
            if (asg) asg.removeAttribute('required');
            return;
        }
        var p = payload[id];
        var title = document.getElementById('taskops-title');
        if (title) title.value = p.default_title || '';
        var desc = document.querySelector('textarea[name="description"]');
        if (desc) desc.value = p.default_description || '';
        var pr = document.querySelector('select[name="priority"]');
        if (pr && p.default_priority) pr.value = p.default_priority;
        document.querySelectorAll('#taskops-work-domains input[name="work_domains[]"]').forEach(function (cb) { cb.checked = false; });
        if (p.default_work_domain) {
            var wcb = document.querySelector('#taskops-work-domains input[name="work_domains[]"][value="' + p.default_work_domain + '"]');
            if (wcb) wcb.checked = true;
        }
        if (!document.querySelector('#taskops-work-domains input[name="work_domains[]"]:checked')) {
            var gen = document.querySelector('#taskops-work-domains input[name="work_domains[]"][value="general"]');
            if (gen) gen.checked = true;
        }
        var cl = document.getElementById('taskops-checklist-template-id') || document.querySelector('select[name="checklist_template_id"]');
        if (cl && p.checklist_template_id) cl.value = p.checklist_template_id;
        var due = document.getElementById('taskops-due-at');
        if (due && p.due_relative_minutes) {
            var d = new Date();
            d.setMinutes(d.getMinutes() + parseInt(p.due_relative_minutes, 10));
            due.value = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
        }
        var exp = document.getElementById('taskops-expected-min');
        if (exp) {
            if (p.expected_duration_minutes) exp.value = p.expected_duration_minutes;
            else exp.value = '';
        }
        var asg = document.getElementById('taskops-assignee');
        if (asg) {
            if (p.require_assignee) asg.setAttribute('required', 'required');
            else asg.removeAttribute('required');
        }
    }
    sel.addEventListener('change', function () { apply(this.value); });
    if (sel.value) apply(sel.value);
})();
</script>
@endpush
@endif
@endsection
