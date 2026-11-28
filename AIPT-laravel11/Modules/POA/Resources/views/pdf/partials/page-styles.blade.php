<style>
    html, body {
        font-family: 'Times New Roman', Times, timesnewroman, Liberation Serif, serif;
        font-size: 12pt;
        color: #1a1a2e;
        margin: 0;
        padding: 0;
    }

    /* Arabic: keep a Unicode-capable face when available */
    [lang="ar"], .poa-ar, [dir="rtl"] {
        font-family: 'Times New Roman', Times, timesnewroman, DejaVu Sans, dejavusans, serif;
    }

    /* Bidi-safe rendering for mixed Arabic/English */
    [dir="rtl"], [lang="ar"], .poa-ar {
        direction: rtl;
        unicode-bidi: plaintext;
        text-align: right;
    }
    [dir="ltr"], [lang="en"], .poa-en {
        direction: ltr;
        unicode-bidi: plaintext;
        text-align: left;
    }

    /* ── Document sheet (shared: screen, print, PDF) ── */
    .poa-sheet {
        background: #fff;
        color: #1a1a2e;
        font-family: 'Times New Roman', Times, timesnewroman, Liberation Serif, serif;
        font-size: 12pt;
        line-height: 1.2;
    }

    .poa-sheet strong,
    .poa-clause__text strong {
        font-weight: bold;
    }

    .poa-sheet__header {
        text-align: center;
        border-bottom: 1px solid #1a1a2e;
        padding-bottom: 4px;
        margin-bottom: 6px;
    }

    .poa-sheet__title {
        font-size: 14pt;
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: 3px;
        margin: 0 0 4px;
        letter-spacing: 0.02em;
        line-height: 1.2;
    }

    .poa-sheet__title-sep {
        margin: 0 8px;
        opacity: 0.4;
        text-decoration: none;
        font-weight: 400;
    }

    .poa-sheet__title-ar {
        text-decoration: underline;
    }

    .poa-sheet__meta {
        text-align: center;
        font-size: 11pt;
        color: #555;
    }

    .poa-sheet__meta span {
        display: inline-block;
        margin: 0 8px;
    }

    .poa-sheet__body {
        margin-bottom: 4px;
    }

    .poa-clause {
        margin-bottom: 4px;
    }

    .poa-clause:last-child {
        margin-bottom: 0;
    }

    .poa-clause__label {
        font-weight: 700;
        margin: 0 0 2px;
        font-size: 12pt;
    }

    .poa-party-block__name,
    .poa-party-block__address,
    .poa-party-block__name strong,
    .poa-party-block__address strong {
        font-weight: bold;
    }

    .poa-scope-paragraph {
        margin: 0 0 3px;
    }

    .poa-clause__text {
        margin: 0 0 3px;
        font-size: 12pt;
        line-height: 1.2;
    }

    .poa-list {
        margin: 2px 0 4px 16px;
        padding: 0;
    }

    .poa-list li {
        margin-bottom: 1px;
    }

    /* Text alignment (preview + PDF) — body content only; title stays centered */
    .poa-sheet.poa-align-left .poa-sheet__body,
    .poa-sheet.poa-align-left .poa-sheet__body p,
    .poa-sheet.poa-align-left .poa-sheet__body .poa-clause__text,
    .poa-sheet.poa-align-left .poa-sheet__body .poa-clause__label,
    .poa-sheet.poa-align-left .poa-sheet__body .poa-list li,
    .poa-sheet.poa-align-left .poa-sheet__body td,
    .poa-sheet.poa-align-left .poa-sheet__body [dir="ltr"],
    .poa-sheet.poa-align-left .poa-sheet__body [dir="rtl"],
    .poa-sheet.poa-align-left .poa-sheet__body .poa-en,
    .poa-sheet.poa-align-left .poa-sheet__body .poa-ar {
        text-align: left !important;
    }

    .poa-sheet.poa-align-right .poa-sheet__body,
    .poa-sheet.poa-align-right .poa-sheet__body p,
    .poa-sheet.poa-align-right .poa-sheet__body .poa-clause__text,
    .poa-sheet.poa-align-right .poa-sheet__body .poa-clause__label,
    .poa-sheet.poa-align-right .poa-sheet__body .poa-list li,
    .poa-sheet.poa-align-right .poa-sheet__body td,
    .poa-sheet.poa-align-right .poa-sheet__body [dir="ltr"],
    .poa-sheet.poa-align-right .poa-sheet__body [dir="rtl"],
    .poa-sheet.poa-align-right .poa-sheet__body .poa-en,
    .poa-sheet.poa-align-right .poa-sheet__body .poa-ar {
        text-align: right !important;
    }

    .poa-sheet.poa-align-center .poa-sheet__body,
    .poa-sheet.poa-align-center .poa-sheet__body p,
    .poa-sheet.poa-align-center .poa-sheet__body .poa-clause__text,
    .poa-sheet.poa-align-center .poa-sheet__body .poa-clause__label,
    .poa-sheet.poa-align-center .poa-sheet__body .poa-list li,
    .poa-sheet.poa-align-center .poa-sheet__body td,
    .poa-sheet.poa-align-center .poa-sheet__body [dir="ltr"],
    .poa-sheet.poa-align-center .poa-sheet__body [dir="rtl"],
    .poa-sheet.poa-align-center .poa-sheet__body .poa-en,
    .poa-sheet.poa-align-center .poa-sheet__body .poa-ar {
        text-align: center !important;
    }

    .poa-sheet.poa-align-justify .poa-sheet__body,
    .poa-sheet.poa-align-justify .poa-sheet__body p,
    .poa-sheet.poa-align-justify .poa-sheet__body .poa-clause__text,
    .poa-sheet.poa-align-justify .poa-sheet__body .poa-clause__label,
    .poa-sheet.poa-align-justify .poa-sheet__body .poa-list li,
    .poa-sheet.poa-align-justify .poa-sheet__body td,
    .poa-sheet.poa-align-justify .poa-sheet__body [dir="ltr"],
    .poa-sheet.poa-align-justify .poa-sheet__body [dir="rtl"],
    .poa-sheet.poa-align-justify .poa-sheet__body .poa-en,
    .poa-sheet.poa-align-justify .poa-sheet__body .poa-ar {
        text-align: justify !important;
    }

    .poa-sheet.poa-align-left .poa-bilingual-table th,
    .poa-sheet.poa-align-right .poa-bilingual-table th,
    .poa-sheet.poa-align-center .poa-bilingual-table th,
    .poa-sheet.poa-align-justify .poa-bilingual-table th {
        text-align: center !important;
    }

    /* Bilingual Legalized POA — typical GCC 2-column legal table */
    .poa-bilingual-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
        font-family: 'Times New Roman', Times, timesnewroman, Liberation Serif, serif;
        font-size: 10pt;
    }

    .poa-bilingual-table th.poa-bilingual-title,
    .poa-bilingual-table td.poa-bilingual-title,
    .poa-bilingual-table .poa-sheet__title {
        background: #fff;
        font-size: 10pt;
        font-weight: 700;
        text-align: center !important;
        text-decoration: underline;
        text-underline-offset: 2px;
        padding: 4px 3px;
        line-height: 1.25;
        vertical-align: middle;
    }

    .poa-bilingual-table th,
    .poa-bilingual-table td {
        border: 1px solid #000;
        padding: 3px 4px;
        vertical-align: top;
        line-height: 1.15;
        font-size: 10pt;
        width: 50%;
    }

    .poa-bilingual-table th:first-child,
    .poa-bilingual-table td.poa-en,
    .poa-bilingual-table td.poa-col-en {
        direction: ltr;
        font-family: 'Times New Roman', Times, timesnewroman, 'Liberation Serif', serif;
    }

    .poa-bilingual-table th:last-child,
    .poa-bilingual-table td.poa-ar,
    .poa-bilingual-table td.poa-col-ar {
        direction: rtl;
        font-family: 'Times New Roman', Times, timesnewroman, 'Liberation Serif', serif;
    }

    .poa-bilingual-table th {
        background: #fff;
        font-weight: 700;
        text-align: center;
        font-size: 10pt;
        padding: 3px 4px;
    }

    .poa-bilingual-table .poa-clause__text,
    .poa-bilingual-table p,
    .poa-bilingual-table li {
        margin: 0;
        font-size: 10pt !important;
        line-height: 1.15 !important;
        font-family: inherit;
    }

    .poa-bilingual-table ul,
    .poa-bilingual-table .poa-list {
        margin: 1px 0 2px 14px;
        padding: 0;
    }

    .poa-bilingual-table td.poa-col-ar.poa-bilingual-title,
    .poa-bilingual-table td.poa-ar.poa-bilingual-title,
    .poa-bilingual-table td.poa-col-en.poa-bilingual-title,
    .poa-bilingual-table td.poa-en.poa-bilingual-title {
        text-align: center !important;
    }

    /* Legalized bilingual columns: Times New Roman, body follows alignment, titles stay centered */
    .poa-sheet .poa-bilingual-table,
    .poa-sheet .poa-bilingual-table td,
    .poa-sheet .poa-bilingual-table th,
    .poa-sheet .poa-bilingual-table p,
    .poa-sheet .poa-bilingual-table li,
    .poa-sheet .poa-bilingual-table span,
    .poa-sheet .poa-bilingual-table strong {
        font-family: 'Times New Roman', Times, timesnewroman, 'Liberation Serif', serif !important;
    }

    .poa-sheet .poa-bilingual-table td.poa-col-en,
    .poa-sheet .poa-bilingual-table td.poa-en {
        direction: ltr !important;
    }

    .poa-sheet .poa-bilingual-table td.poa-col-ar,
    .poa-sheet .poa-bilingual-table td.poa-ar {
        direction: rtl !important;
    }

    .poa-sheet.poa-align-justify .poa-bilingual-table td.poa-col-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-justify .poa-bilingual-table td.poa-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-justify .poa-bilingual-table td.poa-col-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-justify .poa-bilingual-table td.poa-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-justify .poa-bilingual-table td .poa-clause__text,
    .poa-sheet.poa-align-justify .poa-bilingual-table td .poa-clause__label,
    .poa-sheet.poa-align-justify .poa-bilingual-table td p,
    .poa-sheet.poa-align-justify .poa-bilingual-table td li {
        text-align: justify !important;
    }

    .poa-sheet.poa-align-left .poa-bilingual-table td.poa-col-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-left .poa-bilingual-table td.poa-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-left .poa-bilingual-table td.poa-col-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-left .poa-bilingual-table td.poa-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-left .poa-bilingual-table td .poa-clause__text,
    .poa-sheet.poa-align-left .poa-bilingual-table td p,
    .poa-sheet.poa-align-left .poa-bilingual-table td li {
        text-align: left !important;
    }

    .poa-sheet.poa-align-right .poa-bilingual-table td.poa-col-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-right .poa-bilingual-table td.poa-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-right .poa-bilingual-table td.poa-col-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-right .poa-bilingual-table td.poa-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-right .poa-bilingual-table td .poa-clause__text,
    .poa-sheet.poa-align-right .poa-bilingual-table td p,
    .poa-sheet.poa-align-right .poa-bilingual-table td li {
        text-align: right !important;
    }

    .poa-sheet.poa-align-center .poa-bilingual-table td.poa-col-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-center .poa-bilingual-table td.poa-en:not(.poa-bilingual-title),
    .poa-sheet.poa-align-center .poa-bilingual-table td.poa-col-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-center .poa-bilingual-table td.poa-ar:not(.poa-bilingual-title),
    .poa-sheet.poa-align-center .poa-bilingual-table td .poa-clause__text,
    .poa-sheet.poa-align-center .poa-bilingual-table td p,
    .poa-sheet.poa-align-center .poa-bilingual-table td li {
        text-align: center !important;
    }

    .poa-sheet .poa-bilingual-table td.poa-bilingual-title,
    .poa-sheet.poa-align-justify .poa-bilingual-table td.poa-bilingual-title,
    .poa-sheet.poa-align-left .poa-bilingual-table td.poa-bilingual-title,
    .poa-sheet.poa-align-right .poa-bilingual-table td.poa-bilingual-title,
    .poa-sheet.poa-align-center .poa-bilingual-table td.poa-bilingual-title,
    .poa-sheet .poa-bilingual-table td.poa-col-en.poa-bilingual-title,
    .poa-sheet .poa-bilingual-table td.poa-en.poa-bilingual-title,
    .poa-sheet .poa-bilingual-table td.poa-col-ar.poa-bilingual-title,
    .poa-sheet .poa-bilingual-table td.poa-ar.poa-bilingual-title {
        text-align: center !important;
        font-weight: 700 !important;
        text-decoration: underline;
    }

    .poa-signature-area {
        margin-top: 2px;
    }

    .poa-signature-area__table {
        width: 100%;
        border-collapse: collapse;
    }

    .poa-signature-area__label {
        width: 70px;
        font-weight: 700;
        font-size: 12pt;
        padding: 2px 6px 2px 0;
        vertical-align: bottom;
    }

    .poa-signature-area__line {
        border-bottom: 1px solid #333;
        height: 16px;
        padding: 0;
    }

    .poa-sheet__signed {
        margin-top: 6px;
        padding-top: 4px;
        border-top: 1px dashed #999;
    }

    .poa-sheet__signed-grid {
        width: 100%;
        margin-bottom: 4px;
    }

    .poa-sheet__signed-grid table {
        width: 100%;
        border-collapse: collapse;
    }

    .poa-sheet__signed-grid td {
        vertical-align: middle;
        padding: 0;
    }

    .poa-sheet__signed-grid td:last-child {
        text-align: right;
        width: 180px;
    }

    .poa-sheet__signature-img {
        max-height: 36px;
        max-width: 140px;
    }

    .poa-sheet__verification {
        font-size: 9pt;
        color: #555;
    }

    .poa-sheet__verification code {
        font-size: 9pt;
        background: #f4f4f8;
        padding: 1px 5px;
        border-radius: 3px;
    }

    .poa-sheet__esign-note {
        margin-top: 4px;
        font-size: 8pt;
        color: #666;
        text-align: center;
        font-style: italic;
    }

    .poa-sheet__footer {
        margin-top: 4px;
        padding-top: 2px;
        border-top: 1px solid #ddd;
        font-size: 8pt;
        color: #888;
        text-align: center;
        line-height: 1.2;
    }
</style>
