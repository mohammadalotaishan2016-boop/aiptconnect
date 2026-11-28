@extends('poa::layouts.master')

@section('title', $document->reference)

@section('styles')
@include('poa::pdf.partials.page-styles')
@include('poa::pdf.partials.pdf-compact-styles', ['scope' => '.doc-paper'])
<style>
    /* Signed / Draft: one Times face (regular + bold). Legalized keeps the compact bilingual sheet. */
    @font-face {
        font-family: 'POA Times';
        src: url('{{ route('poa.fonts', ['file' => 'LiberationSerif-Regular.ttf']) }}') format('truetype');
        font-weight: 400;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: 'POA Times';
        src: url('{{ route('poa.fonts', ['file' => 'LiberationSerif-Bold.ttf']) }}') format('truetype');
        font-weight: 700;
        font-style: normal;
        font-display: swap;
    }
    @font-face {
        font-family: 'POA Times';
        src: url('{{ route('poa.fonts', ['file' => 'LiberationSerif-Italic.ttf']) }}') format('truetype');
        font-weight: 400;
        font-style: italic;
        font-display: swap;
    }
    @font-face {
        font-family: 'POA Times';
        src: url('{{ route('poa.fonts', ['file' => 'LiberationSerif-BoldItalic.ttf']) }}') format('truetype');
        font-weight: 700;
        font-style: italic;
        font-display: swap;
    }
    .doc-paper:not(.poa-notes-page) .poa-sheet--single,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single h1,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single p,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single li,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single span,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single strong,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single b,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-clause__text,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-clause__label,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-sheet__title,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-signature-line,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-party-block,
    .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-party-block strong {
        font-family: 'POA Times', 'Times New Roman', Times, serif !important;
        font-size: 12pt !important;
        line-height: 1.15 !important;
    }
    .doc-paper .poa-sheet--single .poa-sheet__title,
    .doc-paper .poa-sheet--single .poa-sheet__title span {
        font-size: 24pt !important;
        line-height: 1.15 !important;
        text-align: center !important;
        font-weight: 700 !important;
    }
    .doc-paper .poa-sheet--single .poa-sheet__header {
        margin-bottom: 12pt !important;
        padding-bottom: 6pt !important;
    }
    .doc-paper.poa-notes-page { margin-top: 1.5rem; }
    .doc-paper .poa-notes-page .poa-sheet__title,
    .doc-paper .poa-notes-title {
        font-size: 16pt !important;
    }
    .poa-notes-country { margin-top: 12pt; }
    .poa-notes-item { margin-bottom: 8pt; }
    .doc-paper .poa-sheet--single .poa-clause__label,
    .doc-paper .poa-sheet--single strong,
    .doc-paper .poa-sheet--single b,
    .doc-paper .poa-sheet--single .poa-signature-line {
        font-weight: 700 !important;
    }
    .doc-paper .poa-sheet--single .poa-sheet__footer,
    .doc-paper .poa-sheet--single .poa-sheet__verification,
    .doc-paper .poa-sheet--single .poa-sheet__esign-note {
        font-size: 10pt !important;
    }
    .doc-page-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    .doc-back-link {
        color: #667eea;
        text-decoration: none;
        font-size: .9rem;
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        margin-bottom: .5rem;
    }
    .doc-back-link:hover { color: #764ba2; }
    .doc-ref-title {
        font-size: 1.5rem;
        font-weight: 700;
        margin: 0;
        color: #1a1a2e;
    }
    .doc-badges { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: .65rem; }
    .doc-badge {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .35rem .85rem;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 600;
    }
    .doc-badge--type { background: #eef1ff; color: #4c5fd7; }
    .doc-badge--signed { background: #e8faf0; color: #1a8a4a; }
    .doc-badge--draft { background: #fff6e6; color: #b36b00; }
    .doc-badge--pending { background: #e8f4ff; color: #0077b6; }
    .doc-actions {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem;
        align-items: center;
    }
    .doc-export-options {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .35rem .75rem;
        padding: .45rem .9rem;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 999px;
        font-size: .85rem;
        color: #475569;
    }
    .doc-export-options__label {
        font-size: .78rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #8892a6;
    }
    .doc-export-options .form-check-inline {
        margin: 0;
        display: inline-flex;
        align-items: center;
        gap: .3rem;
    }
    .doc-export-options .form-check-input {
        margin: 0;
        cursor: pointer;
    }
    .doc-export-options .form-check-label {
        cursor: pointer;
        user-select: none;
        white-space: nowrap;
    }

    .doc-paper.export-hide-english .poa-col-en,
    .doc-paper.export-hide-english .poa-sheet__title-en,
    .doc-paper.export-hide-english .poa-sheet__title-sep {
        display: none !important;
    }
    .doc-paper.export-hide-english .poa-bilingual-table .poa-col-ar {
        width: 100% !important;
    }
    .doc-paper.export-hide-english .poa-bilingual-table colgroup col:first-child {
        width: 0 !important;
    }
    .doc-paper.export-hide-english .poa-bilingual-table colgroup col:last-child {
        width: 100% !important;
    }
    .doc-paper.export-hide-arabic .poa-col-ar,
    .doc-paper.export-hide-arabic .poa-sheet__title-ar,
    .doc-paper.export-hide-arabic .poa-sheet__title-sep {
        display: none !important;
    }
    .doc-paper.export-hide-arabic .poa-bilingual-table .poa-col-en {
        width: 100% !important;
    }
    .doc-paper.export-hide-arabic .poa-bilingual-table colgroup col:first-child {
        width: 100% !important;
    }
    .doc-paper.export-hide-arabic .poa-bilingual-table colgroup col:last-child {
        width: 0 !important;
    }

    .doc-paper.export-hide-arabic .poa-lang-ar { display: none !important; }
    .doc-paper.export-hide-arabic .poa-lang-en { display: block !important; }
    .doc-paper.export-hide-english .poa-lang-en { display: none !important; }
    .doc-paper.export-hide-english .poa-lang-ar { display: block !important; }

    .doc-paper.export-hide-esign .poa-signature-esign {
        display: none !important;
    }

    .doc-paper.export-hide-manual .poa-signature-manual {
        display: none !important;
    }

    .doc-export-options .form-check-input:disabled + .form-check-label {
        opacity: .55;
        cursor: not-allowed;
    }

    .doc-export-divider {
        width: 1px;
        height: 20px;
        background: #e2e8f0;
        margin: 0 .15rem;
    }
    .doc-actions .btn {
        border-radius: 999px;
        padding: .55rem 1.15rem;
        font-weight: 600;
        font-size: .88rem;
    }

    .doc-layout { display: grid; grid-template-columns: 320px 1fr; gap: 1.25rem; align-items: start; }
    @media (max-width: 991px) { .doc-layout { grid-template-columns: 1fr; } }

    .doc-info-stack { display: grid; gap: 1rem; }
    .doc-info-card {
        background: #fff;
        border-radius: 14px;
        padding: 1.1rem 1.25rem;
        box-shadow: 0 4px 18px rgba(0,0,0,.06);
        border: 1px solid #eef0f4;
    }
    .doc-info-card__title {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #8892a6;
        font-weight: 700;
        margin-bottom: .75rem;
        display: flex;
        align-items: center;
        gap: .4rem;
    }
    .doc-info-card__title i { color: #667eea; }
    .doc-info-item { margin-bottom: .65rem; }
    .doc-info-item:last-child { margin-bottom: 0; }
    .doc-info-item dt {
        font-size: .72rem;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #8892a6;
        margin-bottom: .15rem;
        font-weight: 600;
    }
    .doc-info-item dd { margin: 0; font-size: .9rem; color: #1a1a2e; line-height: 1.45; }
    .doc-chip-list { display: flex; flex-wrap: wrap; gap: .35rem; }
    .doc-chip {
        background: #f4f6fb;
        color: #3d4a66;
        border-radius: 999px;
        padding: .2rem .65rem;
        font-size: .78rem;
        font-weight: 500;
    }

    .doc-preview-wrap {
        background: linear-gradient(145deg, #e8ecf4 0%, #d5dce8 100%);
        border-radius: 18px;
        padding: 1.5rem;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.6);
    }
    .doc-preview-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding: 0 .25rem;
    }
    .doc-preview-toolbar span {
        font-size: .82rem;
        color: #5c677d;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: .4rem;
    }
    .doc-paper {
        background: #fff;
        max-width: 210mm;
        margin: 0 auto;
        min-height: 280mm;
        padding: 14mm 16mm;
        box-shadow: 0 12px 40px rgba(0,0,0,.12), 0 2px 6px rgba(0,0,0,.06);
        border-radius: 2px;
        position: relative;
    }
    .doc-paper::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2);
        border-radius: 2px 2px 0 0;
    }
    @page {
        size: A4 portrait;
        margin: 8mm;
    }

    @media print {
        body { background: #fff !important; }
        .poa-sidebar, .no-print, .doc-page-header, .doc-info-stack, .doc-preview-toolbar { display: none !important; }
        .d-flex { display: block !important; }
        .poa-content { padding: 0 !important; }
        .doc-layout { display: block !important; }
        .doc-preview-wrap {
            background: none !important;
            padding: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }
        .doc-paper {
            max-width: 100% !important;
            min-height: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            box-shadow: none !important;
            border-radius: 0 !important;
        }
        .doc-paper::before { display: none !important; }
        .doc-paper.poa-notes-page {
            break-before: page;
            page-break-before: always;
        }

        .doc-paper .poa-sheet {
            font-family: 'Times New Roman', Times, Liberation Serif, serif !important;
            font-size: 10pt !important;
            line-height: 1.15 !important;
        }
        .doc-paper:not(.poa-notes-page) .poa-sheet--single,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single h1,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single p,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single li,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single span,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single strong,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single b,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-clause__text,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-clause__label,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-sheet__title,
        .doc-paper:not(.poa-notes-page) .poa-sheet--single .poa-signature-line {
            font-family: 'POA Times', 'Times New Roman', Times, serif !important;
            font-size: 12pt !important;
            line-height: 1.05 !important;
        }
        .doc-paper .poa-sheet--single .poa-clause {
            margin-bottom: 1px !important;
            padding-bottom: 1px !important;
        }
        .doc-paper .poa-sheet--single .poa-sheet__header {
            margin-bottom: 12pt !important;
            padding-bottom: 6pt !important;
        }
        .doc-paper .poa-sheet--single .poa-sheet__title,
        .doc-paper .poa-sheet--single .poa-sheet__title span {
            font-size: 24pt !important;
            line-height: 1.15 !important;
            text-align: center !important;
        }
        .doc-paper .poa-notes-page .poa-sheet__title,
        .doc-paper .poa-notes-title {
            font-size: 16pt !important;
        }
        .doc-paper .poa-sheet--single.poa-align-justify .poa-sheet__body p,
        .doc-paper .poa-sheet--single.poa-align-justify .poa-clause__text,
        .doc-paper .poa-sheet--single.poa-align-justify .poa-list li {
            text-align: justify !important;
        }
        .doc-paper .poa-sheet--single .poa-signature-line {
            text-align: left !important;
        }
        .doc-paper .poa-sheet__title,
        .doc-paper .poa-bilingual-table th.poa-bilingual-title,
        .doc-paper .poa-bilingual-table td.poa-bilingual-title {
            font-size: 10pt !important;
            line-height: 1.25 !important;
            margin-bottom: 0 !important;
            text-align: center !important;
            font-weight: 700 !important;
            text-decoration: underline !important;
        }
        .doc-paper .poa-sheet__header {
            padding-bottom: 3px !important;
            margin-bottom: 4px !important;
        }
        .doc-paper .poa-clause__text,
        .doc-paper .poa-clause__label {
            font-size: 10pt !important;
            line-height: 1.15 !important;
        }
        .doc-paper .poa-bilingual-table {
            font-size: 10pt !important;
            table-layout: fixed !important;
        }
        .doc-paper .poa-bilingual-table thead {
            display: table-header-group !important;
        }
        .doc-paper .poa-sheet__footer {
            display: none !important;
        }
        .doc-paper .poa-bilingual-table th,
        .doc-paper .poa-bilingual-table td {
            font-size: 10pt !important;
            line-height: 1.15 !important;
            padding: 3px 4px !important;
            border: 1px solid #000 !important;
            width: 50% !important;
        }
        .doc-paper .poa-bilingual-table .poa-clause__text,
        .doc-paper .poa-bilingual-table p,
        .doc-paper .poa-bilingual-table li {
            font-size: 10pt !important;
            line-height: 1.15 !important;
        }
        .doc-paper .poa-clause__text strong { font-weight: bold !important; }
    }
</style>
@endsection

@section('content')
<div class="doc-page-header no-print">
    <div>
        <a href="{{ route('poa.documents.index') }}" class="doc-back-link"><i class="bi bi-arrow-left"></i> All Documents</a>
        <h1 class="doc-ref-title">{{ $document->reference }}</h1>
        <div class="doc-badges">
            <span class="doc-badge doc-badge--type"><i class="bi bi-file-earmark-text"></i> {{ $document->type->name_en }}</span>
            @if($document->status === 'signed')
                <span class="doc-badge doc-badge--signed"><i class="bi bi-check-circle-fill"></i> Signed</span>
            @elseif($document->status === 'draft')
                <span class="doc-badge doc-badge--draft"><i class="bi bi-pencil-square"></i> Draft</span>
            @else
                <span class="doc-badge doc-badge--pending"><i class="bi bi-hourglass-split"></i> {{ ucfirst($document->status) }}</span>
            @endif
        </div>
    </div>
    <div class="doc-actions">
        <div class="doc-export-options">
            @if($hasArabic)
            <span class="doc-export-options__label">Language</span>
            @if($usesBilingualLayout ?? false)
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="exportLang" id="exportBoth" value="both" checked>
                <label class="form-check-label" for="exportBoth">Both</label>
            </div>
            @endif
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="exportLang" id="exportEn" value="en" @if(!($usesBilingualLayout ?? false)) checked @endif>
                <label class="form-check-label" for="exportEn">English</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="exportLang" id="exportAr" value="ar">
                <label class="form-check-label" for="exportAr">Arabic</label>
            </div>
            <span class="doc-export-divider"></span>
            @endif
            <span class="doc-export-options__label">Signature</span>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="sigNormal"
                       {{ ($defaultSignatureMode ?? 'normal') === 'normal' ? 'checked' : '' }}>
                <label class="form-check-label" for="sigNormal">Normal (print &amp; sign)</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="sigEsign"
                       {{ ($defaultSignatureMode ?? 'normal') === 'esign' ? 'checked' : '' }}
                       @if(!$document->signature) disabled title="Sign the document first" @endif>
                <label class="form-check-label" for="sigEsign">E-sign</label>
            </div>
            <span class="doc-export-divider"></span>
            <span class="doc-export-options__label">Align</span>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="exportAlign" id="alignLeft" value="left">
                <label class="form-check-label" for="alignLeft">Left</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="exportAlign" id="alignCenter" value="center">
                <label class="form-check-label" for="alignCenter">Center</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="exportAlign" id="alignRight" value="right">
                <label class="form-check-label" for="alignRight">Right</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="exportAlign" id="alignJustify" value="justify" checked>
                <label class="form-check-label" for="alignJustify">Justified</label>
            </div>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="printBtn">
            <i class="bi bi-printer"></i> Print
        </button>
        @can('download', $document)
        <a href="{{ route('poa.documents.download', $document->reference) }}" class="btn btn-poa" id="downloadPdfBtn">
            <i class="bi bi-download"></i> Download PDF
        </a>
        @endcan
        @can('sign', $document)
            @if(!$document->isSigned() && $document->type->code !== 'draft')
            <a href="{{ route('poa.sign.show', $document->reference) }}" class="btn btn-poa-accent">
                <i class="bi bi-pen"></i> Sign
            </a>
            @endif
        @endcan
    </div>
</div>

<div class="doc-layout">
    <aside class="doc-info-stack no-print">
        <div class="doc-info-card">
            <div class="doc-info-card__title"><i class="bi bi-person-badge"></i> Applicant</div>
            <dl class="mb-0">
                <div class="doc-info-item">
                    <dt>Name</dt>
                    <dd>{{ $document->applicant_name }}</dd>
                </div>
                <div class="doc-info-item">
                    <dt>Address</dt>
                    <dd>{{ $document->applicant_address }}</dd>
                </div>
                @if($document->source_module)
                <div class="doc-info-item">
                    <dt>Source</dt>
                    <dd>{{ ucfirst(str_replace('_', ' ', $document->source_module)) }}@if($document->applicant_id) <span class="text-muted">#{{ $document->applicant_id }}</span>@endif</dd>
                </div>
                @endif
            </dl>
        </div>

        <div class="doc-info-card">
            <div class="doc-info-card__title"><i class="bi bi-people"></i> Agents</div>
            @foreach($document->agents as $agent)
                <div class="doc-info-item">
                    <dd><strong>{{ $agent->name_en }}</strong>@if($agent->company_type_en) <span class="text-muted">· {{ $agent->company_type_en }}</span>@endif</dd>
                </div>
            @endforeach
            @if($document->agents->count() > 1)
                <span class="doc-chip">Jointly or Separately</span>
            @endif
        </div>

        <div class="doc-info-card">
            <div class="doc-info-card__title"><i class="bi bi-bullseye"></i> Scope</div>
            <div class="doc-info-item">
                <dt>Actions</dt>
                <dd><div class="doc-chip-list">@foreach($document->actions as $a)<span class="doc-chip">{{ $a->label_en }}</span>@endforeach</div></dd>
            </div>
            <div class="doc-info-item">
                <dt>Subject Matters</dt>
                <dd><div class="doc-chip-list">@foreach($document->subjectMatters as $s)<span class="doc-chip">{{ $s->label_en }}</span>@endforeach</div></dd>
            </div>
            @if($document->legalPowers->isNotEmpty())
            <div class="doc-info-item">
                <dt>Legal Powers</dt>
                <dd><div class="doc-chip-list">@foreach($document->legalPowers as $p)<span class="doc-chip" title="{{ $p->label_en }}">{{ \Illuminate\Support\Str::limit($p->label_en, 40) }}</span>@endforeach</div></dd>
            </div>
            @endif
            <div class="doc-info-item">
                <dt>Countries</dt>
                <dd><div class="doc-chip-list">@foreach($document->countries as $c)<span class="doc-chip">{{ $c->country_name }}</span>@endforeach</div></dd>
            </div>
        </div>

        <div class="doc-info-card">
            <div class="doc-info-card__title"><i class="bi bi-clock-history"></i> Duration &amp; Record</div>
            <dl class="mb-0">
                <div class="doc-info-item">
                    <dt>Duration</dt>
                    <dd>{{ $document->durationType->label_en ?? '—' }}@if($document->duration_years) ({{ $document->duration_years }} years)@endif</dd>
                </div>
                <div class="doc-info-item">
                    <dt>Created</dt>
                    <dd>{{ $document->created_at->format('M d, Y H:i') }}@if($document->creator) · {{ $document->creator->name ?? 'User #'.$document->created_by }}@endif</dd>
                </div>
                @if($document->signature)
                <div class="doc-info-item">
                    <dt>Verification</dt>
                    <dd><code>{{ $document->signature->verification_code }}</code></dd>
                </div>
                @endif
            </dl>
        </div>
    </aside>

    <div class="doc-preview-wrap">
        <div class="doc-preview-toolbar no-print">
            <span><i class="bi bi-file-text"></i> Document Preview
                @if($isEdited ?? false)
                    <span class="badge bg-warning text-dark ms-1">Edited</span>
                @endif
            </span>
            <span class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                <span class="text-muted">A4 · {{ ($usesBilingualLayout ?? false) ? 'Bilingual' : 'Full page' }}</span>
                @if($canEdit ?? false)
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="editDocBtn">
                    <i class="bi bi-pencil-square"></i> Edit like Word
                </button>
                <button type="button" class="btn btn-sm btn-success rounded-pill d-none" id="saveDocBtn">
                    <i class="bi bi-save"></i> Save
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill d-none" id="cancelEditBtn">Cancel</button>
                <button type="button" class="btn btn-sm btn-outline-warning rounded-pill {{ ($isEdited ?? false) ? '' : 'd-none' }}" id="resetDocBtn">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
                @endif
            </span>
        </div>
        <div class="doc-paper" id="docPaper">
            {!! $documentSheet !!}
        </div>
        @if(!empty($notesPage))
        <div class="doc-paper poa-notes-page" id="docNotes">
            {!! $notesPage !!}
        </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script>
$(function() {
    const $paper = $('#docPaper');
    const $notes = $('#docNotes');
    const $sigNormal = $('#sigNormal');
    const $sigEsign = $('#sigEsign');
    const baseDownloadUrl = @json(route('poa.documents.download', $document->reference));
    const updateContentUrl = @json(route('poa.documents.update-content', $document->reference));
    const csrfToken = @json(csrf_token());
    const hasArabic = @json($hasArabic);
    const usesBilingualLayout = @json($usesBilingualLayout ?? false);
    let editing = false;
    let originalHtml = $paper.html();

    function languageMode() {
        if (!hasArabic) return 'en';
        if (!usesBilingualLayout) {
            return $('input[name="exportLang"]:checked').val() || 'en';
        }
        return $('input[name="exportLang"]:checked').val() || 'both';
    }

    function signatureMode() {
        if ($sigEsign.is(':checked') && !$sigNormal.is(':checked')) {
            return 'esign';
        }
        return 'normal';
    }

    function textAlign() {
        return $('input[name="exportAlign"]:checked').val() || 'justify';
    }

    function syncExportView() {
        if (editing) return;
        $paper.removeClass('export-hide-english export-hide-arabic export-hide-esign export-hide-manual');
        $notes.removeClass('export-hide-english export-hide-arabic');

        const lang = languageMode();
        if (lang === 'en') {
            $paper.addClass('export-hide-arabic');
            $notes.addClass('export-hide-arabic');
        } else if (lang === 'ar') {
            $paper.addClass('export-hide-english');
            $notes.addClass('export-hide-english');
        }

        $paper.toggleClass('export-hide-manual', !$sigNormal.is(':checked'));
        $paper.toggleClass('export-hide-esign', !$sigEsign.is(':checked'));

        const $sheet = $paper.find('.poa-sheet');
        $sheet.removeClass('poa-align-left poa-align-right poa-align-center poa-align-justify');
        $sheet.addClass('poa-align-' + textAlign());
    }

    function downloadUrl() {
        const params = new URLSearchParams();
        params.set('language', languageMode());
        params.set('signature_mode', signatureMode());
        params.set('align', textAlign());
        return baseDownloadUrl + '?' + params.toString();
    }

    function refreshExport() {
        syncExportView();
        $('#downloadPdfBtn').attr('href', downloadUrl());
    }

    function setEditMode(on) {
        editing = on;
        $('#editDocBtn').toggleClass('d-none', on);
        $('#saveDocBtn, #cancelEditBtn').toggleClass('d-none', !on);
        $('.doc-export-options').toggle(!on);

        if (on) {
            originalHtml = $paper.html();
            $paper.summernote({
                focus: true,
                height: 900,
                placeholder: 'Edit document like Word…',
                toolbar: [
                    ['style', ['style']],
                    ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
                    ['fontname', ['fontname']],
                    ['fontsize', ['fontsize']],
                    ['color', ['color']],
                    ['para', ['ul', 'ol', 'paragraph']],
                    ['height', ['height']],
                    ['table', ['table']],
                    ['insert', ['link', 'picture', 'hr']],
                    ['view', ['fullscreen', 'codeview', 'help']],
                ],
                fontNames: ['Times New Roman', 'Arial', 'Courier New', 'Georgia', 'Tahoma', 'Verdana'],
                fontSizes: ['8', '9', '10', '11', '12', '14', '16', '18', '24', '36'],
                callbacks: {
                    onInit: function() {
                        $paper.next('.note-editor').find('.note-editable').css({
                            'font-family': usesBilingualLayout ? "'Times New Roman', Times, serif" : "'POA Times', 'Times New Roman', Times, serif",
                            'font-size': usesBilingualLayout ? '10pt' : '12pt',
                            'min-height': '280mm',
                            'background': '#fff',
                            'padding': '14mm 16mm',
                        });
                    }
                }
            });
            $paper.summernote('code', originalHtml);
        } else if ($paper.next('.note-editor').length) {
            $paper.summernote('destroy');
        }
    }

    $('#editDocBtn').on('click', function() {
        setEditMode(true);
    });

    $('#cancelEditBtn').on('click', function() {
        if ($paper.next('.note-editor').length) {
            $paper.summernote('code', originalHtml);
            $paper.summernote('destroy');
        }
        $paper.html(originalHtml);
        setEditMode(false);
        refreshExport();
    });

    $('#saveDocBtn').on('click', function() {
        const html = $paper.summernote('code');
        $.ajax({
            url: updateContentUrl,
            method: 'PUT',
            data: { html: html, _token: csrfToken },
            success: function(res) {
                if ($paper.next('.note-editor').length) {
                    $paper.summernote('destroy');
                }
                $paper.html(res.html || html);
                originalHtml = $paper.html();
                setEditMode(false);
                $('#resetDocBtn').removeClass('d-none');
                refreshExport();
                Swal.fire({ icon: 'success', title: 'Saved', text: res.message || 'Document content saved.', confirmButtonColor: '#667eea' });
            },
            error: function(xhr) {
                Swal.fire({ icon: 'error', title: 'Save failed', text: xhr.responseJSON?.message || 'Save failed.', confirmButtonColor: '#d33' });
            }
        });
    });

    $('#resetDocBtn').on('click', function() {
        Swal.fire({
            title: 'Restore the generated document?',
            text: 'Your edits will be discarded.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, restore it'
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: updateContentUrl,
                method: 'PUT',
                data: { html: '<p></p>', reset: 1, _token: csrfToken },
                success: function(res) {
                    if ($paper.next('.note-editor').length) {
                        $paper.summernote('destroy');
                        setEditMode(false);
                    }
                    $paper.html(res.html);
                    originalHtml = $paper.html();
                    $('#resetDocBtn').addClass('d-none');
                    refreshExport();
                    Swal.fire({ icon: 'success', title: 'Restored', text: res.message || 'Document restored.', confirmButtonColor: '#667eea' });
                },
                error: function(xhr) {
                    Swal.fire({ icon: 'error', title: 'Reset failed', text: xhr.responseJSON?.message || 'Reset failed.', confirmButtonColor: '#d33' });
                }
            });
        });
    });

    $sigNormal.on('change', function() {
        if ($(this).is(':checked')) {
            $sigEsign.prop('checked', false);
        } else if (!$sigEsign.is(':checked')) {
            $(this).prop('checked', true);
        }
        refreshExport();
    });

    $sigEsign.on('change', function() {
        if ($(this).is(':checked')) {
            $sigNormal.prop('checked', false);
        } else if (!$sigNormal.is(':checked')) {
            $(this).prop('checked', true);
        }
        refreshExport();
    });

    $('input[name="exportLang"]').on('change', refreshExport);
    $('input[name="exportAlign"]').on('change', refreshExport);

    $('#downloadPdfBtn').on('click', function() {
        this.href = downloadUrl();
    });

    $('#printBtn').on('click', function() {
        syncExportView();
        window.print();
    });

    refreshExport();
});
</script>
@endsection
