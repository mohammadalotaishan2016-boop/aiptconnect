<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Secretary data preparation') }} — #{{ $ticket->ticket_number }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        /* الصفحة الأساسية */
        html, body {
            width: 1240px;
            height: 1754px;
            margin: 0;
            padding: 0;
        }

        /* Wrapper فيه 5 سم padding */
        .page-wrapper {
            width: 1240px;
            height: 1754px;

            display: flex;
            justify-content: center;
            align-items: center;

            padding: 50px; /* 5cm تقريبًا */
            background: #fff;
        }

        /* المحتوى الأساسي */
        .page {
            width: 100%;
            height: 100%;

            transform: scale(1.05); /* تكبير بسيط */
            transform-origin: center;
        }

        .empty-hint {
            color: #718096;
            font-style: italic;
            font-size: 10pt;
            padding: 12px;
            border: 1px dashed #cbd5e0;
            background: #f7fafc;
        }

        table.prep-pdf-unified {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
            font-size: 9pt;
            table-layout: fixed;
        }

        table.prep-pdf-unified td {
            border: 1px solid #000;
            padding: 5px 7px;
            vertical-align: middle;
        }

        .prep-h-serial td {
            background: #6f42c1;
            color: #fff;
            font-weight: 700;
            text-align: center;
        }

        .prep-pdf-serial-body td {
            background: #fff;
            font-weight: 700;
            text-align: center;
        }

        .prep-h-team-clients td {
            background: #28a745;
            color: #fff;
            font-weight: 700;
        }

        .prep-h-team-agents td {
            background: #dc3545;
            color: #fff;
            font-weight: 700;
        }

        .prep-h-team-general td {
            background: #000;
            color: #fff;
            font-weight: 700;
        }

        .prep-h-dept td {
            background: #ffc107;
            font-weight: 700;
            text-align: center;
        }

        .prep-pdf-dept-value td {
            text-align: center;
            font-weight: 700;
        }

        .prep-bg-reply td {
            background: #f8e5d6;
        }

        .prep-pdf-reply-content {
            background: #fff !important;
            min-height: 28px;
        }

        .prep-bg-status td {
            background: #a2b9e1;
        }

        .prep-label-main {
            color: #6f42c1;
            font-weight: 700;
            text-align: center;
        }

        .prep-label-sub {
            color: #6f42c1;
            font-weight: 600;
            font-size: 8.5pt;
        }

        .prep-client-head td {
            background: #a2b9e1;
            color: #6f42c1;
            font-weight: 700;
        }

        .prep-pdf-toggle {
            display: inline-block;
            padding: 4px 12px;
            font-weight: 700;
            font-size: 8.5pt;
            border: 1px solid #000;
        }

        .prep-pdf-toggle-solved {
            background: #28a745;
            color: #fff;
        }

        .prep-pdf-toggle-not {
            background: #dc3545;
            color: #fff;
        }
    </style>
</head>

<body>

<div class="page-wrapper">

    <div class="page">

        @php
            $prepTeam = $ticket->resolveSecretaryPrepTeam();
        @endphp

        @if(empty($prepTeam))
            <p class="empty-hint">
                {{ __('No secretary preparation team / table has been saved yet. Choose Agents, Clients, or General on Edit ticket and save.') }}
            </p>
        @else
            <div style="height:100%;">
                @include('secretary::tickets.partials.secretary-data-preparation-pdf', ['ticket' => $ticket])
            </div>
        @endif

    </div>

</div>

</body>
</html>