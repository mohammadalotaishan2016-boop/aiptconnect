<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $typeMeta['pdf_title'] ?? 'Instruction Sheet' }}</title>
    <style>
        body {
            font-family: dejavusans, sans-serif;
            font-size: 11pt;
            color: #111;
            line-height: 1.4;
        }
        .firm-name { text-align: center; font-size: 13pt; font-weight: bold; text-transform: uppercase; margin: 0 0 2px 0; }
        .firm-tagline { text-align: center; font-size: 9pt; color: #444; margin: 0 0 10px 0; font-style: italic; }
        .doc-title { text-align: center; font-size: 15pt; font-weight: bold; margin: 6px 0 2px 0; text-decoration: underline; }
        .doc-subtitle { text-align: center; font-size: 12pt; font-weight: bold; margin: 0 0 10px 0; }
        .doc-year { text-align: center; font-size: 11pt; font-weight: bold; margin: 0 0 12px 0; }
        .section-title { font-size: 12pt; font-weight: bold; margin: 14px 0 6px 0; background: #e5e7eb; padding: 5px 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        table td, table th { border: 1px solid #222; padding: 6px 8px; vertical-align: top; }
        .label { width: 28%; font-weight: bold; background: #f3f3f3; }
        .logo-cell { width: 28%; text-align: center; vertical-align: middle; }
        .logo-cell img { max-width: 90px; max-height: 90px; }
        .logo-fallback { font-size: 13pt; font-weight: bold; font-style: italic; padding: 10px 4px; }
        th { background: #f3f3f3; font-weight: bold; text-align: center; font-size: 10pt; }
        .class-col { width: 12%; text-align: center; font-weight: bold; vertical-align: middle; }
        .ar-col { width: 44%; font-size: 10pt; }
        .en-col { width: 44%; font-size: 10pt; }
        ol { margin: 0; padding-left: 18px; }
        .footer { margin-top: 24px; border-top: 1px solid #999; padding-top: 8px; font-size: 8pt; color: #333; text-align: center; line-height: 1.45; }
        .blank { color: #888; font-style: italic; }
        .inner-label { width: 36%; font-weight: bold; background: #f3f3f3; }
        .notes-box { white-space: pre-wrap; min-height: 40px; }
        .sign { text-align: right; margin-top: 18px; }
    </style>
</head>
<body>
@php
    $firmName = $firm['name'] ?? 'AL-OTAISHAN INTELLECTUAL PROPERTY & TECHNOLOGY';
    $firmTagline = $firm['tagline'] ?? '';
    $tmName = $ticket->trademark_name ?? '';
    $headerImageRel = $firm['header_image'] ?? 'images/branding/instruction-sheet-header.jpg';
    $headerImagePath = public_path($headerImageRel);
    if (!is_file($headerImagePath)) {
        $headerImagePath = null;
    }
    $sheetType = $sheetType ?? 'filing';
@endphp

@if($headerImagePath)
    <div style="text-align:center; margin:0 0 12px 0;">
        <img src="{{ $headerImagePath }}" alt="{{ $firmName }}" style="width:100%; max-width:100%; height:auto;">
    </div>
@else
    <div class="firm-name">{{ $firmName }}</div>
    @if($firmTagline)
        <div class="firm-tagline">{{ $firmTagline }}</div>
    @endif
@endif

<div class="doc-title">{{ $typeMeta['pdf_title'] ?? 'INSTRUCTION SHEET' }}</div>
@if(!empty($typeMeta['pdf_subtitle']))
    <div class="doc-subtitle">{{ $typeMeta['pdf_subtitle'] }}</div>
@endif

<table>
    <tr>
        <td class="label" colspan="2" style="text-align:center;">The Operation Year {{ $operationYear }}</td>
    </tr>
    <tr>
        <td class="label">Application Country</td>
        <td>{{ $ticket->country_name ?? '—' }}</td>
    </tr>
    <tr>
        <td class="label">Date</td>
        <td>{{ $sheetDate->format('d/m/Y') }}</td>
    </tr>
    <tr>
        <td class="label">AIPT Ref.</td>
        <td>{{ $ticket->aiptref ?? '—' }}</td>
    </tr>
</table>

{{-- ===== FILING ===== --}}
@if($sheetType === 'filing')
    <div class="section-title">1) Trademark Details</div>
    <table>
        <tr>
            <td class="logo-cell">
                @if(!empty($logoPath))
                    <img src="{{ $logoPath }}" alt="TM Logo"><br>
                @else
                    <div class="logo-fallback">{{ $tmName }}</div>
                @endif
                <strong>TM Logo</strong>
            </td>
            <td style="padding:0;">
                <table style="margin:0;">
                    <tr>
                        <td class="inner-label">TM NAME</td>
                        <td>{{ $tmName }}</td>
                    </tr>
                    <tr>
                        <td class="inner-label">Priority Claim</td>
                        <td>{{ $priorityClaim }}</td>
                    </tr>
                    <tr>
                        <td class="inner-label">Color Claim</td>
                        <td>{{ $colorClaim }}</td>
                    </tr>
                    <tr>
                        <td class="inner-label">Class</td>
                        <td>{{ $classesLabel !== '' ? $classesLabel : '—' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="section-title">2) Applicant Details</div>
    <table>
        <tr>
            <td class="label">Name (EN)</td>
            <td>{{ $ticket->applicant_name ?? '—' }}</td>
        </tr>
        @if($applicantNameAr !== '')
        <tr>
            <td class="label">Name (AR)</td>
            <td dir="rtl" lang="ar" style="text-align:right;">{{ $applicantNameAr }}</td>
        </tr>
        @endif
        <tr>
            <td class="label">Address (EN)</td>
            <td>{{ $applicantAddress !== '' ? $applicantAddress : '—' }}</td>
        </tr>
        @if($applicantAddressAr !== '')
        <tr>
            <td class="label">Address (AR)</td>
            <td dir="rtl" lang="ar" style="text-align:right;">{{ $applicantAddressAr }}</td>
        </tr>
        @endif
        <tr>
            <td class="label">Nationality</td>
            <td>{{ $applicantNationality !== '' ? $applicantNationality : '—' }}</td>
        </tr>
        @if($applicantType !== '')
        <tr>
            <td class="label">Applicant Type</td>
            <td>{{ $applicantType }}</td>
        </tr>
        @endif
    </table>

    <div class="section-title">3) Goods/Services</div>
    <table>
        <thead>
            <tr>
                <th class="class-col">Class</th>
                <th class="en-col">Specification (in English)</th>
                <th class="ar-col">Specification (in Arabic)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($goodsByClass as $row)
                @php
                    $englishLines = array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", (string) ($row['english'] ?? '')) ?: [])));
                    $arabicLines = array_values(array_filter(array_map('trim', preg_split("/\r\n|\n|\r/", (string) ($row['arabic'] ?? '')) ?: [])));
                @endphp
                <tr>
                    <td class="class-col">{{ $row['class'] !== '' ? $row['class'] : '—' }}</td>
                    <td class="en-col">
                        @if(count($englishLines))
                            <ol>
                                @foreach($englishLines as $line)
                                    <li>{{ rtrim($line, ';') }};</li>
                                @endforeach
                            </ol>
                        @else
                            <span class="blank">—</span>
                        @endif
                    </td>
                    <td class="ar-col" dir="rtl" lang="ar" style="text-align:right;">
                        @if(count($arabicLines))
                            @foreach($arabicLines as $i => $line)
                                <div dir="rtl" lang="ar" style="text-align:right; margin-bottom:3px;">
                                    {{ ($i + 1) }}. {{ rtrim($line, '؛;') }}؛
                                </div>
                            @endforeach
                        @else
                            <span class="blank">&nbsp;</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align:center;"><span class="blank">No classes / goods provided</span></td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endif

{{-- ===== DOCUMENTS FOR USE ===== --}}
@if($sheetType === 'documents_for_use')
    <div class="section-title">1) Trademark Details</div>
    <table>
        <tr>
            <td class="logo-cell">
                @if(!empty($logoPath))
                    <img src="{{ $logoPath }}" alt="TM Logo"><br>
                @else
                    <div class="logo-fallback">{{ $tmName }}</div>
                @endif
                <strong>TM Logo</strong>
            </td>
            <td style="padding:0;">
                <table style="margin:0;">
                    <tr>
                        <td class="inner-label">Class</td>
                        <td>{{ $classesLabel !== '' ? $classesLabel : '—' }}</td>
                    </tr>
                    <tr>
                        <td class="inner-label">Trademark Number</td>
                        <td>{{ $registerNo !== '' ? $registerNo : '—' }}</td>
                    </tr>
                    <tr>
                        <td class="inner-label">TM Name</td>
                        <td>{{ $tmName }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="section-title">1) Applicant Details</div>
    <table>
        <tr>
            <td class="label">Name</td>
            <td>{{ $ticket->applicant_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Address</td>
            <td>{{ $applicantAddress !== '' ? $applicantAddress : '—' }}</td>
        </tr>
    </table>
@endif

{{-- ===== RENEWAL ===== --}}
@if($sheetType === 'renewal')
    <div class="section-title">Trademark Details</div>
    <table>
        <tr>
            <td class="logo-cell">
                @if(!empty($logoPath))
                    <img src="{{ $logoPath }}" alt="TM Logo"><br>
                @else
                    <div class="logo-fallback">{{ $tmName }}</div>
                @endif
            </td>
            <td>
                <strong>Name</strong><br>{{ $tmName }}
            </td>
        </tr>
    </table>

    <div class="section-title">Applicant Details</div>
    <table>
        <tr>
            <td class="label">Name</td>
            <td>{{ $ticket->applicant_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Address</td>
            <td>{{ $applicantAddress !== '' ? $applicantAddress : '—' }}</td>
        </tr>
        <tr>
            <td class="label">Nationality</td>
            <td>{{ $applicantNationality !== '' ? $applicantNationality : '—' }}</td>
        </tr>
        <tr>
            <td class="label">Class</td>
            <td>{{ $classesLabel !== '' ? $classesLabel : '—' }}</td>
        </tr>
        <tr>
            <td class="label">Registration No.</td>
            <td>{{ $registerNo !== '' ? $registerNo : '—' }}</td>
        </tr>
        <tr>
            <td class="label">Renewal Deadline AD</td>
            <td>{{ $renewalDeadline !== '' ? $renewalDeadline : '—' }}</td>
        </tr>
    </table>
    @if($preparedBy !== '')
        <div class="sign">
            <strong>Colleague Who Prepared:</strong> {{ $preparedBy }}
        </div>
    @endif
@endif

{{-- ===== CHANGE OF ADDRESS ===== --}}
@if($sheetType === 'change_of_address')
    <div class="section-title">Trademark Details</div>
    <table>
        <tr>
            <td class="logo-cell">
                @if(!empty($logoPath))
                    <img src="{{ $logoPath }}" alt="TM Logo"><br>
                @else
                    <div class="logo-fallback">{{ $tmName }}</div>
                @endif
            </td>
            <td style="padding:0;">
                <table style="margin:0;">
                    <tr>
                        <td class="inner-label">Name</td>
                        <td>{{ $tmName }}</td>
                    </tr>
                    <tr>
                        <td class="inner-label">Class</td>
                        <td>{{ $classesLabel !== '' ? $classesLabel : '—' }}</td>
                    </tr>
                    <tr>
                        <td class="inner-label">Registration No.</td>
                        <td>{{ $registerNo !== '' ? $registerNo : '—' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="section-title">Change Of Address from:</div>
    <table>
        <tr>
            <td class="label">Name</td>
            <td>{{ $ticket->applicant_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">Old Address</td>
            <td>{{ $oldAddress !== '' ? $oldAddress : '—' }}</td>
        </tr>
    </table>

    <div class="section-title">TO:</div>
    <table>
        <tr>
            <td class="label">Name</td>
            <td>{{ $ticket->applicant_name ?? '—' }}</td>
        </tr>
        <tr>
            <td class="label">New Address</td>
            <td>{{ $newAddress !== '' ? $newAddress : '—' }}</td>
        </tr>
    </table>
@endif

@if($notes !== '')
    <div class="section-title">{{ $sheetType === 'documents_for_use' ? '2) Remarks' : 'Note' }}</div>
    <table>
        <tr>
            <td class="notes-box">{{ $notes }}</td>
        </tr>
    </table>
@endif

<div class="footer">
    {{ $firm['address'] ?? '' }}<br>
    {{ $firm['mailing'] ?? '' }}
    &nbsp;|&nbsp; Tel: {{ $firm['phone'] ?? '' }}
    &nbsp;|&nbsp; {{ $firm['website'] ?? '' }}
    &nbsp;|&nbsp; {{ $firm['email'] ?? '' }}
</div>
</body>
</html>
