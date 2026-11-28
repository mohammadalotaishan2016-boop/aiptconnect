{{-- Compact Times Roman styles shared by PDF download and document preview --}}
@php
    $scope = $scope ?? '';
    $s = $scope !== '' ? rtrim($scope, ' ') . ' ' : '';
@endphp
<style>
    {{ $s }}body,
    {{ $s }}.poa-sheet {
        font-family: timesnewroman, 'Times New Roman', Times, Liberation Serif, serif;
        font-size: 10pt;
        line-height: 1.15;
        color: #000;
    }

    @if($scope === '')
    body {
        margin: 0;
        padding: 0;
    }
    @endif

    {{ $s }}.poa-sheet__footer {
        display: none !important;
    }

    {{ $s }}.poa-bilingual-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-family: timesnewroman, 'Times New Roman', Times, Liberation Serif, serif;
        font-size: 10pt;
    }

    {{ $s }}.poa-bilingual-table td,
    {{ $s }}.poa-bilingual-table th {
        border: 1px solid #000;
        padding: 3px 4px;
        vertical-align: top;
        font-size: 10pt;
        line-height: 1.15;
        width: 50%;
    }

    {{ $s }}.poa-bilingual-table td.poa-bilingual-title,
    {{ $s }}.poa-bilingual-table th.poa-bilingual-title {
        font-size: 10pt !important;
        font-weight: bold !important;
        text-align: center !important;
        text-decoration: underline;
        line-height: 1.25 !important;
        padding: 4px 3px !important;
        vertical-align: middle !important;
    }

    {{ $s }}.poa-bilingual-table,
    {{ $s }}.poa-bilingual-table td,
    {{ $s }}.poa-bilingual-table th,
    {{ $s }}.poa-bilingual-table p,
    {{ $s }}.poa-bilingual-table li,
    {{ $s }}.poa-bilingual-table span,
    {{ $s }}.poa-bilingual-table strong {
        font-family: 'Times New Roman', Times, timesnewroman, 'Liberation Serif', serif !important;
    }

    {{ $s }}.poa-bilingual-table td.poa-col-en,
    {{ $s }}.poa-bilingual-table td.poa-en {
        direction: ltr !important;
    }

    {{ $s }}.poa-bilingual-table td.poa-col-ar,
    {{ $s }}.poa-bilingual-table td.poa-ar {
        direction: rtl !important;
    }

    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td.poa-col-en:not(.poa-bilingual-title),
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td.poa-en:not(.poa-bilingual-title),
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td.poa-col-ar:not(.poa-bilingual-title),
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td.poa-ar:not(.poa-bilingual-title),
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td .poa-clause__text,
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td .poa-clause__label,
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td p,
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td li {
        text-align: justify !important;
    }

    {{ $s }}.poa-bilingual-table td.poa-bilingual-title,
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td.poa-bilingual-title,
    {{ $s }}.poa-sheet.poa-align-left .poa-bilingual-table td.poa-bilingual-title,
    {{ $s }}.poa-sheet.poa-align-right .poa-bilingual-table td.poa-bilingual-title,
    {{ $s }}.poa-sheet.poa-align-center .poa-bilingual-table td.poa-bilingual-title,
    {{ $s }}.poa-bilingual-table td.poa-col-en.poa-bilingual-title,
    {{ $s }}.poa-bilingual-table td.poa-en.poa-bilingual-title,
    {{ $s }}.poa-bilingual-table td.poa-col-ar.poa-bilingual-title,
    {{ $s }}.poa-bilingual-table td.poa-ar.poa-bilingual-title {
        text-align: center !important;
        font-weight: bold !important;
        text-decoration: underline;
    }

    {{ $s }}.poa-clause__text,
    {{ $s }}.poa-clause__label,
    {{ $s }}.poa-signature-line,
    {{ $s }}p,
    {{ $s }}li {
        margin: 0;
        padding: 0;
        font-size: 10pt;
        line-height: 1.15;
        font-family: inherit;
    }

    {{ $s }}.poa-clause__label {
        font-weight: bold;
        margin-bottom: 1px;
    }

    {{ $s }}ul,
    {{ $s }}ol,
    {{ $s }}.poa-list {
        margin: 1px 0 1px 14px;
        padding: 0;
    }

    {{ $s }}.poa-col-ar ul,
    {{ $s }}.poa-col-ar ol,
    {{ $s }}.poa-ar ul,
    {{ $s }}.poa-ar ol,
    {{ $s }}[dir="rtl"] ul,
    {{ $s }}[dir="rtl"] ol {
        margin: 1px 14px 1px 0;
        padding: 0;
    }

    {{ $s }}strong,
    {{ $s }}.poa-clause__text strong {
        font-weight: bold;
    }

    {{ $s }}.poa-signature-line {
        margin: 2px 0 !important;
        text-align: left !important;
    }

    {{ $s }}[dir="rtl"] .poa-signature-line {
        text-align: right !important;
    }

    {{ $s }}.poa-sheet__signature-img {
        display: inline-block;
        max-height: 64px;
        max-width: 160px;
        vertical-align: middle;
    }

    {{ $s }}.poa-sheet__title {
        font-size: 10pt;
        font-weight: bold;
        text-decoration: underline;
        margin: 0;
        line-height: 1.25;
        text-align: center;
    }

    /* mPDF ignores :not(), so justify is repeated with selectors it understands */
    {{ $s }}.poa-align-justify .poa-bilingual-table td,
    {{ $s }}.poa-align-justify .poa-bilingual-table p,
    {{ $s }}.poa-align-justify .poa-bilingual-table li,
    {{ $s }}.poa-align-justify .poa-bilingual-table .poa-clause__text {
        text-align: justify;
        text-justify: inter-word;
    }

    {{ $s }}.poa-align-justify .poa-bilingual-table td.poa-bilingual-title {
        text-align: center;
    }

    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td .poa-signature-line {
        text-align: left !important;
    }

    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table td[dir="rtl"] .poa-signature-line,
    {{ $s }}.poa-sheet.poa-align-justify .poa-bilingual-table [dir="rtl"] .poa-signature-line {
        text-align: right !important;
    }
</style>
