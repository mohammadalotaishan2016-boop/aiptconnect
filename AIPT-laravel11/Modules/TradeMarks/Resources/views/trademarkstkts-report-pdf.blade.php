<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Trademark Report</title>
  <style>
    @page { margin: 1.2cm; size: A4 landscape; }
    * { box-sizing: border-box; }
    body {
      font-family: DejaVu Sans, Helvetica, Arial, sans-serif;
      font-size: 11px;
      color: #1f2937;
      line-height: 1.45;
      margin: 0; padding: 0;
    }
    .header {
      text-align: center;
      border-bottom: 3px double #007bff;
      padding-bottom: 10px;
      margin-bottom: 14px;
    }
    .header h1 { margin: 0 0 6px 0; font-size: 22px; color: #0a2463; letter-spacing: 0.5px; }
    .header .meta { color: #555; font-size: 11px; }
    .header .meta span + span { margin-left: 20px; }
    .summary {
      background: #f8fafc; border: 1px solid #e2e8f0;
      padding: 8px 14px; margin-bottom: 12px;
      border-left: 4px solid #007bff; font-size: 11px;
    }
    .summary strong { color: #0a2463; }
    .cols-info {
      background: #fffbeb; border: 1px solid #fcd34d;
      padding: 6px 12px; margin-bottom: 12px;
      font-size: 10px; color: #78350f;
      word-break: break-all;
    }
    table {
      width: 100%; border-collapse: collapse;
      margin-top: 4px; table-layout: fixed;
    }
    thead th {
      background: #007bff; color: #fff;
      text-align: center; font-weight: bold;
      padding: 8px 6px; border: 1px solid #0056b3;
      font-size: 10.5px; vertical-align: middle;
      word-wrap: break-word;
    }
    tbody td {
      padding: 6px 5px; border: 1px solid #cbd5e1;
      vertical-align: middle; text-align: center;
      font-size: 10px; word-wrap: break-word;
    }
    tbody tr:nth-child(even) { background: #f8fafc; }
    .logo-cell img {
      width: 70px;
      height: 70px;
      display: block;
      margin: 0 auto;
      border: 1px solid #e5e7eb;
      background: #fff;
    }
    .logo-cell .nl { color: #9ca3af; font-style: italic; font-size: 9px; }
    .footer {
      margin-top: 20px; text-align: center;
      color: #6b7280; font-size: 9px;
      border-top: 1px solid #e5e7eb; padding-top: 6px;
    }
  </style>
</head>
<body>
@php
  $defaultCols = [
    'reference',
    'procedure',
    'applicant',
    'associate',
    'trademark_name',
    'logo',
    'class',
    'filing_no',
    'country',
    'filing_date',
    'renewal_date',
    'status',
  ];

  $meta = [
    'reference'       => 'Reference',
    'clientref'       => 'Client Ref',
    'procedure'       => 'Procedure',
    'applicant'       => "Applicant's Name",
    'associate'       => 'Associate Name',
    'trademark_name'  => 'Trademark Name',
    'logo'            => 'LOGO',
    'class'           => 'Class',
    'filing_no'       => 'Filing No.',
    'country'         => 'Country',
    'filing_date'     => 'Filing Date',
    'renewal_date'    => 'Renewal Date',
    'register_no'     => 'Reg. No.',
    'client'          => 'Client',
    'status'          => 'Status',
    'assigned_to'     => 'Assigned To',
    'client_comments' => 'Client Comments',
    'received_date'   => 'Received Date',
    'created_at'      => 'Created At',
  ];

  if (!empty($selectedColumns) && is_array($selectedColumns)) {
    $raw = $selectedColumns;
  } else {
    $raw = $defaultCols;
  }

  $used = [];
  foreach ($raw as $k) {
    $k = trim((string)$k);
    if ($k === '' || $k === 'show' || $k === 'actions_latest') continue;
    if (isset($meta[$k])) $used[] = $k;
  }
  if (empty($used)) $used = $defaultCols;

  $displayCount = $count ?? (isset($trademarkstkts) && is_object($trademarkstkts) ? $trademarkstkts->count() : (is_array($trademarkstkts) ? count($trademarkstkts) : 0));

  if (!function_exists('tm_report_pdf_cell_val')) {
    function tm_report_pdf_cell_val($key, $t) {
      switch ($key) {
        case 'reference':      return htmlspecialchars($t->reference ?? $t->aiptref ?? '');
        case 'clientref':      return htmlspecialchars($t->clientref ?? '');
        case 'procedure':      return htmlspecialchars($t->procedure ?? $t->procedure_name ?? '');
        case 'applicant':      return htmlspecialchars($t->applicant ?? $t->applicant_name ?? '');
        case 'associate':      return htmlspecialchars($t->associate ?? $t->associate_name ?? '');
        case 'trademark_name': return htmlspecialchars($t->trademark_name ?? '');
        case 'class':          return htmlspecialchars($t->class ?? '');
        case 'filing_no':      return htmlspecialchars($t->filing_no ?? '');
        case 'country':        return htmlspecialchars($t->country ?? $t->country_name ?? '');
        case 'filing_date':    return htmlspecialchars($t->filing_date ?? '');
        case 'renewal_date':   return htmlspecialchars($t->renewal_date ?? '');
        case 'register_no':    return htmlspecialchars($t->register_no ?? '');
        case 'client':         return htmlspecialchars($t->client ?? $t->client_name ?? '');
        case 'assigned_to':    return htmlspecialchars($t->assigned_to ?? $t->assigned_to_name ?? $t->assigned_to_fullname ?? '');
        case 'client_comments':return htmlspecialchars($t->client_comments ?? '');
        case 'received_date':  return htmlspecialchars($t->received_date ?? '');
        case 'created_at':
          if (!empty($t->created_at)) { try { return \Carbon\Carbon::parse($t->created_at)->format('Y-m-d H:i'); } catch(\Exception $e) {} }
          return '';
        default:
          if (isset($t->$key)) return htmlspecialchars((string)$t->$key);
          return '';
      }
    }
  }

  if (!function_exists('tm_report_pdf_norm_color')) {
    function tm_report_pdf_norm_color($c) {
      if (empty($c) || !is_string($c)) return '#111827';
      $c = ltrim($c, '#');
      return preg_match('/^[0-9a-fA-F]{6}$/', $c) ? '#' . $c : '#111827';
    }
  }
@endphp

  <div class="header">
    <h1>TRADEMARKS REPORT</h1>
    <div class="meta">
      <span><strong>Generated:</strong> {{ date('F j, Y g:i A') }}</span>
      @if (!empty($countries))<span><strong>Country:</strong> {{ htmlspecialchars($countries) }}</span>@endif
    </div>
  </div>

  <div class="summary">
    <strong>Summary:</strong> Total: <strong style="color:#007bff;">{{ $displayCount }}</strong> ticket(s).
    &nbsp;|&nbsp; Columns: <strong>{{ count($used) }}</strong>
  </div>

  <div class="cols-info">
    <strong>Columns:</strong> {{ implode(', ', $used) }}
  </div>

  <table>
    <thead>
      <tr>
        @foreach ($used as $k)
          @if ($k === 'logo')
            <th style="width:12%;">LOGO</th>
          @elseif ($k === 'status')
            <th style="width:11%;">STATUS</th>
          @else
            <th>{{ strtoupper($meta[$k] ?? $k) }}</th>
          @endif
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach ($trademarkstkts as $t)
      <tr>
        @foreach ($used as $k)
          @if ($k === 'logo')
            <td class="logo-cell">
              @php
                $logoPath = $t->logo_abs_path ?? null;
                if (empty($logoPath) && !empty($t->img_paths)) {
                  $img = (string) $t->img_paths;
                  // Exact same path resolution as TradeMarkTicketExport
                  $path = public_path('TradeMarksLogo/' . $img);
                  if (!file_exists($path) || !is_readable($path)) {
                    $alt = '/home/aipter5/public_html/public/TradeMarksLogo/' . $img;
                    if (file_exists($alt) && is_readable($alt)) {
                      $path = $alt;
                    } else {
                      $path = null;
                    }
                  }
                  $logoPath = $path;
                }
              @endphp
              @if (!empty($logoPath) && file_exists($logoPath) && is_readable($logoPath))
                <img src="{{ $logoPath }}" width="70" height="70">
              @else
                <span class="nl">—</span>
              @endif
            </td>
          @elseif ($k === 'status')
            @php
              $bg = tm_report_pdf_norm_color($t->status_color ?? $t->methode_color ?? null);
              $hex = ltrim($bg, '#');
              if (strlen($hex) === 6) {
                $r = hexdec(substr($hex,0,2)); $g = hexdec(substr($hex,2,2)); $b = hexdec(substr($hex,4,2));
                $lum = (0.299*$r + 0.587*$g + 0.114*$b)/255;
                $fg = $lum > 0.65 ? '#000' : '#fff';
              } else {
                $fg = '#fff';
              }
            @endphp
            <td style="background: {{ $bg }}; color: {{ $fg }}; font-weight: 700;">
              {{ htmlspecialchars($t->status ?? $t->methode_name ?? '') }}
            </td>
          @else
            <td>{!! tm_report_pdf_cell_val($k, $t) !!}</td>
          @endif
        @endforeach
      </tr>
      @endforeach
    </tbody>
  </table>

  <div class="footer">
    AIPT Intellectual Property Management System &mdash; {{ count($used) }} column(s) enabled.
  </div>

</body>
</html>
