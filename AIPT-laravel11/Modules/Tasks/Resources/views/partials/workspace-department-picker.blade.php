@php
    $departments = $departments ?? collect();
    $allWorkspaces = $allWorkspaces ?? collect();
    $selectedDeptIds = collect($selectedDeptIds ?? [])->map(fn ($v) => (int) $v)->all();
    $selectedWorkspaceIds = collect($selectedWorkspaceIds ?? [])->map(fn ($v) => (int) $v)->all();
    $workspaceOptions = $allWorkspaces->map(function ($w) use ($workspaceDepartmentMap) {
        $deptIds = $workspaceDepartmentMap[$w->id] ?? [];
        return (object) [
            'id' => $w->id,
            'label' => $w->name,
            'color' => $w->color,
            'department_ids' => $deptIds,
        ];
    });
@endphp

<div class="tk-workspace-dept-pickers" data-ws-dept-picker>
    @if($departments->count())
        <div class="mb-2" data-dept-filter-picker>
            @include('tasks::partials.chip-picker', [
                'name'       => '_department_filter',
                'label'      => 'Departments',
                'icon'       => 'fa-building',
                'options'    => $departments->map(fn ($d) => (object) ['id' => $d->id, 'label' => $d->name]),
                'selected'   => $selectedDeptIds,
                'searchable' => true,
                'emptyHint'  => 'All departments — pick to filter workspaces below.',
            ])
        </div>
    @endif

    <div data-workspace-picker>
        @include('tasks::partials.chip-picker', [
            'name'       => 'workspace_ids',
            'label'      => 'Workspaces',
            'icon'       => 'fa-folder-tree',
            'options'    => $workspaceOptions,
            'selected'   => $selectedWorkspaceIds,
            'searchable' => true,
            'emptyHint'  => 'Select one or more workspaces for this task.',
        ])
    </div>
</div>

@once
    @push('scripts')
    <script>
        (function () {
            function parseDeptIds(str) {
                if (!str) return [];
                return str.split(',').map(s => parseInt(s, 10)).filter(Boolean);
            }

            function selectedDeptIds(root) {
                const deptPicker = root.querySelector('[data-dept-filter-picker] .tk-chip-picker');
                if (!deptPicker) return [];
                return Array.from(deptPicker.querySelectorAll('.tk-chip-opt.is-selected'))
                    .map(o => parseInt(o.dataset.optId, 10))
                    .filter(Boolean);
            }

            function workspaceMatches(deptIds, filterIds) {
                if (!filterIds.length) return true;
                if (!deptIds.length) return true;
                return deptIds.some(id => filterIds.includes(id));
            }

            function applyWorkspaceFilter(root) {
                const wsPicker = root.querySelector('[data-workspace-picker] .tk-chip-picker');
                if (!wsPicker) return;
                const filterIds = selectedDeptIds(root);
                wsPicker.querySelectorAll('.tk-chip-opt').forEach(opt => {
                    const deptIds = parseDeptIds(opt.dataset.deptIds || '');
                    const show = workspaceMatches(deptIds, filterIds);
                    opt.classList.toggle('is-hidden', !show);
                    if (!show) {
                        opt.classList.remove('is-selected');
                        const inp = opt.querySelector('input[type="checkbox"]');
                        if (inp) inp.checked = false;
                    }
                });
                wsPicker.dispatchEvent(new CustomEvent('tk-chip-refresh'));
            }

            function bind(root) {
                if (root.dataset.bound) return;
                root.dataset.bound = '1';
                const deptPicker = root.querySelector('[data-dept-filter-picker] .tk-chip-picker');
                if (deptPicker) {
                    deptPicker.addEventListener('click', () => setTimeout(() => applyWorkspaceFilter(root), 0));
                }
                applyWorkspaceFilter(root);
            }

            document.querySelectorAll('[data-ws-dept-picker]').forEach(bind);
            new MutationObserver(muts => {
                muts.forEach(m => m.addedNodes.forEach(n => {
                    if (n.nodeType === 1) {
                        if (n.matches?.('[data-ws-dept-picker]')) bind(n);
                        n.querySelectorAll?.('[data-ws-dept-picker]').forEach(bind);
                    }
                }));
            }).observe(document.body, { childList: true, subtree: true });
        })();
    </script>
    @endpush
@endonce
