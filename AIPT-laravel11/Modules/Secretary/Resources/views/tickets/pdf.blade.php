<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Atty Mohamed Decisions ticket') }} #{{ $ticket->ticket_number }}</title>
    <style>
        @page { margin: 14mm 12mm 18mm 12mm; }

        * { box-sizing: border-box; }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10.5pt;
            color: #2d3748;
            line-height: 1.5;
            margin: 0;
            padding: 0;
        }

        /* Bidi-safe rendering for mixed Arabic/English in PDFs */
        .bidi-auto,
        [dir="auto"] {
            direction: auto;
            unicode-bidi: plaintext;
            text-align: start;
        }
        [dir="rtl"],
        [lang="ar"] {
            direction: rtl;
            unicode-bidi: plaintext;
            text-align: right;
        }
        [dir="ltr"],
        [lang="en"] {
            direction: ltr;
            unicode-bidi: plaintext;
            text-align: left;
        }

        /* ——— Header (solid colors = reliable in DomPDF) ——— */
        .pdf-header {
            background: #1a365d;
            color: #fff;
            padding: 14px 16px 12px 16px;
            margin: 0 0 0 0;
            border-bottom: 4px solid #5c7aea;
        }
        .pdf-header-kicker {
            font-size: 8pt;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            color: #a3bffa;
            margin: 0 0 4px 0;
            font-weight: 700;
        }
        .pdf-header h1 {
            font-size: 17pt;
            font-weight: 700;
            margin: 0 0 8px 0;
            padding: 0;
            border: none;
            color: #fff;
            line-height: 1.25;
        }
        .pdf-header-meta {
            font-size: 9pt;
            color: #cbd5e0;
            margin: 0;
            padding-top: 6px;
            border-top: 1px solid rgba(255,255,255,0.15);
        }
        .pdf-header-meta strong { color: #fff; }

        /* ——— Section titles ——— */
        h2 {
            font-size: 11pt;
            font-weight: 700;
            color: #1a365d;
            margin: 18px 0 10px 0;
            padding: 0 0 6px 0;
            border-bottom: 2px solid #e2e8f0;
            letter-spacing: 0.02em;
        }
        h2 .count {
            font-weight: 600;
            color: #718096;
            font-size: 9.5pt;
        }

        /* ——— Summary table ——— */
        table.meta {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 14px 0;
            font-size: 10pt;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }
        table.meta tr:nth-child(even) td { background: #f7fafc; }
        table.meta td {
            padding: 8px 12px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
        }
        table.meta tr:last-child td { border-bottom: none; }
        table.meta td.label {
            width: 30%;
            background: #edf2f7 !important;
            font-weight: 700;
            color: #4a5568;
            font-size: 9pt;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        /* ——— Badges (priority / status) ——— */
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 9pt;
            font-weight: 700;
        }
        .badge-status-open { background: #bee3f8; color: #2c5282; }
        .badge-status-in_progress { background: #bee3f8; color: #2c5282; }
        .badge-status-pending { background: #feebc8; color: #9c4221; }
        .badge-status-resolved { background: #c6f6d5; color: #276749; }
        .badge-status-closed { background: #e2e8f0; color: #4a5568; }
        .badge-status-cancelled { background: #fed7d7; color: #9b2c2c; }
        .badge-prio-urgent { background: #feb2b2; color: #742a2a; }
        .badge-prio-high { background: #fbd38d; color: #7b341e; }
        .badge-prio-medium { background: #feebc8; color: #9c4221; }
        .badge-prio-low { background: #c6f6d5; color: #276749; }

        /* ——— Text panels ——— */
        .panel {
            border: 1px solid #e2e8f0;
            border-left: 4px solid #5c7aea;
            background: #f8fafc;
            padding: 12px 14px;
            margin: 0 0 14px 0;
            border-radius: 0 6px 6px 0;
        }
        .panel-title {
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #718096;
            font-weight: 700;
            margin: 0 0 8px 0;
        }
        .panel-body {
            white-space: pre-wrap;
            word-wrap: break-word;
            margin: 0;
            color: #2d3748;
        }

        .panel-success {
            border-left-color: #48bb78;
            background: #f0fff4;
        }
        .panel-muted {
            border-left-color: #a0aec0;
            background: #fff;
        }

        /* ——— Attachments ——— */
        table.attach-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            border: 1px solid #e2e8f0;
        }
        table.attach-table th {
            background: #edf2f7;
            text-align: left;
            padding: 8px 12px;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #4a5568;
            border-bottom: 1px solid #e2e8f0;
        }
        table.attach-table td {
            padding: 8px 12px;
            border-bottom: 1px solid #f1f5f9;
        }
        table.attach-table tr:last-child td { border-bottom: none; }

        /* ——— Comments ——— */
        .comment-list { margin-top: 8px; }
        .comment-card {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            margin-bottom: 10px;
            overflow: hidden;
            background: #fff;
        }
        .comment-card.internal {
            border-color: #f6e05e;
            background: #fffff0;
        }
        .comment-head {
            background: #edf2f7;
            padding: 8px 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        .comment-card.internal .comment-head {
            background: #fffbeb;
            border-bottom-color: #f6e05e;
        }
        .comment-author {
            font-weight: 700;
            color: #2c5282;
            font-size: 10pt;
        }
        .muted {
            color: #718096;
            font-size: 9pt;
            font-weight: normal;
        }
        .tag-inline {
            display: inline-block;
            font-size: 7.5pt;
            padding: 2px 6px;
            border-radius: 3px;
            background: #fed7d7;
            color: #9b2c2c;
            font-weight: 700;
            margin-left: 4px;
        }
        .tag-internal {
            background: #feebc8;
            color: #9c4221;
        }
        .comment-body {
            padding: 10px 12px;
            font-size: 10pt;
            white-space: pre-wrap;
            word-wrap: break-word;
            color: #2d3748;
        }

        .empty-hint {
            color: #a0aec0;
            font-style: italic;
            font-size: 10pt;
            margin: 8px 0;
        }

        /* ——— Footer ——— */
        .pdf-footer {
            margin-top: 28px;
            padding-top: 12px;
            border-top: 2px solid #e2e8f0;
            text-align: center;
            font-size: 8pt;
            color: #a0aec0;
        }
        .pdf-footer-brand {
            font-weight: 700;
            color: #4a5568;
            font-size: 9pt;
            margin-bottom: 4px;
        }

        /* Secretary data preparation — same hex palette as secretary-data-preparation-display */
        table.prep-pdf-unified {
            width: 100%;
            border-collapse: collapse;
            margin: 16px 0 18px 0;
            font-size: 9pt;
            table-layout: fixed;
        }
        table.prep-pdf-unified td {
            border: 1px solid #333333;
            padding: 6px 8px;
            vertical-align: middle;
            unicode-bidi: plaintext;
        }
        table.prep-pdf-unified tr.prep-pdf-section-head td {
            background-color: #603090;
            color: #ffffff;
            font-weight: 700;
            text-align: center;
            padding: 8px;
        }
        table.prep-pdf-unified td.prep-pdf-ticket-desc-label {
            background-color: #edf2f7;
            color: #718096;
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            text-align: center;
        }
        table.prep-pdf-unified td.prep-pdf-ticket-desc-body {
            background-color: #ffffff;
            color: #2d3748;
            padding: 10px 12px;
            white-space: pre-wrap;
            word-wrap: break-word;
        }
        table.prep-pdf-unified tr.prep-h-serial td {
            background-color: #603090;
            color: #ffffff;
            font-weight: 700;
            text-align: center;
        }
        table.prep-pdf-unified tr.prep-pdf-serial-body td {
            background-color: #ffffff;
            color: #212529;
            font-weight: 700;
            text-align: center;
        }
        table.prep-pdf-unified tr.prep-h-team-clients td {
            background-color: #28a745;
            color: #ffffff;
            font-weight: 600;
        }
        table.prep-pdf-unified tr.prep-h-team-agents td {
            background-color: #c82333;
            color: #ffffff;
            font-weight: 600;
        }
        table.prep-pdf-unified tr.prep-h-team-general td {
            background-color: #000000;
            color: #ffffff;
            font-weight: 600;
        }
        table.prep-pdf-unified tr.prep-h-dept td {
            background-color: #ffc107;
            color: #212529;
            font-weight: 700;
            text-align: center;
        }
        table.prep-pdf-unified tr.prep-pdf-dept-value td {
            background-color: #ffffff;
            color: #212529;
            font-weight: 700;
            text-align: center;
        }
        table.prep-pdf-unified tr.prep-bg-reply td {
            background-color: #F9E4D6;
        }
        table.prep-pdf-unified td.prep-pdf-reply-body {
            background-color: #F9E4D6 !important;
            min-height: 36px;
        }
        table.prep-pdf-unified tr.prep-bg-status td {
            background-color: #A9C7E6;
        }
        table.prep-pdf-unified tr.prep-bg-status td.prep-label-main {
            color: #6f42c1;
            font-weight: 700;
            text-align: center;
        }
        table.prep-pdf-unified tr.prep-bg-problem td {
            background-color: #F9E4D6;
        }
        table.prep-pdf-unified tr.prep-bg-blue td {
            background-color: #A9C7E6;
        }
        table.prep-pdf-unified td.prep-bg-blue {
            background-color: #A9C7E6 !important;
            color: #212529;
        }
        table.prep-pdf-unified tr.prep-bg-blue td.font-weight-bold {
            font-weight: 700;
        }
        table.prep-pdf-unified td.prep-label-main {
            color: #6f42c1;
            font-weight: 700;
            text-align: center;
            background-color: #ffffff;
        }
        table.prep-pdf-unified tr.prep-bg-status td.prep-label-main {
            background-color: #A9C7E6;
        }
        table.prep-pdf-unified td.prep-label-sub {
            color: #6f42c1;
            font-weight: 600;
            font-size: 8.5pt;
            background-color: #ffffff;
        }
        table.prep-pdf-unified tr.prep-client-head td {
            background-color: #A9C7E6;
            color: #6f42c1;
            font-weight: 700;
        }
        .prep-pdf-toggle {
            display: inline-block;
            padding: 4px 12px;
            font-weight: 700;
            font-size: 8.5pt;
            border: 1px solid #000000;
            border-radius: 2px;
        }
        .prep-pdf-toggle-solved {
            background-color: #28a745;
            color: #ffffff;
        }
        .prep-pdf-toggle-not {
            background-color: #dc3545;
            color: #ffffff;
        }
    </style>
</head>
<body>
    @php
        $statusKey = str_replace('-', '_', (string) $ticket->status);
        $statusClass = 'badge-status-' . $statusKey;
        if (!in_array($statusClass, [
            'badge-status-open','badge-status-in_progress','badge-status-pending',
            'badge-status-resolved','badge-status-closed','badge-status-cancelled',
        ], true)) {
            $statusClass = 'badge-status-open';
        }
        $prio = (string) $ticket->priority;
        $prioClass = 'badge-prio-' . $prio;
        if (!in_array($prioClass, ['badge-prio-urgent','badge-prio-high','badge-prio-medium','badge-prio-low'], true)) {
            $prioClass = 'badge-prio-medium';
        }
    @endphp

    <div class="pdf-header">
        <p class="pdf-header-kicker">{{ __('Atty Mohamed Decisions module') }} · {{ config('app.name') }}</p>
        <h1>{{ $ticket->title }}</h1>
        <p class="pdf-header-meta">
            <strong>#{{ $ticket->ticket_number }}</strong>
            &nbsp;·&nbsp; {{ __('Generated') }}: {{ now()->format('Y-m-d H:i') }}
        </p>
    </div>

    <h2>{{ __('Ticket summary') }}</h2>
    <table class="meta">
        <tr>
            <td class="label">{{ __('Status') }}</td>
            <td><span class="badge {{ $statusClass }}">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span></td>
        </tr>
        <tr>
            <td class="label">{{ __('Priority') }}</td>
            <td><span class="badge {{ $prioClass }}">{{ $ticket->priority ? ucfirst($ticket->priority) : '—' }}</span></td>
        </tr>
        <tr><td class="label">{{ __('Category') }}</td><td>{{ $ticket->category?->category_name ?? '—' }}</td></tr>
        <tr><td class="label">{{ __('Creator') }}</td><td>{{ $ticket->creator->name ?? 'N/A' }}</td></tr>
        <tr><td class="label">{{ __('Assigned to') }}</td><td>{{ $ticket->assignee->name ?? __('Unassigned') }}</td></tr>
        <tr><td class="label">{{ __('Department') }}</td><td>{{ optional($ticket->department)->department_name ?? '—' }}</td></tr>
        <tr><td class="label">{{ __('Created') }}</td><td>{{ $ticket->created_at->format('Y-m-d H:i') }}</td></tr>
        @if($ticket->due_date)
        <tr><td class="label">{{ __('Due date') }}</td><td>{{ $ticket->due_date->format('Y-m-d H:i') }}</td></tr>
        @endif
        @if($ticket->estimated_hours !== null || $ticket->actual_hours !== null)
        <tr><td class="label">{{ __('Hours (est. / actual)') }}</td><td>{{ $ticket->estimated_hours ?? '—' }} / {{ $ticket->actual_hours ?? '—' }}</td></tr>
        @endif
        @if($ticket->estimated_cost !== null || $ticket->actual_cost !== null)
        <tr><td class="label">{{ __('Cost (est. / actual)') }}</td><td>{{ $ticket->estimated_cost ?? '—' }} / {{ $ticket->actual_cost ?? '—' }}</td></tr>
        @endif
    </table>

    @if($ticket->relatedTrademark || $ticket->relatedLitigation || $ticket->relatedPatent)
    <h2>{{ __('Related records') }}</h2>
    <table class="meta">
        @if($ticket->relatedTrademark)
        <tr><td class="label">{{ __('Trademark') }}</td><td>{{ $ticket->relatedTrademark->aiptref ?? '' }} — {{ $ticket->relatedTrademark->trademark_name }}</td></tr>
        @endif
        @if($ticket->relatedLitigation)
        <tr><td class="label">{{ __('Litigation') }}</td><td>{{ $ticket->relatedLitigation->aiptref ?? '' }} — {{ $ticket->relatedLitigation->title }}</td></tr>
        @endif
        @if($ticket->relatedPatent)
        <tr><td class="label">{{ __('Patent') }}</td><td>{{ $ticket->relatedPatent->aipt_ref ?? $ticket->relatedPatent->aiptref ?? '' }} — {{ $ticket->relatedPatent->application_title }}</td></tr>
        @endif
    </table>
    @endif

    @if(! $ticket->secretary_prep_team)
    <h2>{{ __('Description') }}</h2>
    <div class="panel">
        <div class="panel-body">{!! \App\Support\HtmlSanitizer::forDisplay($ticket->description) !!}</div>
    </div>
    @endif
    @php
        $solutionItems = $ticket->suggestedSolutionItems();
    @endphp
    @if($solutionItems !== [])
    <h2>{{ __('Suggested solutions') }}</h2>
    <div class="panel">
        <div class="panel-body">
            <ul>
                @foreach($solutionItems as $item)
                    <li>{{ $item['checked'] ? '☑' : '☐' }} {{ $item['text'] }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    @include('secretary::tickets.partials.secretary-data-preparation-pdf', ['ticket' => $ticket])

    @if($ticket->resolution_notes)
    <h2>{{ __('Resolution notes') }}</h2>
    <div class="panel panel-success">
        <div class="panel-body">{!! nl2br(e($ticket->resolution_notes)) !!}</div>
    </div>
    @endif

    @if($ticket->atty_instructions)
    <h2>{{ __("Atty's instructions") }}</h2>
    <div class="panel panel-muted">
        <div class="panel-body">{!! nl2br(e($ticket->atty_instructions)) !!}</div>
    </div>
    @endif

    @if($ticket->attachments && count($ticket->attachments) > 0)
    <h2>{{ __('Ticket attachments') }}</h2>
    <table class="attach-table">
        <thead>
            <tr>
                <th style="width:55%">{{ __('File name') }}</th>
                <th>{{ __('Size') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ticket->attachments as $att)
            <tr>
                <td>{{ $att['original_name'] ?? 'file' }}</td>
                <td>@if(isset($att['size'])){{ number_format($att['size'] / 1024, 1) }} KB @else — @endif</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif

    <h2>{{ __('Comments') }} <span class="count">({{ $ticket->comments->count() }})</span></h2>
    <div class="comment-list">
    @forelse($ticket->comments->sortBy('created_at') as $comment)
        <div class="comment-card {{ $comment->is_internal ? 'internal' : '' }}">
            <div class="comment-head">
                <span class="comment-author">{{ $comment->author->name ?? '—' }}</span>
                <span class="muted"> — {{ $comment->created_at->format('Y-m-d H:i') }}</span>
                @if($comment->is_internal)
                    <span class="tag-inline tag-internal">{{ __('Internal') }}</span>
                @endif
                @if(!$comment->is_visible_to_client)
                    <span class="tag-inline">{{ __('Hidden from client') }}</span>
                @endif
            </div>
            <div class="comment-body">{!! nl2br(e($comment->comment)) !!}</div>
        </div>
    @empty
        <p class="empty-hint">{{ __('No comments on this ticket yet.') }}</p>
    @endforelse
    </div>

    <div class="pdf-footer">
        <div class="pdf-footer-brand">{{ config('app.name') }} — {{ __('Atty Mohamed Decisions module') }}</div>
        {{ __('Document generated for reference. For official filings, use source records in the system.') }}
    </div>
</body>
</html>
