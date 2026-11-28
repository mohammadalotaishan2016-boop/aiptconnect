@php
    $t = $taskTemplate ?? null;
    $clRows = old('checklist_lines');
    if (! is_array($clRows)) {
        $clRows = $t ? $t->checklistLinesForForm() : [''];
    }
    if (count($clRows) === 0) {
        $clRows = [''];
    }
@endphp

<div class="mb-3">
    <label class="form-label">Template name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control" value="{{ old('name', $t->name ?? '') }}" required maxlength="160">
</div>

<div class="mb-3">
    <label class="form-label">URL slug</label>
    <input type="text" name="slug" class="form-control font-monospace" value="{{ old('slug', $t->slug ?? '') }}" maxlength="80" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="auto from name if left empty">
    <small class="text-muted">Lowercase letters, numbers, and hyphens only. Leave blank to generate from the name.</small>
</div>

<div class="mb-3">
    <label class="form-label">Workspace scope</label>
    <select name="workspace_id" class="form-select">
        <option value="">— All workspaces (global) —</option>
        @foreach($workspaces as $ws)
            <option value="{{ $ws->id }}" @selected(old('workspace_id', $t->workspace_id ?? '') == $ws->id)>{{ $ws->name }}</option>
        @endforeach
    </select>
    <small class="text-muted">Global templates appear in every workspace you can access; scoped templates only in the chosen workspace.</small>
</div>

<div class="mb-3">
    <label class="form-label">Default task title <span class="text-danger">*</span></label>
    <input type="text" name="default_title" class="form-control" value="{{ old('default_title', $t?->defaultTitle() ?? '') }}" required maxlength="500">
</div>

<div class="mb-3">
    <label class="form-label">Default description</label>
    <textarea name="default_description" rows="4" class="form-control" maxlength="20000">{{ old('default_description', $t?->defaultDescription() ?? '') }}</textarea>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">Default priority</label>
        <select name="default_priority" class="form-select">
            <option value="">—</option>
            @foreach(['low','normal','high','urgent','critical'] as $p)
                <option value="{{ $p }}" @selected(old('default_priority', $t?->defaultPriority() ?? '') === $p)>{{ ucfirst($p) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label">Suggested due in (minutes)</label>
        <input type="number" name="due_relative_minutes" class="form-control" min="1" max="525600" value="{{ old('due_relative_minutes', $t?->dueRelativeMinutes() ?? '') }}" placeholder="e.g. 2880 (48h)">
        <small class="text-muted">Only used if the user leaves due date empty when creating the task.</small>
    </div>
    <div class="col-md-4">
        <label class="form-label">Suggested estimate (minutes)</label>
        <input type="number" name="estimate_minutes" class="form-control" min="1" max="525600" value="{{ old('estimate_minutes', $t?->estimateMinutesDefault() ?? '') }}" placeholder="e.g. 120">
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <label class="form-label">Sort order</label>
        <input type="number" name="sort_order" class="form-control" min="0" max="65535" value="{{ old('sort_order', $t->sort_order ?? 0) }}">
    </div>
    <div class="col-md-8 d-flex align-items-end">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="is_active" id="tpl_is_active" value="1" @checked(old('is_active', $t ? ($t->is_active ? '1' : '0') : '1') === '1')>
            <label class="form-check-label" for="tpl_is_active">Template is active (inactive templates never appear on “New task”)</label>
        </div>
    </div>
</div>

<div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" name="require_assignee" id="tpl_require_assignee" value="1" @checked(old('require_assignee', $t?->requireAssignee() ? '1' : '0') === '1')>
    <label class="form-check-label" for="tpl_require_assignee">Require primary assignee when creating from this template</label>
</div>

<hr class="my-4">

<div class="mb-2">
    <label class="form-label">Checklist section title</label>
    <input type="text" name="checklist_section_title" class="form-control" maxlength="200" value="{{ old('checklist_section_title', $t?->checklistSectionTitleForForm() ?? 'Checklist') }}">
</div>
<div class="mb-2">
    <label class="form-label">Checklist steps</label>
    <small class="text-muted d-block mb-2">These lines are created as checklist items when a task is created from this template.</small>
    <div id="tasks-tpl-checklist-rows">
        @foreach($clRows as $line)
            <div class="input-group mb-2 tasks-tpl-cl-row">
                <input type="text" name="checklist_lines[]" class="form-control" value="{{ $line }}" placeholder="Step description" maxlength="500">
                <button type="button" class="btn btn-outline-secondary tasks-tpl-cl-remove" title="Remove">&times;</button>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn-tk-ghost btn-sm" id="tasks-tpl-cl-add"><i class="fa-solid fa-plus me-1"></i> Add step</button>
</div>

@push('scripts')
<script>
(function () {
    var wrap = document.getElementById('tasks-tpl-checklist-rows');
    var add = document.getElementById('tasks-tpl-cl-add');
    if (!wrap || !add) return;
    add.addEventListener('click', function () {
        var row = document.createElement('div');
        row.className = 'input-group mb-2 tasks-tpl-cl-row';
        row.innerHTML = '<input type="text" name="checklist_lines[]" class="form-control" value="" placeholder="Step description" maxlength="500">' +
            '<button type="button" class="btn btn-outline-secondary tasks-tpl-cl-remove" title="Remove">&times;</button>';
        wrap.appendChild(row);
    });
    wrap.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('tasks-tpl-cl-remove')) {
            var rows = wrap.querySelectorAll('.tasks-tpl-cl-row');
            if (rows.length <= 1) {
                rows[0].querySelector('input').value = '';
                return;
            }
            e.target.closest('.tasks-tpl-cl-row').remove();
        }
    });
})();
</script>
@endpush
