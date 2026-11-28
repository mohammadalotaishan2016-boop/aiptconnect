@php
    $priorityColors = [
        'low' => '#6c757d', 'normal' => '#2563eb', 'high' => '#f59e0b',
        'urgent' => '#ef4444', 'critical' => '#7f1d1d',
    ];
@endphp
<a class="tk-task-card d-block" data-task-id="{{ $task->id }}" href="{{ route('tasks.show', [$workspace, $task]) }}" style="color:inherit;">
    <div class="d-flex align-items-center justify-content-between">
        <span class="tk-tc-ref">{{ $task->reference }}</span>
        <span class="tk-pri-{{ $task->priority }}" title="Priority: {{ $task->priority }}">
            <i class="fa-solid fa-flag" style="color: {{ $priorityColors[$task->priority] ?? '#6c757d' }};"></i>
        </span>
    </div>
    <div class="tk-tc-title">{{ $task->title }}</div>

    @if($task->tags && count($task->tags) > 0)
        <div class="d-flex gap-1 flex-wrap mt-1">
            @foreach($task->tags as $tag)
                <span class="tk-chip tk-chip-solid" style="background: {{ $tag->color }};">{{ $tag->name }}</span>
            @endforeach
        </div>
    @endif

    <div class="tk-tc-meta">
        @if($task->due_at)
            <span class="tk-tc-due {{ $task->due_at->isPast() && ! $task->completed_at ? 'tk-overdue' : '' }}">
                <i class="fa-regular fa-calendar"></i> {{ $task->due_at->format('M j') }}
            </span>
        @endif
        @if($task->story_points)
            <span><i class="fa-solid fa-bolt"></i> {{ $task->story_points }} pt</span>
        @endif
        @php
            $cardAssignees = $task->relationLoaded('assignees') ? $task->assignees : collect();
            if ($task->primaryAssignee && ! $cardAssignees->contains('id', $task->primary_assignee_id)) {
                $cardAssignees = $cardAssignees->prepend($task->primaryAssignee);
            }
        @endphp
        @if($cardAssignees->count() > 0)
            <span class="ms-auto d-inline-flex" title="{{ $cardAssignees->pluck('name')->implode(', ') }}">
                @foreach($cardAssignees->take(3) as $idx => $u)
                    <span style="display:inline-block;width:20px;height:20px;border-radius:50%;background:hsl({{ ($u->id * 47) % 360 }} 60% 55%);color:#fff;text-align:center;line-height:20px;font-size:10px;font-weight:600;border:2px solid var(--tk-card);margin-left:{{ $idx > 0 ? '-6px' : '0' }};">{{ strtoupper(mb_substr($u->name, 0, 1)) }}</span>
                @endforeach
                @if($cardAssignees->count() > 3)
                    <span style="display:inline-block;padding:0 5px;border-radius:10px;background:var(--tk-bg);color:var(--tk-text);font-size:9px;line-height:20px;margin-left:-6px;border:2px solid var(--tk-card);font-weight:600;">+{{ $cardAssignees->count() - 3 }}</span>
                @endif
            </span>
        @endif
    </div>
</a>
