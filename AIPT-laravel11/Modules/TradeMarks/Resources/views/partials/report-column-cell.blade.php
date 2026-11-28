@switch($colKey)
    @case('reference')
        <td>{{ $trademark->aiptref ?? '—' }}</td>
        @break

    @case('clientref')
        <td>{{ $trademark->clientref ?? '—' }}</td>
        @break

    @case('procedure')
        <td>{{ $trademark->procedure_name ?? 'N/A' }}</td>
        @break

    @case('applicant')
        <td>{{ $trademark->applicant_name ?? 'N/A' }}</td>
        @break

    @case('associate')
        <td>{{ $trademark->associate_name ?? 'N/A' }}</td>
        @break

    @case('trademark_name')
        <td>{{ $trademark->trademark_name ?? '—' }}</td>
        @break

    @case('logo')
        <td>
            @if (!empty($trademark->img_paths))
                <img src="/public/TradeMarksLogo/{{ $trademark->img_paths }}" width="100" height="100" alt="Logo">
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        @break

    @case('class')
        <td>{{ $trademark->class ?? '—' }}</td>
        @break

    @case('filing_no')
        <td>{{ $trademark->filing_no ?? '—' }}</td>
        @break

    @case('filing_date')
        <td>{{ $trademark->filing_date ?? '—' }}</td>
        @break

    @case('renewal_date')
        <td>{{ $trademark->renewal_date ?? '—' }}</td>
        @break

    @case('register_no')
        <td>{{ $trademark->register_no ?? '—' }}</td>
        @break

    @case('client')
        <td>{{ $trademark->client_name ?? 'N/A' }}</td>
        @break

    @case('country')
        <td>{{ $trademark->country_name ?? 'N/A' }}</td>
        @break

    @case('status')
        <td style="color: {{ $trademark->methode_color ?? '#000' }}">
            {{ $trademark->methode_name ?? 'N/A' }}
        </td>
        @break

    @case('assigned_to')
        <td>{{ $trademark->assigned_to_name ?? 'N/A' }}</td>
        @break

    @case('added_by')
        <td>{{ $trademark->added_by_name ?? 'N/A' }}</td>
        @break

    @case('client_comments')
        <td>{{ $trademark->client_comments ?? '—' }}</td>
        @break

    @case('related_TKT')
        <td>{{ $trademark->related_TKT ?? '—' }}</td>
        @break

    @case('folder_path')
        <td>{{ $trademark->folder_path ?? '—' }}</td>
        @break

    @case('imageexport')
        <td>{{ $trademark->imageexport ?? '—' }}</td>
        @break

    @case('approval_status')
        <td>{{ $trademark->approval_status ?? '—' }}</td>
        @break

    @case('approved_by')
        <td>{{ $trademark->approved_by_name ?? 'N/A' }}</td>
        @break

    @case('approved_at')
        <td>
            @if (!empty($trademark->approved_at))
                {{ \Carbon\Carbon::parse($trademark->approved_at)->format('Y-m-d H:i') }}
            @else
                —
            @endif
        </td>
        @break

    @case('received_date')
        <td>{{ $trademark->received_date ?? '—' }}</td>
        @break

    @case('created_at')
        <td>
            @if (!empty($trademark->created_at))
                {{ \Carbon\Carbon::parse($trademark->created_at)->format('Y-m-d H:i') }}
            @else
                —
            @endif
        </td>
        @break

    @case('updated_at')
        <td>
            @if (!empty($trademark->updated_at))
                {{ \Carbon\Carbon::parse($trademark->updated_at)->format('Y-m-d H:i') }}
            @else
                —
            @endif
        </td>
        @break

    @case('renewal_status')
        <td>{{ $trademark->renewal_status ?? '—' }}</td>
        @break

    @case('renewal_marked_done_at')
        <td>
            @if (!empty($trademark->renewal_marked_done_at))
                {{ \Carbon\Carbon::parse($trademark->renewal_marked_done_at)->format('Y-m-d H:i') }}
            @else
                —
            @endif
        </td>
        @break

    @case('renewal_marked_done_by')
        <td>{{ $trademark->renewal_marked_done_by_name ?? 'N/A' }}</td>
        @break

    @case('actions_latest')
        <td>
            @php
                $tmEvents = $actionsTimelineMap[$trademark->id] ?? [];
                $latest = $tmEvents[0] ?? null;
            @endphp
            @if ($latest)
                <div style="font-weight: 600;">
                    {{ ($latest['type'] ?? '') === 'status_change' ? 'Status' : 'Procedure' }}
                    @if (!empty($latest['to']))
                        → {{ $latest['to'] }}
                    @endif
                </div>
                <div class="text-muted" style="font-size: 0.85rem;">
                    Action: {{ !empty($latest['done_at']) ? \Carbon\Carbon::parse($latest['done_at'])->format('Y-m-d') : '-' }}
                    @if (!empty($latest['entered_at']))
                        | Entered: {{ \Carbon\Carbon::parse($latest['entered_at'])->format('Y-m-d H:i') }}
                    @endif
                    @if (!empty($latest['due_at']))
                        | Due: {{ $latest['due_at'] }}
                    @endif
                </div>
            @else
                <span class="text-muted">—</span>
            @endif
        </td>
        @break

    @case('show')
        <td>
            <a class="btn btn-info" href="{{ route('trademarkstkts.show', $trademark->id) }}">
                <i class="fas fa-folder"></i> Show
            </a>
        </td>
        @break

    @default
        <td class="text-muted">—</td>
@endswitch
