@php
    $templates = $templates ?? collect();
    $templateJson = $templateJson ?? [];
    $selected = collect($selected ?? old('task_template_ids', []))->map(fn ($v) => (int) $v)->all();
    $compact = !empty($compact);
    $hint = $hint ?? 'Select templates to preview checklists. On save, new templates add their checklists to this task.';
    $pickerId = 'task-template-preview-' . ($pickerSuffix ?? 'main');
@endphp

<div data-task-template-picker>
@if($templates->isEmpty())
    <p class="small text-muted mb-0">No active templates for this workspace. @can('tasks-task-template-manage')<a href="{{ route('tasks.task-templates.create') }}">Create one</a>@endcan</p>
@else
    <script type="application/json" class="tasks-template-data">@json($templateJson)</script>
    @if($compact)
        <label class="form-label small text-muted mb-1"><i class="fa-solid fa-clipboard-list me-1"></i>Task templates</label>
    @endif
    @include('tasks::partials.chip-picker', [
        'name'       => 'task_template_ids',
        'label'      => $compact ? null : 'Task templates',
        'icon'       => 'fa-clipboard-list',
        'searchable' => true,
        'options'    => $templates->map(fn ($tpl) => (object) [
            'id'    => $tpl->id,
            'label' => $tpl->name . ($tpl->workspace_id === null ? ' (all workspaces)' : ''),
        ]),
        'selected'   => $selected,
        'emptyHint'  => 'Pick one or more templates…',
    ])
    <small class="text-muted d-block mt-1">{{ $hint }}</small>
    <div class="mb-0 mt-2 d-none border rounded p-3 bg-light task-template-preview-wrap" id="{{ $pickerId }}">
        <div class="fw-semibold mb-2 text-secondary small text-uppercase">Checklist preview</div>
        <div class="task-template-preview-body small"></div>
    </div>
@endif
</div>

@once
    @push('scripts')
    <script>
        (function () {
            function escapeHtml(s) {
                var d = document.createElement('div');
                d.textContent = s;
                return d.innerHTML;
            }

            function initTemplatePicker(root) {
                if (!root || root.dataset.tplBound) return;
                var dataEl = root.querySelector('.tasks-template-data');
                var picker = root.querySelector('.tk-chip-picker[data-name="task_template_ids"]');
                var previewWrap = root.querySelector('.task-template-preview-wrap');
                var previewBody = root.querySelector('.task-template-preview-body');
                if (!picker || !previewWrap || !previewBody) return;
                root.dataset.tplBound = '1';

                var templates = [];
                try { templates = dataEl ? JSON.parse(dataEl.textContent || '[]') : []; } catch (e) { templates = []; }
                var byId = {};
                templates.forEach(function (t) { byId[String(t.id)] = t; });

                function selectedTemplates() {
                    return Array.from(picker.querySelectorAll('.tk-chip-opt.is-selected'))
                        .map(function (opt) { return byId[opt.dataset.optId]; })
                        .filter(Boolean);
                }

                function renderPreview(list) {
                    if (!list.length) {
                        previewWrap.classList.add('d-none');
                        return;
                    }
                    previewWrap.classList.remove('d-none');
                    var html = '';
                    list.forEach(function (t) {
                        html += '<div class="mb-3 pb-2 border-bottom"><div class="fw-semibold text-primary">' + escapeHtml(t.name || 'Template') + '</div>';
                        if (t.checklists && t.checklists.length) {
                            t.checklists.forEach(function (g) {
                                html += '<div class="mb-2 ms-1"><div class="fw-semibold">' + escapeHtml(g.title) + '</div><ul class="mb-0 ps-3">';
                                (g.items || []).forEach(function (it) {
                                    html += '<li>' + escapeHtml(it.label) + '</li>';
                                });
                                html += '</ul></div>';
                            });
                        } else {
                            html += '<span class="text-muted ms-1">No checklist items.</span>';
                        }
                        if (t.require_assignee) {
                            html += '<div class="mt-1 small text-warning ms-1"><i class="fa-solid fa-user-check me-1"></i>Requires primary assignee</div>';
                        }
                        html += '</div>';
                    });
                    previewBody.innerHTML = html;
                }

                function onChange() {
                    renderPreview(selectedTemplates());
                }

                picker.addEventListener('click', function () { setTimeout(onChange, 0); });
                picker.addEventListener('tk-chip-refresh', onChange);
                onChange();
            }

            document.querySelectorAll('[data-task-template-picker]').forEach(initTemplatePicker);
            new MutationObserver(function (muts) {
                muts.forEach(function (m) {
                    m.addedNodes.forEach(function (n) {
                        if (n.nodeType !== 1) return;
                        if (n.matches && n.matches('[data-task-template-picker]')) initTemplatePicker(n);
                        n.querySelectorAll && n.querySelectorAll('[data-task-template-picker]').forEach(initTemplatePicker);
                    });
                });
            }).observe(document.body, { childList: true, subtree: true });
        })();
    </script>
    @endpush
@endonce
