@extends('tasks::layouts.app')

@section('title', 'New task')

@section('content')
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('tasks.board', $workspace) }}" class="text-muted me-3"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="mb-0">New task <span class="text-muted small">in {{ $workspace->name }}</span></h2>
    </div>

    @can('tasks-task-template-manage')
        <p class="small text-muted mb-3"><a href="{{ route('tasks.task-templates.index') }}"><i class="fa-solid fa-clipboard-list me-1"></i>Task templates (CRUD)</a> — add or edit templates; they appear here automatically.</p>
    @endcan

    <form method="post" action="{{ route('tasks.store', $workspace) }}" enctype="multipart/form-data" id="task-create-form">
        @csrf
        <script type="application/json" id="tasks-template-data">@json($templateJson ?? [])</script>
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="tk-card tk-card-padded">
                    <div class="mb-3">
                        <label class="form-label">Task templates</label>
                        @if(($templates ?? collect())->isEmpty())
                            <div class="border rounded p-3 bg-light small text-muted mb-0">
                                <p class="mb-2">No active templates apply to this workspace yet. Templates are stored in the database and created via <strong>Task templates</strong> (global or scoped to this workspace).</p>
                                @can('tasks-task-template-manage')
                                    <a href="{{ route('tasks.task-templates.create') }}" class="btn-tk btn-sm"><i class="fa-solid fa-plus me-1"></i>New template</a>
                                    <a href="{{ route('tasks.task-templates.index') }}" class="btn-tk-ghost btn-sm ms-1">View all</a>
                                @else
                                    <span class="text-muted">Ask someone with template permissions to add templates.</span>
                                @endcan
                            </div>
                        @else
                            @include('tasks::partials.chip-picker', [
                                'name'       => 'task_template_ids',
                                'label'      => 'Task templates',
                                'icon'       => 'fa-clipboard-list',
                                'searchable' => true,
                                'options'    => $templates->map(fn ($tpl) => (object) [
                                    'id'    => $tpl->id,
                                    'label' => $tpl->name . ($tpl->workspace_id === null ? ' (all workspaces)' : ''),
                                ]),
                                'selected'   => old('task_template_ids', []),
                                'emptyHint'  => 'No templates — start from scratch or pick one or more below.',
                            ])
                            <small class="text-muted d-block mt-1">Select multiple templates to merge their checklists. Defaults (priority, estimate, due) are combined when you create the task.</small>
                            <div class="mb-0 mt-3 d-none border rounded p-3 bg-light" id="task-template-preview">
                                <div class="fw-semibold mb-2 text-secondary small text-uppercase">Combined checklist preview</div>
                                <div id="task-template-preview-body" class="small"></div>
                            </div>
                        @endif
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" id="task_title" required maxlength="255" class="form-control form-control-lg" autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="task_description" rows="6" class="form-control" placeholder="What needs to be done?"></textarea>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="tk-card tk-card-padded">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status_key" class="form-select">
                            @foreach($statuses as $s)
                                <option value="{{ $s->key }}" @selected($s->key === 'backlog')>{{ $s->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            @foreach(['low','normal','high','urgent','critical'] as $p)
                                <option value="{{ $p }}" @selected($p === 'normal')>{{ ucfirst($p) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Primary assignee</label>
                        <select name="primary_assignee_id" class="form-select">
                            <option value="">Unassigned</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        @include('tasks::partials.chip-picker', [
                            'name'      => 'assignees',
                            'label'     => 'Additional assignees (multi-select)',
                            'icon'      => 'fa-user-group',
                            'options'   => $members->map(fn ($m) => (object) ['id' => $m->id, 'label' => $m->name, 'sub' => $m->email]),
                            'selected'  => [],
                            'emptyHint' => 'No co-assignees yet — click users to add them.',
                        ])
                        <small class="text-muted d-block mt-1"><i class="fa-solid fa-circle-info"></i> Tip: anyone selected here will also receive a notification and see the task on their list. The <em>Primary assignee</em> above is the owner who appears on cards.</small>
                    </div>
                    <div class="mb-3">
                        @include('tasks::partials.chip-picker', [
                            'name'      => 'watchers',
                            'label'     => 'Watchers (notified on changes, not assigned)',
                            'icon'      => 'fa-eye',
                            'options'   => $members->map(fn ($m) => (object) ['id' => $m->id, 'label' => $m->name, 'sub' => $m->email]),
                            'selected'  => [],
                            'emptyHint' => 'Pick users who should be kept in the loop.',
                        ])
                    </div>
                    @if($departments->count())
                    <div class="mb-3">
                        @include('tasks::partials.chip-picker', [
                            'name'      => 'departments',
                            'label'     => 'Departments (multi-select)',
                            'icon'      => 'fa-building',
                            'options'   => $departments->map(fn ($d) => (object) ['id' => $d->id, 'label' => $d->name]),
                            'selected'  => [],
                            'emptyHint' => 'Tag the task with one or more departments.',
                        ])
                    </div>
                    @endif
                    @if($tags->count())
                    <div class="mb-3">
                        @include('tasks::partials.chip-picker', [
                            'name'      => 'tag_ids',
                            'label'     => 'Tags',
                            'icon'      => 'fa-tag',
                            'options'   => $tags->map(fn ($t) => (object) ['id' => $t->id, 'label' => $t->name, 'color' => $t->color]),
                            'selected'  => [],
                            'emptyHint' => 'No tags selected.',
                        ])
                    </div>
                    @endif
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label">Start</label><input type="date" name="start_date" class="form-control"></div>
                        <div class="col-6"><label class="form-label">Due</label><input type="datetime-local" name="due_at" class="form-control"></div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-6"><label class="form-label">Story points</label><input type="number" name="story_points" min="0" class="form-control"></div>
                        <div class="col-6"><label class="form-label">Estimate (min)</label><input type="number" name="estimate_minutes" min="0" class="form-control"></div>
                    </div>
                </div>
                <div class="mt-3 d-flex justify-content-end gap-2">
                    <a href="{{ route('tasks.board', $workspace) }}" class="btn-tk-ghost">Cancel</a>
                    <button class="btn-tk">Create task</button>
                </div>
            </div>
        </div>
    </form>
    <script>
        (function () {
            var el = document.getElementById('tasks-template-data');
            var templates = [];
            try { templates = el ? JSON.parse(el.textContent || '[]') : []; } catch (e) { templates = []; }
            var byId = {};
            templates.forEach(function (t) { byId[String(t.id)] = t; });

            var picker = document.querySelector('.tk-chip-picker[data-name="task_template_ids"]');
            var previewWrap = document.getElementById('task-template-preview');
            var previewBody = document.getElementById('task-template-preview-body');
            var titleInput = document.getElementById('task_title');
            var descInput = document.getElementById('task_description');
            if (!picker || !previewWrap || !previewBody) return;

            function escapeHtml(s) {
                var d = document.createElement('div');
                d.textContent = s;
                return d.innerHTML;
            }

            function selectedTemplates() {
                return Array.from(picker.querySelectorAll('.tk-chip-opt.is-selected'))
                    .map(function (opt) { return byId[opt.dataset.optId]; })
                    .filter(Boolean);
            }

            // function renderPreview(list) {
            //     if (!list.length) {
            //         previewWrap.classList.add('d-none');
            //         return;
            //     }
            //     previewWrap.classList.remove('d-none');
            //     var html = '';
            //     list.forEach(function (t) {
            //         html += '<div class="mb-3 pb-2 border-bottom"><div class="fw-semibold text-primary">' + escapeHtml(t.name || 'Template') + '</div>';
            //         if (t.checklists && t.checklists.length) {
            //             t.checklists.forEach(function (g) {
            //                 html += '<div class="mb-2 ms-1"><div class="fw-semibold">' + escapeHtml(g.title) + '</div><ul class="mb-0 ps-3">';
            //                 (g.items || []).forEach(function (it) {
            //                     html += '<li>' + escapeHtml(it.label) + '</li>';
            //                 });
            //                 html += '</ul></div>';
            //             });
            //         } else {
            //             html += '<span class="text-muted ms-1">No checklist items.</span>';
            //         }
            //         if (t.require_assignee) {
            //             html += '<div class="mt-1 small text-warning ms-1"><i class="fa-solid fa-user-check me-1"></i>Requires primary assignee</div>';
            //         }
            //         html += '</div>';
            //     });
            //     previewBody.innerHTML = html;
            // }
function renderPreview(list) {
    if (!list.length) {
        previewWrap.classList.add('d-none');
        return;
    }

    previewWrap.classList.remove('d-none');

    var html = '';

    list.forEach(function (t) {

        html += `
            <div class="mb-3 pb-2 border-bottom">
                <div class="fw-semibold text-primary">
                    ${escapeHtml(t.name || 'Template')}
                </div>
        `;

        if (t.checklists && t.checklists.length) {

            t.checklists.forEach(function (g, groupIndex) {

                html += `
                    <div class="mb-2 ms-1">
                        <div class="fw-semibold mb-2">
                            ${escapeHtml(g.title)}
                        </div>
                `;

                (g.items || []).forEach(function (it, itemIndex) {
                    var inputId = 'preview_' + t.id + '_' + groupIndex + '_' + itemIndex;
                    html += `
                        <div class="form-check ms-3 mb-1">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                name="selected_checklists[]"
                                value="${t.id}:${groupIndex}:${itemIndex}"
                                id="${inputId}"
                            >
                            <label class="form-check-label" for="${inputId}">
                                ${escapeHtml(it.label)}
                            </label>
                        </div>
                    `;
                });

                html += `</div>`;
            });

        } else {

            html += `
                <span class="text-muted ms-1">
                    No checklist items.
                </span>
            `;

        }

        if (t.require_assignee) {
            html += `
                <div class="mt-2 small text-warning ms-1">
                    <i class="fa-solid fa-user-check me-1"></i>
                    Requires primary assignee
                </div>
            `;
        }

        html += `</div>`;
    });

    previewBody.innerHTML = html;
}
            function applyDefaults(list) {
                if (!list.length) return;
                var titleParts = [];
                var descParts = [];
                var estimateSum = 0;
                var hasEstimate = false;
                list.forEach(function (t) {
                    if (t.default_title) titleParts.push(t.default_title);
                    if (t.default_description) descParts.push(t.default_description);
                    if (t.estimate_minutes) { estimateSum += parseInt(t.estimate_minutes, 10) || 0; hasEstimate = true; }
                });
                if (titleInput && !String(titleInput.value || '').trim() && titleParts.length) {
                    titleInput.value = titleParts.join(' / ');
                }
                if (descInput && !String(descInput.value || '').trim() && descParts.length) {
                    descInput.value = descParts.join('\n\n');
                }
                var pri = document.querySelector('select[name="priority"]');
                if (pri) {
                    for (var i = 0; i < list.length; i++) {
                        if (list[i].default_priority) { pri.value = list[i].default_priority; break; }
                    }
                }
                var est = document.querySelector('input[name="estimate_minutes"]');
                if (est && hasEstimate && !String(est.value || '').trim()) {
                    est.value = String(estimateSum);
                }
            }

            function onChange() {
                var list = selectedTemplates();
                renderPreview(list);
                applyDefaults(list);
            }

            picker.addEventListener('click', function () { setTimeout(onChange, 0); });
            picker.addEventListener('tk-chip-refresh', onChange);
            onChange();
        })();
    </script>
@endsection
