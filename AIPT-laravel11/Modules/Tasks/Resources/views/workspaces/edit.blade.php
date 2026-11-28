@extends('tasks::layouts.app')

@section('title', $workspace->name . ' · Settings')

@section('content')
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('tasks.board', $workspace) }}" class="text-muted me-3"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="mb-0">{{ $workspace->name }} <span class="text-muted small">· settings</span></h2>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <form method="post" action="{{ route('tasks.workspaces.update', $workspace) }}" class="tk-card tk-card-padded">
                @csrf @method('PUT')
                <h5 class="mb-3">General</h5>
                <div class="mb-3"><label class="form-label">Name</label><input type="text" name="name" class="form-control" required value="{{ old('name', $workspace->name) }}"></div>
                <div class="mb-3"><label class="form-label">Description</label><textarea name="description" rows="3" class="form-control">{{ old('description', $workspace->description) }}</textarea></div>
                <div class="row g-2">
                    <div class="col-sm-6"><label class="form-label">Color</label><input type="color" name="color" class="form-control form-control-color" value="{{ $workspace->color }}"></div>
                    <div class="col-sm-6"><label class="form-label">Icon</label><input type="text" name="icon" class="form-control" value="{{ $workspace->icon }}"></div>
                </div>
                <div class="text-end mt-3"><button class="btn-tk">Save</button></div>
            </form>

            <div class="tk-card tk-card-padded mt-3">
                <h5 class="mb-3">Status columns</h5>
                <table class="table table-sm align-middle">
                    <thead><tr><th>Label</th><th>Category</th><th>Color</th><th>WIP</th><th></th></tr></thead>
                    <tbody>
                        @foreach($columns as $col)
                            <tr>
                                <form method="post" action="{{ route('tasks.workspaces.columns.update', [$workspace, $col]) }}">
                                    @csrf @method('PATCH')
                                    <td><input type="text" name="label" value="{{ $col->label }}" class="form-control form-control-sm"></td>
                                    <td>
                                        <select name="category" class="form-select form-select-sm">
                                            @foreach(['backlog','active','done'] as $cat)
                                                <option value="{{ $cat }}" @selected($col->category === $cat)>{{ ucfirst($cat) }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="color" name="color" value="{{ $col->color }}" class="form-control form-control-color form-control-sm"></td>
                                    <td><input type="number" min="0" max="99" name="wip_limit" value="{{ $col->wip_limit }}" class="form-control form-control-sm" style="width:80px;"></td>
                                    <td><button class="btn-tk-ghost btn-sm">Save</button></td>
                                </form>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <form method="post" action="{{ route('tasks.workspaces.columns.add', $workspace) }}" class="d-flex gap-2 align-items-center mt-2">
                    @csrf
                    <input type="text" name="label" placeholder="New column label" class="form-control form-control-sm" required>
                    <select name="category" class="form-select form-select-sm" style="width:140px;">
                        @foreach(['backlog','active','done'] as $cat)<option value="{{ $cat }}">{{ ucfirst($cat) }}</option>@endforeach
                    </select>
                    <input type="color" name="color" class="form-control form-control-color form-control-sm" value="#6c757d">
                    <button class="btn-tk btn-sm">Add</button>
                </form>
            </div>

            <form method="post" action="{{ route('tasks.workspaces.wip.save', $workspace) }}" class="tk-card tk-card-padded mt-3">
                @csrf
                <h5 class="mb-2">WIP limit</h5>
                <div class="text-muted small mb-3">Maximum open tasks per employee in this workspace. Set 0 to disable.</div>
                <div class="d-flex gap-2 align-items-end">
                    <div class="flex-grow-1">
                        <label class="form-label small text-muted mb-1">Open tasks limit</label>
                        <input type="number" min="0" max="500" name="wip_limit" value="{{ (int) (($workspace->settings['wip_limit'] ?? config('tasks.wip.default_limit', 5)) ?: 0) }}" class="form-control">
                    </div>
                    <button class="btn-tk" style="height: 40px;">Save</button>
                </div>
            </form>
        </div>

        <div class="col-lg-6">
            <div class="tk-card tk-card-padded">
                <h5 class="mb-3">Members</h5>
                <table class="table table-sm align-middle">
                    <thead><tr><th>Name</th><th>Role</th><th></th></tr></thead>
                    <tbody>
                        @foreach($members as $m)
                            <tr>
                                <td>{{ $m->user?->name ?? '#' . $m->user_id }}<div class="text-muted small">{{ $m->user?->email }}</div></td>
                                <td><span class="tk-chip">{{ ucfirst($m->role) }}</span></td>
                                <td class="text-end">
                                    @if($m->role !== 'owner')
                                        <form method="post" action="{{ route('tasks.workspaces.members.remove', [$workspace, $m->user_id]) }}" onsubmit="return confirm('Remove member?')" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button class="btn-tk-ghost btn-sm" title="Remove"><i class="fa-solid fa-xmark"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <form method="post" action="{{ route('tasks.workspaces.members.add', $workspace) }}" class="d-flex gap-2 align-items-end mt-2">
                    @csrf
                    <div class="flex-grow-1">
                        <label class="form-label small text-muted mb-1">Add member</label>
                        <select name="user_id" id="tasks-add-member-user" required class="form-select form-select-sm">
                            <option value="">Search user…</option>
                            @foreach(($invitableUsers ?? collect()) as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}{{ $u->email ? ' · '.$u->email : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <select name="role" class="form-select form-select-sm" style="width: 140px;">
                        <option value="member">Member</option>
                        <option value="admin">Admin</option>
                        <option value="viewer">Viewer</option>
                    </select>
                    <button class="btn-tk btn-sm">Add</button>
                </form>
            </div>

            @if(($departments ?? collect())->count())
                <div class="tk-card tk-card-padded mt-3">
                    <h5 class="mb-3">Department approval flow</h5>
                    <div class="text-muted small mb-3">
                        Configure the ordered department sequence and select approvers per step. Tasks can only move to the next department when an approver approves.
                    </div>

                    @php
                        $deptLookup = ($departments ?? collect())->keyBy('id');
                        $memberUsers = collect($members ?? [])->map(fn ($m) => $m->user)->filter();
                        $rows = ($flowSteps ?? collect())->sortBy('position')->values();
                        if ($rows->count() === 0) {
                            // Default: create a draft order from department list (not saved until you submit).
                            $rows = ($departments ?? collect())->values()->map(function ($d, $idx) {
                                return (object) [
                                    'department_id' => (int) $d->id,
                                    'position' => (int) $idx,
                                    'is_active' => true,
                                    'approvers' => collect(),
                                ];
                            });
                        }
                    @endphp

                    <form method="post" action="{{ route('tasks.workspaces.department-flow.save', $workspace) }}">
                        @csrf
                        <table class="table table-sm align-middle">
                            <thead>
                                <tr>
                                    <th style="width:120px;">Order</th>
                                    <th>Department</th>
                                    <th>Approvers</th>
                                    <th style="width:90px;">Active</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rows as $i => $step)
                                    @php
                                        $deptId = (int) ($step->department_id ?? 0);
                                        $selApprovers = collect($step->approvers ?? [])->pluck('id')->map(fn ($v) => (int) $v)->all();
                                    @endphp
                                    <tr>
                                        <td>
                                            <input type="number" name="steps[{{ $i }}][position]" class="form-control form-control-sm" value="{{ (int) ($step->position ?? $i) }}" min="0" max="1000">
                                        </td>
                                        <td>
                                            <select name="steps[{{ $i }}][department_id]" class="form-select form-select-sm" required>
                                                @foreach(($departments ?? collect()) as $d)
                                                    <option value="{{ $d->id }}" @selected((int) $d->id === $deptId)>{{ $d->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="steps[{{ $i }}][approver_ids][]" class="form-select form-select-sm tasks-flow-approvers" multiple>
                                                @foreach($memberUsers as $u)
                                                    <option value="{{ $u->id }}" @selected(in_array((int) $u->id, $selApprovers, true))>{{ $u->name }}{{ $u->email ? ' · ' . $u->email : '' }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <input type="hidden" name="steps[{{ $i }}][is_active]" value="0">
                                            <input type="checkbox" name="steps[{{ $i }}][is_active]" value="1" @checked((bool) ($step->is_active ?? true))>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>

                        <div class="text-end">
                            <button class="btn-tk btn-sm"><i class="fa-solid fa-check"></i> Save flow</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('head')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">
@endpush

@push('scripts')
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        (function () {
            var el = document.getElementById('tasks-add-member-user');
            if (!el || typeof jQuery === 'undefined' || !jQuery.fn || !jQuery.fn.select2) return;
            jQuery(el).select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Search user…'
            });

            jQuery('.tasks-flow-approvers').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select approvers…'
            });
        })();
    </script>
@endpush
