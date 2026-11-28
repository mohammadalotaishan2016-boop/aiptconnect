@extends('tasks::layouts.app')

@section('title', $task->reference . ' · ' . $task->title)

@section('content')
    <div class="d-flex align-items-start gap-3 mb-3">
        <a href="{{ route('tasks.board', $workspace) }}" class="text-muted mt-1"><i class="fa-solid fa-arrow-left"></i></a>
        <div class="flex-grow-1">
            <div class="text-muted small">{{ $workspace->name }} · {{ $task->reference }}</div>
            <h2 class="mb-1">{{ $task->title }}</h2>
            <div class="d-flex gap-2 align-items-center flex-wrap mt-2">
                @php $col = $statuses->firstWhere('key', $task->status_key); @endphp
                <span class="tk-chip tk-chip-solid" style="background: {{ $col?->color ?? '#6c757d' }};">{{ $col?->label ?? $task->status_key }}</span>
                <span class="tk-chip tk-pri-{{ $task->priority }}"><i class="fa-solid fa-flag"></i> {{ ucfirst($task->priority) }}</span>
                @if($task->due_at)
                    <span class="tk-chip {{ $task->is_overdue ? 'text-danger fw-bold' : '' }}">
                        <i class="fa-regular fa-calendar"></i> Due {{ $task->due_at->format('M j, Y g:i a') }}
                    </span>
                @endif
                @if($task->primaryAssignee)
                    <span class="tk-chip"><i class="fa-solid fa-user"></i> {{ $task->primaryAssignee->name }} <span class="text-muted small ms-1">· primary</span></span>
                @endif
                @if($task->assignees->count() > 1 || ($task->assignees->count() === 1 && $task->assignees->first()->id !== $task->primary_assignee_id))
                    <span class="tk-chip" title="{{ $task->assignees->pluck('name')->implode(', ') }}">
                        <span class="d-inline-flex" style="margin-right:4px;">
                            @foreach($task->assignees->take(5) as $idx => $u)
                                <span style="display:inline-block;width:22px;height:22px;border-radius:50%;background:hsl({{ ($u->id * 47) % 360 }} 60% 55%);color:#fff;text-align:center;line-height:22px;font-size:10px;font-weight:600;border:2px solid var(--tk-card);margin-left:{{ $idx > 0 ? '-6px' : '0' }};">
                                    {{ strtoupper(mb_substr($u->name, 0, 1)) }}
                                </span>
                            @endforeach
                            @if($task->assignees->count() > 5)
                                <span style="display:inline-block;padding:0 6px;border-radius:11px;background:var(--tk-bg);font-size:10px;line-height:22px;margin-left:-6px;border:2px solid var(--tk-card);">+{{ $task->assignees->count() - 5 }}</span>
                            @endif
                        </span>
                        {{ $task->assignees->count() }} assignee{{ $task->assignees->count() === 1 ? '' : 's' }}
                    </span>
                @endif
                @php $taskDeptIds = $task->departments->pluck('department_id'); @endphp
                @if($taskDeptIds->count() > 0)
                    @php $deptLookup = $departments->keyBy('id'); @endphp
                    @foreach($taskDeptIds as $did)
                        <span class="tk-chip" style="background: rgba(99,102,241,.1); border-color: rgba(99,102,241,.3);"><i class="fa-solid fa-building"></i> {{ $deptLookup[$did]->name ?? ('Dept #' . $did) }}</span>
                    @endforeach
                @endif
                <span class="tk-chip"><i class="fa-regular fa-clock"></i>
                    @php
                        $hdrLive = ($activeTimer ?? null) ? (int) now()->diffInSeconds($activeTimer->started_at, true) : 0;
                        $hdrSec = ($totalTimeSpentSeconds ?? 0) + $hdrLive;
                    @endphp
                    {{ \Modules\Tasks\Support\TasksTimeFormat::secondsToLabel((int) $hdrSec) }} logged
                </span>
            </div>
        </div>
        <div class="d-flex gap-2">
            <form method="post" action="{{ route('tasks.chat.task.open', [$workspace, $task]) }}">
                @csrf
                <button class="btn-tk-ghost"><i class="fa-solid fa-comments"></i> Open chat</button>
            </form>
            <form method="post" action="{{ route('tasks.destroy', [$workspace, $task]) }}" onsubmit="return confirm('Delete this task?')">
                @csrf @method('DELETE')
                <button class="btn-tk-ghost text-danger"><i class="fa-regular fa-trash-can"></i></button>
            </form>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="tk-card tk-card-padded">
                <div class="tk-tabs" id="tk-tabs">
                    <div class="tk-tab active" data-tab="overview">Overview</div>
                    <div class="tk-tab" data-tab="comments">Comments ({{ $task->comments->count() }})</div>
                    <div class="tk-tab" data-tab="files">Files ({{ $task->attachments->count() }})</div>
                    <div class="tk-tab" data-tab="history">History</div>
                    <div class="tk-tab" data-tab="sync">Sync ({{ $task->links->count() }})</div>
                </div>

                <div data-pane="overview">
                    <h6 class="text-muted text-uppercase small mb-2">Description</h6>
                    <div style="white-space: pre-wrap;">{{ $task->description ?: '—' }}</div>

                    @if($task->checklists->count())
                        <hr>
                        <h6 class="text-muted text-uppercase small mb-2">Checklists ({{ $task->progress }}% complete)</h6>
                        @foreach($task->checklists as $cl)
                            <div class="mb-3">
                                <strong>{{ $cl->title }}</strong>
                                <ul class="list-unstyled mt-2">
                                    @foreach($cl->items as $it)
                                        <li class="d-flex align-items-center gap-2">
                                            <input type="checkbox"
                                                @checked($it->done_at)
                                                onchange="fetch('{{ route('tasks.checklists.items.toggle', [$workspace, $task, $cl, $it]) }}', { method: 'PATCH', headers: { 'X-CSRF-TOKEN': window.AIPT_TASKS.csrf, 'Accept': 'application/json' } });">
                                            <span class="{{ $it->done_at ? 'text-decoration-line-through text-muted' : '' }}">{{ $it->label }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                <form method="post" action="{{ route('tasks.checklists.items.store', [$workspace, $task, $cl]) }}" class="d-flex gap-2 mt-2">
                                    @csrf
                                    <input name="label" placeholder="Add item…" required class="form-control form-control-sm">
                                    <button class="btn-tk-ghost btn-sm">Add</button>
                                </form>
                            </div>
                        @endforeach
                    @endif

                    <hr>
                    <form method="post" action="{{ route('tasks.checklists.store', [$workspace, $task]) }}" class="d-flex gap-2">
                        @csrf
                        <input type="text" name="title" placeholder="New checklist title" required class="form-control form-control-sm">
                        <button class="btn-tk-ghost btn-sm"><i class="fa-solid fa-plus"></i> Add checklist</button>
                    </form>

                    <hr>
                    <h6 class="text-muted text-uppercase small mb-2">Log time</h6>
                    <form method="post" action="{{ route('tasks.time.log', [$workspace, $task]) }}" class="d-flex gap-2 align-items-end">
                        @csrf
                        <div><label class="form-label small">Minutes</label><input type="number" name="duration_minutes" min="1" max="1440" required class="form-control form-control-sm" style="width:120px;"></div>
                        <div class="flex-grow-1"><label class="form-label small">Note</label><input type="text" name="note" maxlength="255" class="form-control form-control-sm" placeholder="What did you do?"></div>
                        <button class="btn-tk btn-sm">Log</button>
                    </form>
                </div>

                <div data-pane="comments" style="display:none;">
                    <form method="post" action="{{ route('tasks.comments.store', [$workspace, $task]) }}" enctype="multipart/form-data">
                        @csrf
                        <script type="application/json" id="tasks-mention-users">@json(($members ?? collect())->map(fn ($u) => ['id' => (int) $u->id, 'name' => (string) $u->name, 'email' => (string) ($u->email ?? '')])->values())</script>
                        <div class="position-relative mb-2" style="overflow: visible;">
                            <textarea name="body" rows="3" class="form-control" placeholder="Add a comment… type @ to mention someone" id="comment-body">{{ old('body') }}</textarea>
                            <div class="list-group position-absolute shadow d-none" id="tasks-mention-box" style="z-index: 1050; left: 0; right: 0; top: 100%; max-height: 220px; overflow: auto;"></div>
                        </div>
                        <div id="tasks-mentioned-user-inputs"></div>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <input type="file" name="attachments[]" multiple class="form-control form-control-sm" style="max-width: 320px;">
                            <button type="button" class="btn-tk-ghost btn-sm" id="btn-record"><i class="fa-solid fa-microphone"></i> Record</button>
                            <span id="rec-status" class="text-muted small"></span>
                            <button class="btn-tk btn-sm ms-auto">Comment</button>
                        </div>
                        <input type="hidden" name="voice_payload" id="voice-payload">
                    </form>
                    <hr>
                    @forelse($task->comments as $c)
                        <div id="comment-{{ $c->id }}" class="d-flex gap-2 mb-3">
                            <div class="tk-avatar" style="background: var(--tk-accent-2);">{{ strtoupper(mb_substr($c->user?->name ?? '?', 0, 1)) }}</div>
                            <div class="flex-grow-1 tk-card tk-card-padded" style="padding: 10px 14px;">
                                <div class="d-flex align-items-center justify-content-between">
                                    <strong>{{ $c->user?->name ?? 'User' }}</strong>
                                    <span class="text-muted small">{{ $c->created_at?->diffForHumans() }}</span>
                                </div>
                                @if($c->body)<div class="mt-1 comment-body">{!! \Modules\Tasks\Support\CommentMentions::formatBody($c->body, $members ?? collect()) !!}</div>@endif
                                @foreach($c->attachments as $a)
                                    <div class="mt-2">
                                        @if($a->isAudio())
                                            <audio controls src="{{ route('tasks.comments.attachments.download', [$workspace, $task, $c, $a]) }}" preload="none"></audio>
                                        @elseif($a->isImage())
                                            <a href="{{ route('tasks.comments.attachments.download', [$workspace, $task, $c, $a]) }}" target="_blank">
                                                <img src="{{ \Illuminate\Support\Facades\Storage::disk($a->disk)->url($a->path) }}" alt="" style="max-width: 220px; border-radius: 8px;">
                                            </a>
                                        @else
                                            <a href="{{ route('tasks.comments.attachments.download', [$workspace, $task, $c, $a]) }}" class="tk-chip"><i class="fa-solid fa-paperclip"></i> {{ $a->original_name }}</a>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="text-muted">No comments yet.</div>
                    @endforelse
                </div>

                <div data-pane="files" style="display:none;">
                    <form method="post" action="{{ route('tasks.attachments.store', [$workspace, $task]) }}" enctype="multipart/form-data" class="d-flex gap-2 mb-3">
                        @csrf
                        <input type="file" name="files[]" multiple required class="form-control form-control-sm">
                        <button class="btn-tk btn-sm">Upload</button>
                    </form>
                    <table class="table table-sm">
                        <tbody>
                        @forelse($task->attachments as $a)
                            <tr>
                                <td><i class="fa-solid fa-paperclip me-1"></i> {{ $a->original_name }}</td>
                                <td class="text-muted small">{{ number_format($a->size_bytes / 1024, 1) }} KB</td>
                                <td>{{ $a->uploader?->name }}</td>
                                <td class="text-end">
                                    <a class="btn-tk-ghost btn-sm" href="{{ route('tasks.attachments.download', [$workspace, $task, $a]) }}">Download</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted text-center py-3">No attachments yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div data-pane="history" style="display:none;">
                    @forelse($history as $h)
                        <div class="tk-history-item">
                            <div class="tk-history-icon"><i class="fa-solid fa-history"></i></div>
                            <div class="flex-grow-1">
                                <div><strong>{{ $h->actor?->name ?? 'System' }}</strong> {{ $h->describe() }}</div>
                                <div class="text-muted small">{{ $h->created_at?->diffForHumans() }} · {{ $h->action }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted">No history yet.</div>
                    @endforelse
                    <div class="mt-3">{{ $history->links() }}</div>
                </div>

                <div data-pane="sync" id="tab-sync" style="display:none;">
                    <h6 class="text-muted text-uppercase small mb-2">Spawn record in another module</h6>
                    <form id="spawn-form" method="post" action="" enctype="multipart/form-data">
                        @csrf
                        <div class="d-flex gap-2 align-items-end mb-3">
                            <div>
                                <label class="form-label small">Target module</label>
                                <select id="spawn-module" class="form-select form-select-sm">
                                    <option value="">Choose…</option>
                                    @foreach($syncTargets as $alias => $cfg)
                                        <option value="{{ $alias }}">{{ $cfg['label'] ?? $alias }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div id="spawn-fields" class="d-flex gap-2 flex-wrap"></div>
                            <button class="btn-tk btn-sm">Spawn</button>
                        </div>
                    </form>
                    <hr>
                    <h6 class="text-muted text-uppercase small mb-2">Linked records</h6>
                    <table class="table table-sm">
                        <thead><tr><th>Module</th><th>Type</th><th>ID</th><th>Label</th><th></th></tr></thead>
                        <tbody>
                        @forelse($task->links as $link)
                            <tr>
                                <td><span class="tk-chip">{{ $link->target_module }}</span> @if($link->was_spawned)<span class="text-success small">spawned</span>@endif</td>
                                <td><code class="small">{{ class_basename($link->target_type) }}</code></td>
                                <td>#{{ $link->target_id }}</td>
                                <td>{{ $link->target_label }}</td>
                                <td class="text-end">
                                    <form method="post" action="{{ route('tasks.sync.unlink', [$workspace, $task, $link]) }}" onsubmit="return confirm('Remove link?')">
                                        @csrf @method('DELETE')
                                        <button class="btn-tk-ghost btn-sm text-danger"><i class="fa-solid fa-unlink"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted text-center py-3">No links yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>

                    @if(count($task->syncLogs))
                    <hr>
                    <h6 class="text-muted text-uppercase small mb-2">Recent sync activity</h6>
                    <table class="table table-sm">
                        <thead><tr><th>When</th><th>Module</th><th>Action</th><th>Status</th><th>Duration</th><th>Details</th></tr></thead>
                        <tbody>
                            @foreach($task->syncLogs as $log)
                                <tr>
                                    <td class="text-muted small">{{ $log->created_at?->diffForHumans() }}</td>
                                    <td>{{ $log->target_module }}</td>
                                    <td>{{ $log->action }}</td>
                                    <td>
                                        @if($log->status === 'success')<span class="text-success"><i class="fa-solid fa-check"></i> ok</span>
                                        @else<span class="text-danger"><i class="fa-solid fa-xmark"></i> failed</span>@endif
                                    </td>
                                    <td>{{ $log->duration_ms }}ms</td>
                                    <td class="small text-muted">{{ $log->error ?: 'OK' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            @include('tasks::tasks.partials.time-tracker', [
                'workspace' => $workspace,
                'task' => $task,
                'activeTimer' => $activeTimer ?? null,
                'totalTimeSpentSeconds' => $totalTimeSpentSeconds ?? 0,
                'timeEntries' => $timeEntries ?? collect(),
            ])

            @php $deptLookup = ($departments ?? collect())->keyBy('id'); @endphp

            <div class="tk-card tk-card-padded mt-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="mb-0">Department approval flow</h6>
                    @if(($flowSteps ?? collect())->count())
                        <span class="text-muted small">{{ ($flowSteps ?? collect())->count() }} step{{ ($flowSteps ?? collect())->count() === 1 ? '' : 's' }}</span>
                    @endif
                </div>
                @if(!($flowSteps ?? collect())->count())
                    <div class="text-muted small">
                        No flow steps for this ticket yet.
                        <div class="mt-1">
                            - Add departments on this ticket (right sidebar → <strong>Departments</strong> → Save)
                            <br>
                            - Configure sequence + approvers in <a href="{{ route('tasks.workspaces.edit', $workspace) }}">workspace settings</a>
                        </div>
                    </div>
                @else
                    @php
                        $currentLabel = $flowCurrentStep
                            ? ($deptLookup[(int) $flowCurrentStep->department_id]->name ?? ('Dept #' . (int) $flowCurrentStep->department_id))
                            : 'Not started';
                        $nextLabel = $flowNextStep
                            ? ($deptLookup[(int) $flowNextStep->department_id]->name ?? ('Dept #' . (int) $flowNextStep->department_id))
                            : null;
                        $currentApprovers = $flowCurrentStep
                            ? $flowCurrentStep->approvers()->orderBy('users.name')->limit(10)->get(['users.id', 'users.name'])
                            : collect();
                    @endphp

                    <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                        <span class="tk-chip" style="background: rgba(99,102,241,.10); border-color: rgba(99,102,241,.25);">
                            <i class="fa-solid fa-building"></i>
                            <strong class="ms-1">{{ $currentLabel }}</strong>
                        </span>
                        @if($nextLabel)
                            <span class="text-muted small">→</span>
                            <span class="tk-chip">
                                <i class="fa-regular fa-circle-right"></i>
                                <span class="ms-1">Next: {{ $nextLabel }}</span>
                            </span>
                        @endif
                        @if($flowIsFinal)
                            <span class="tk-chip">final</span>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        @foreach(($flowSteps ?? collect()) as $idx => $s)
                            @php
                                $label = $deptLookup[(int) $s->department_id]->name ?? ('Dept #' . (int) $s->department_id);
                                $isCurrent = ($flowCurrentStepId ?? null) && (int) $s->id === (int) $flowCurrentStepId;
                                $isDone = ($flowCurrentStepId ?? null) && ! $isCurrent && ($idx < (int) (($flowSteps ?? collect())->search(fn ($x) => (int) $x->id === (int) $flowCurrentStepId)));
                            @endphp
                            <span class="tk-chip {{ $isCurrent ? 'fw-bold' : '' }}"
                                  style="{{ $isCurrent ? 'background: rgba(34,197,94,.12); border-color: rgba(34,197,94,.35);' : ($isDone ? 'opacity:.65;' : '') }}">
                                @if($isDone)
                                    <i class="fa-solid fa-check text-success"></i>
                                @elseif($isCurrent)
                                    <i class="fa-solid fa-circle-dot"></i>
                                @else
                                    <i class="fa-regular fa-circle"></i>
                                @endif
                                <span class="ms-1">{{ $label }}</span>
                            </span>
                        @endforeach
                    </div>

                    @if($flowCurrentStep)
                        <div class="text-muted small mb-2">
                            Approvers:
                            @if($currentApprovers->count())
                                <strong>{{ $currentApprovers->pluck('name')->implode(', ') }}</strong>
                                @if($flowCurrentStep->approvers()->count() > $currentApprovers->count())
                                    <span class="text-muted">(+{{ $flowCurrentStep->approvers()->count() - $currentApprovers->count() }} more)</span>
                                @endif
                            @else
                                <strong>None configured</strong>
                                <span class="text-muted">— set approvers in <a href="{{ route('tasks.workspaces.edit', $workspace) }}">workspace settings</a>.</span>
                            @endif
                        </div>
                    @endif

                    @if(($flowApprovals ?? collect())->isNotEmpty())
                        <div class="mb-3">
                            <div class="text-muted small text-uppercase mb-1">Approval log</div>
                            <ul class="list-unstyled small mb-0">
                                @foreach($flowApprovals as $appr)
                                    @php
                                        $fromDept = $appr->fromStep
                                            ? ($deptLookup[(int) $appr->fromStep->department_id]->name ?? ('Dept #' . $appr->fromStep->department_id))
                                            : '—';
                                        $toDept = $appr->toStep
                                            ? ($deptLookup[(int) $appr->toStep->department_id]->name ?? ('Dept #' . $appr->toStep->department_id))
                                            : 'Final';
                                    @endphp
                                    <li class="border-bottom py-2">
                                        <div class="d-flex justify-content-between gap-2">
                                            <span><strong>{{ $appr->approvedBy?->name ?? 'User' }}</strong> · {{ $fromDept }} → {{ $toDept }}</span>
                                            <span class="text-muted text-nowrap">{{ $appr->approved_at?->diffForHumans() }}</span>
                                        </div>
                                        @if(filled($appr->note))
                                            <div class="text-muted mt-1"><i class="fa-regular fa-comment me-1"></i>{{ $appr->note }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if(($flowCanApprove ?? false) && ! ($flowIsFinal ?? false))
                        <form method="post" action="{{ route('tasks.department-flow.approve', [$workspace, $task]) }}" class="d-flex flex-column gap-2">
                            @csrf
                            <input type="text" name="approval_note" value="{{ old('approval_note') }}" class="form-control form-control-sm" maxlength="255" placeholder="Approval note (optional)" autocomplete="off">
                            <button type="submit" class="btn-tk">
                                <i class="fa-solid fa-check"></i>
                                Approve & next
                            </button>
                        </form>
                    @elseif(($flowCanApprove ?? false) && ($flowIsFinal ?? false))
                        <form method="post" action="{{ route('tasks.department-flow.complete', [$workspace, $task]) }}" class="d-flex flex-column gap-2">
                            @csrf
                            <input type="text" name="approval_note" value="{{ old('approval_note') }}" class="form-control form-control-sm" maxlength="255" placeholder="Completion note (optional)" autocomplete="off">
                            <button type="submit" class="btn-tk">
                                <i class="fa-solid fa-check-double"></i>
                                Mark done
                            </button>
                        </form>
                    @elseif($flowIsFinal ?? false)
                        <div class="text-muted small">This task is already in the final department step.</div>
                    @else
                        <div class="text-muted small">
                            <strong>You can’t approve this step.</strong>
                            <div class="mt-1">Ask an admin to add you as an approver for the current department in <a href="{{ route('tasks.workspaces.edit', $workspace) }}">workspace settings</a>.</div>
                        </div>
                    @endif
                @endif
            </div>

            <form method="post" action="{{ route('tasks.update', [$workspace, $task]) }}" class="tk-card tk-card-padded">
                @csrf @method('PUT')
                <h6 class="mb-3">Properties</h6>
                @if(isset($allWorkspaces) && $allWorkspaces->isNotEmpty())
                    <div class="mb-3">
                        @include('tasks::partials.workspace-department-picker', [
                            'departments'            => $departments,
                            'allWorkspaces'          => $allWorkspaces,
                            'workspaceDepartmentMap' => $workspaceDepartmentMap ?? [],
                            'selectedDeptIds'        => $selectedDeptIds ?? [],
                            'selectedWorkspaceIds'   => $selectedWorkspaceIds ?? [$workspace->id],
                        ])
                    </div>
                @endif
                @if(isset($templates))
                    <div class="mt-3 mb-3">
                        @include('tasks::partials.task-template-picker', [
                            'templates'      => $templates,
                            'templateJson'   => $templateJson ?? [],
                            'selected'       => $appliedTemplateIds ?? [],
                            'compact'        => true,
                            'pickerSuffix'   => 'show',
                            'hint'           => 'Already applied templates stay selected. Pick additional templates and save to append their checklists.',
                        ])
                    </div>
                @endif
                <div class="mb-2">
                    <label class="form-label small text-muted">Status</label>
                    <select name="status_key" class="form-select form-select-sm">
                        @foreach($statuses as $s)
                            <option value="{{ $s->key }}" @selected($task->status_key === $s->key)>{{ $s->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small text-muted">Priority</label>
                    <select name="priority" class="form-select form-select-sm">
                        @foreach(['low','normal','high','urgent','critical'] as $p)
                            <option value="{{ $p }}" @selected($task->priority === $p)>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small text-muted">Primary assignee</label>
                    <select name="primary_assignee_id" class="form-select form-select-sm">
                        <option value="">Unassigned</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}" @selected($task->primary_assignee_id === $m->id)>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-6"><label class="form-label small text-muted">Start</label><input type="date" name="start_date" class="form-control form-control-sm" value="{{ $task->start_date?->format('Y-m-d') }}"></div>
                    <div class="col-6"><label class="form-label small text-muted">Due</label><input type="datetime-local" name="due_at" class="form-control form-control-sm" value="{{ $task->due_at?->format('Y-m-d\TH:i') }}"></div>
                </div>
                <div class="row g-2 mt-1">
                    <div class="col-6"><label class="form-label small text-muted">Story pts</label><input type="number" name="story_points" min="0" class="form-control form-control-sm" value="{{ $task->story_points }}"></div>
                    <div class="col-6"><label class="form-label small text-muted">Estimate (m)</label><input type="number" name="estimate_minutes" min="0" class="form-control form-control-sm" value="{{ $task->estimate_minutes }}"></div>
                </div>
                <div class="mt-3">
                    @include('tasks::partials.chip-picker', [
                        'name'      => 'assignees',
                        'label'     => 'Co-assignees',
                        'icon'      => 'fa-user-group',
                        'options'   => $members->map(fn ($m) => (object) ['id' => $m->id, 'label' => $m->name, 'sub' => $m->email]),
                        'selected'  => $task->assignees->pluck('id')->all(),
                        'emptyHint' => 'No co-assignees.',
                    ])
                </div>
                <div class="mt-3">
                    @include('tasks::partials.chip-picker', [
                        'name'      => 'watchers',
                        'label'     => 'Watchers',
                        'icon'      => 'fa-eye',
                        'options'   => $members->map(fn ($m) => (object) ['id' => $m->id, 'label' => $m->name, 'sub' => $m->email]),
                        'selected'  => $task->watchers->pluck('id')->all(),
                        'emptyHint' => 'No watchers.',
                    ])
                </div>
                @if($tags->count())
                    <div class="mt-3">
                        @include('tasks::partials.chip-picker', [
                            'name'      => 'tag_ids',
                            'label'     => 'Tags',
                            'icon'      => 'fa-tag',
                            'options'   => $tags->map(fn ($t) => (object) ['id' => $t->id, 'label' => $t->name, 'color' => $t->color]),
                            'selected'  => $task->tags->pluck('id')->all(),
                            'emptyHint' => 'No tags.',
                        ])
                    </div>
                @endif
                <button class="btn-tk w-100 mt-3"><i class="fa-solid fa-save"></i> Save</button>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Tabs
    document.querySelectorAll('#tk-tabs .tk-tab').forEach(t => t.addEventListener('click', () => {
        document.querySelectorAll('#tk-tabs .tk-tab').forEach(x => x.classList.remove('active'));
        t.classList.add('active');
        document.querySelectorAll('[data-pane]').forEach(p => p.style.display = 'none');
        document.querySelector('[data-pane="' + t.dataset.tab + '"]').style.display = '';
    }));
    if (location.hash === '#tab-sync') {
        document.querySelector('#tk-tabs .tk-tab[data-tab="sync"]').click();
    }
    @if(session('open_tab') === 'comments')
        document.querySelector('#tk-tabs .tk-tab[data-tab="comments"]').click();
    @endif
    if (location.hash && location.hash.startsWith('#comment-')) {
        document.querySelector('#tk-tabs .tk-tab[data-tab="comments"]').click();
    }

    // Voice recording for comments
    (function () {
        const btn = document.getElementById('btn-record');
        if (!btn) return;
        let mediaRecorder, chunks = [], stream;
        const status = document.getElementById('rec-status');

        function pickMimeType() {
            if (typeof MediaRecorder === 'undefined' || !MediaRecorder.isTypeSupported) return null;
            const candidates = [
                'audio/webm;codecs=opus',
                'audio/webm',
                'video/webm;codecs=opus',
                'video/webm',
                'audio/ogg;codecs=opus',
                'audio/ogg',
            ];
            for (const t of candidates) {
                try { if (MediaRecorder.isTypeSupported(t)) return t; } catch (e) {}
            }
            return null;
        }

        btn.addEventListener('click', async () => {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
                stream.getTracks().forEach(t => t.stop());
                btn.innerHTML = '<i class="fa-solid fa-microphone"></i> Record';
                return;
            }
            try {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    status.textContent = 'Recording not supported in this browser.';
                    return;
                }
                stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                const mimeType = pickMimeType();
                mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
                chunks = [];
                mediaRecorder.ondataavailable = e => { if (e.data.size > 0) chunks.push(e.data); };
                mediaRecorder.onstop = async () => {
                    const rawType = (mimeType || (chunks[0] && chunks[0].type) || 'audio/webm');
                    const type = String(rawType).split(';')[0];
                    const ext = type.includes('ogg') ? 'ogg' : 'webm';
                    const blob = new Blob(chunks, { type });
                    const file = new File([blob], 'voice-' + Date.now() + '.' + ext, { type });
                    const form = btn.closest('form');
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    let input = form.querySelector('input[name="voice_recordings[]"]');
                    if (!input) {
                        input = document.createElement('input');
                        input.type = 'file';
                        input.name = 'voice_recordings[]';
                        input.multiple = true;
                        input.style.display = 'none';
                        form.appendChild(input);
                    }
                    input.files = dt.files;
                    status.textContent = 'Voice recorded · will send with comment';
                };
                mediaRecorder.start();
                btn.innerHTML = '<i class="fa-solid fa-stop text-danger"></i> Stop';
                status.textContent = 'Recording…';
            } catch (e) {
                alert('Microphone access denied or not available.');
            }
        });
    })();

    // @mentions for comments (posts mentioned_user_ids[] so backend can notify)
    (function () {
        const ta = document.getElementById('comment-body');
        const box = document.getElementById('tasks-mention-box');
        const usersEl = document.getElementById('tasks-mention-users');
        const inputsWrap = document.getElementById('tasks-mentioned-user-inputs');
        if (!ta || !box || !usersEl || !inputsWrap) return;

        let users = [];
        try { users = JSON.parse(usersEl.textContent || '[]') || []; } catch (e) { users = []; }
        const selected = new Map(); // id -> user

        function clearBox() {
            box.classList.add('d-none');
            box.innerHTML = '';
        }

        function syncHiddenInputs() {
            inputsWrap.innerHTML = '';
            for (const [id] of selected) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'mentioned_user_ids[]';
                inp.value = String(id);
                inputsWrap.appendChild(inp);
            }
        }

        function currentToken() {
            const pos = ta.selectionStart || 0;
            const before = (ta.value || '').slice(0, pos);
            const at = before.lastIndexOf('@');
            if (at === -1) return null;
            const afterAt = before.slice(at + 1);
            if (/\s/.test(afterAt)) return null;
            return { at, q: afterAt };
        }

        function insertMention(u) {
            const tok = currentToken();
            if (!tok) return;
            const pos = ta.selectionStart || 0;
            const v = ta.value || '';
            const before = v.slice(0, tok.at);
            const after = v.slice(pos);
            const mentionText = '@' + u.name + ' ';
            ta.value = before + mentionText + after;
            const newPos = (before + mentionText).length;
            ta.focus();
            ta.setSelectionRange(newPos, newPos);
            selected.set(String(u.id), u);
            syncHiddenInputs();
            clearBox();
        }

        function render(matches) {
            box.innerHTML = '';
            if (!matches.length) {
                clearBox();
                return;
            }
            matches.slice(0, 8).forEach((u) => {
                const a = document.createElement('button');
                a.type = 'button';
                a.className = 'list-group-item list-group-item-action';
                a.innerHTML = '<div class="d-flex justify-content-between gap-2"><span class="fw-semibold">' +
                    escapeHtml(u.name) + '</span><span class="text-muted small">' + escapeHtml(u.email || '') + '</span></div>';
                a.addEventListener('mousedown', (e) => e.preventDefault());
                a.addEventListener('click', () => insertMention(u));
                box.appendChild(a);
            });
            box.classList.remove('d-none');
        }

        function escapeHtml(s) {
            const d = document.createElement('div');
            d.textContent = String(s || '');
            return d.innerHTML;
        }

        function onType() {
            const tok = currentToken();
            if (!tok) {
                clearBox();
                return;
            }
            const q = (tok.q || '').trim().toLowerCase();
            const matches = users.filter((u) => {
                if (!q) return true;
                const name = String(u.name || '').toLowerCase();
                const email = String(u.email || '').toLowerCase();
                return name.includes(q) || email.includes(q) || name.startsWith(q);
            });
            render(matches);
        }

        function escapeRegExp(s) {
            return String(s).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }

        function parseMentionsFromText(text) {
            const sorted = users.slice().sort((a, b) => (b.name || '').length - (a.name || '').length);
            sorted.forEach((u) => {
                const name = String(u.name || '').trim();
                if (!name) return;
                const re = new RegExp('@' + escapeRegExp(name) + '(?=\\s|$|[.,!?;:])', 'i');
                if (re.test(text || '')) selected.set(String(u.id), u);
            });
        }

        const commentForm = ta.closest('form');
        if (commentForm) {
            commentForm.addEventListener('submit', () => {
                parseMentionsFromText(ta.value || '');
                syncHiddenInputs();
            });
        }

        ta.addEventListener('input', onType);
        ta.addEventListener('keyup', onType);
        ta.addEventListener('keydown', (e) => { if (e.key === 'Escape') clearBox(); });
        document.addEventListener('click', (e) => {
            if (e.target === ta || box.contains(e.target)) return;
            clearBox();
        });
    })();

    // Sync spawn form
    (function () {
        const moduleSel = document.getElementById('spawn-module');
        const fieldsBox = document.getElementById('spawn-fields');
        const form = document.getElementById('spawn-form');
        const baseTask = '{{ route('tasks.sync.spawn', [$workspace, $task]) }}';

        moduleSel.addEventListener('change', async () => {
            fieldsBox.innerHTML = '';
            if (!moduleSel.value) return;
            const r = await fetch('{{ url('tasks/sync/fields') }}/' + moduleSel.value, { credentials: 'same-origin' });
            if (!r.ok) return;
            const data = await r.json();
            (data.fields || []).forEach(f => {
                const wrap = document.createElement('div');
                wrap.innerHTML = `<label class="form-label small">${f.label}${f.required ? '*' : ''}</label>`;
                let inp;
                if (f.type === 'textarea') {
                    inp = document.createElement('textarea');
                    inp.rows = 1;
                } else {
                    inp = document.createElement('input');
                    inp.type = f.type || 'text';
                    if (f.step) inp.step = f.step;
                }
                inp.name = 'payload[' + f.name + ']';
                inp.className = 'form-control form-control-sm';
                if (f.required) inp.required = true;
                wrap.appendChild(inp);
                fieldsBox.appendChild(wrap);
            });
        });

        form.addEventListener('submit', (e) => {
            if (!moduleSel.value) { e.preventDefault(); alert('Pick a target module.'); return; }
            form.action = baseTask;
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'target_module';
            hidden.value = moduleSel.value;
            form.appendChild(hidden);
        });
    })();
</script>
@endpush
