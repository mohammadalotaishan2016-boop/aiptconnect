<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: timesnewroman, "Times New Roman", serif; font-size: 13pt; color: #000; }
        .sheet { width: 100%; border-collapse: collapse; border: 2px solid #000; margin: 0 0 8px; }
        .brand { text-align: center; padding: 10px 8px 6px; }
        .brand-line { width: auto; margin: 0 auto; border-collapse: collapse; }
        .brand-line td { border: 0; vertical-align: middle; padding: 0 4px; }
        .brand img { width: 22mm; height: 16.3mm; }
        .title {
            text-align: left;
            font-weight: bold;
            font-size: 20pt;
            padding: 0;
            white-space: nowrap;
        }
        .meta { width: 100%; border-collapse: collapse; margin: 0; }
        .meta td {
            width: 25%;
            border: 1px solid #000;
            text-align: center;
            font-weight: bold;
            font-size: 13pt;
            padding: 7px 6px;
            vertical-align: middle;
        }
        .logo { width: 24mm; height: 17.7mm; }
        .flag { width: 14mm; height: 10.5mm; vertical-align: middle; }
        .update-title {
            font-weight: bold;
            font-size: 14pt;
            padding: 12px 14px 0;
        }
        .section-label {
            direction: ltr;
            text-align: left;
            font-weight: bold;
            font-size: 12pt;
            padding: 12px 14px 0;
        }
        .body {
            padding: 4px 14px 8px;
            font-size: 12.5pt;
            line-height: 1.55;
            font-weight: normal;
            text-align: justify;
        }
        .body p {
            margin: 0 0 0.45em 0;
            padding: 0;
            text-align: justify;
            page-break-inside: avoid;
        }
        .ltr { direction: ltr; text-align: justify; }
        .rtl { direction: rtl; text-align: justify; }
        .ltr p, .rtl p { text-align: justify; }
        .body-last { padding-bottom: 16px; }
        .item { margin: 0 0 14px; page-break-inside: avoid; }
    </style>
</head>
<body>
    <table class="sheet">
        <tr>
            <td class="brand">
                <table class="brand-line">
                    <tr>
                        <td>
                            @if(is_file($logoPath))
                                <img src="{{ $logoPath }}" alt="AIPT" width="83" height="61">
                            @endif
                        </td>
                        <td class="title">- Intellectual Property Updates</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @foreach($items as $item)
        <div class="item" style="page-break-inside: avoid">
            <table class="meta">
                <tr>
                    <td>
                        @if(is_file($logoPath))
                            <img class="logo" src="{{ $logoPath }}" alt="AIPT" width="91" height="67">
                        @endif
                    </td>
                    <td>{{ $item['dateStamp'] }}</td>
                    <td>
                        @if($item['flagPath'])
                            <img class="flag" src="{{ $item['flagPath'] }}" alt="" width="53" height="40">
                        @endif
                    </td>
                    <td>{{ $item['countryName'] }}</td>
                </tr>
            </table>
            <div class="update-title {{ $item['titleDir'] }}">{{ $item['updateTitle'] }}</div>
            <div class="section-label">Summary</div>
            <div class="body {{ $item['summaryDir'] }} {{ $includeDetails ? '' : 'body-last' }}">{!! $item['summaryHtml'] !!}</div>
            @if($includeDetails)
                <div class="section-label">Details</div>
                <div class="body body-last {{ $item['bodyDir'] }}">{!! $item['bodyHtml'] !!}</div>
            @endif
        </div>
    @endforeach
</body>
</html>
