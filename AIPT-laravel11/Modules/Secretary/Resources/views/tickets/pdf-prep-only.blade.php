<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ __('Secretary data preparation') }} — #{{ $ticket->ticket_number }}</title>
    <style>
        @page { margin: 12mm 10mm 14mm 10mm; }

        * { box-sizing: border-box; }

        body {
            font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
            font-size: 10.5pt;
            color: #212529;
            line-height: 1.45;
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

        .empty-hint {
            color: #718096;
            font-style: italic;
            font-size: 10pt;
            margin: 12px 0;
            padding: 12px;
            border: 1px dashed #cbd5e0;
            background: #f7fafc;
        }

        /*
          Palette aligned with secretary prep form (screenshot):
          serial #6f42c1, agents team #dc3545, peach #f8e5d6, grid blue #a2b9e1, labels #6f42c1
        */
        table.prep-pdf-unified {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
            font-size: 9pt;
            table-layout: fixed;
        }
        table.prep-pdf-unified td {
            border: 1px solid #000000;
            padding: 5px 7px;
            vertical-align: middle;
            /* Ensure directionality is respected inside table cells */
            unicode-bidi: plaintext;
        }
        table.prep-pdf-unified tr.prep-h-serial td {
            background-color: #6f42c1;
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
            font-weight: 700;
        }
        table.prep-pdf-unified tr.prep-h-team-agents td {
            background-color: #dc3545;
            color: #ffffff;
            font-weight: 700;
        }
        table.prep-pdf-unified tr.prep-h-team-general td {
            background-color: #000000;
            color: #ffffff;
            font-weight: 700;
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
        /* Reply: label row peach, body row white */
        table.prep-pdf-unified tr.prep-bg-reply td {
            background-color: #f8e5d6;
            color: #212529;
        }
        table.prep-pdf-unified td.prep-pdf-reply-content {
            background-color: #ffffff !important;
            color: #212529;
            min-height: 28px;
        }
        table.prep-pdf-unified tr.prep-bg-status td {
            background-color: #a2b9e1;
        }
        table.prep-pdf-unified tr.prep-bg-status td.prep-label-main {
            color: #6f42c1;
            font-weight: 700;
            text-align: center;
        }
        table.prep-pdf-unified tr.prep-bg-status td.prep-pdf-status-cell {
            background-color: #a2b9e1;
            color: #212529;
        }
        table.prep-pdf-unified tr.prep-bg-problem td {
            background-color: #f8e5d6;
            color: #212529;
        }
        table.prep-pdf-unified tr.prep-bg-blue td {
            background-color: #a2b9e1;
            color: #212529;
        }
        table.prep-pdf-unified td.prep-bg-blue {
            background-color: #a2b9e1 !important;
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
            background-color: #a2b9e1;
        }
        table.prep-pdf-unified td.prep-label-sub {
            color: #6f42c1;
            font-weight: 600;
            font-size: 8.5pt;
            background-color: #ffffff;
        }
        table.prep-pdf-unified tr.prep-client-head td {
            background-color: #a2b9e1;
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
        $prepTeam = $ticket->resolveSecretaryPrepTeam();
    @endphp

    @if(empty($prepTeam))
        <p class="empty-hint">{{ __('No secretary preparation team / table has been saved yet. Choose Agents, Clients, or General on Edit ticket and save.') }}</p>
    @else
        @include('secretary::tickets.partials.secretary-data-preparation-pdf', ['ticket' => $ticket])
    @endif
</body>
</html>
