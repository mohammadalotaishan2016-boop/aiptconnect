@php
    $formatter = app(\Modules\POA\Services\POADocumentDisplayService::class);
    $skipManualSignature = fn (string $section) => !($showManualSignature ?? true) && $formatter->sectionIsSignature($section);
    $signatureImage = (isset($signature) && $signature && method_exists($signature, 'safeSignatureData'))
        ? $signature->safeSignatureData()
        : '';
    $signedDate = (isset($signature) && $signature && $signature->signed_at)
        ? $signature->signed_at->format('d/m/Y')
        : '';
@endphp
<article class="poa-sheet poa-align-{{ $textAlign ?? 'justify' }}@if(!($showBilingual ?? false)) poa-sheet--single @endif">
    @if($showBilingual ?? false)
        {{-- Typical GCC bilingual POA: 2-column table, title per language (not thead — avoids mPDF page-2 repeat) --}}
        <div class="poa-sheet__body">
            <table class="poa-bilingual-table" width="100%" cellspacing="0" cellpadding="0">
                <colgroup>
                    <col style="width:50%">
                    <col style="width:50%">
                </colgroup>
                <tbody>
                    <tr>
                        <td class="poa-col-en poa-en poa-bilingual-title" dir="ltr" lang="en">
                            {{ $headerEn }}
                        </td>
                        <td class="poa-col-ar poa-ar poa-bilingual-title" dir="rtl" lang="ar">
                            {{ $headerAr }}
                        </td>
                    </tr>
                    @php $max = max(count($sectionsEn), count($sectionsAr)); @endphp
                    @for($i = 0; $i < $max; $i++)
                        @php
                            $enSection = $sectionsEn[$i] ?? '';
                            $arSection = $sectionsAr[$i] ?? '';
                            $isSigRow = $formatter->sectionIsSignature($enSection) || $formatter->sectionIsSignature($arSection);
                        @endphp
                        @if($isSigRow && !($showManualSignature ?? true))
                            @continue
                        @endif
                    <tr @if($isSigRow) class="poa-signature-manual" @endif>
                        <td class="poa-col-en poa-en" dir="ltr" lang="en" style="text-align:justify">{!! $enSection !== '' ? $formatter->formatSection($enSection, 'en', $signerName ?? '', $signerTitle ?? '', $signatureImage, $signedDate) : '' !!}</td>
                        <td class="poa-col-ar poa-ar" dir="rtl" lang="ar" style="text-align:justify">{!! $arSection !== '' ? $formatter->formatSection($arSection, 'ar', $signerName ?? '', $signerTitle ?? '', $signatureImage, $signedDate) : '' !!}</td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>
    @else
    {{-- Signed / Draft: full-page single column (not half-width bilingual) --}}
    <div class="poa-lang-pane poa-lang-en" @if($showArabicOnly ?? false) style="display:none" @endif>
        <header class="poa-sheet__header">
            <h1 class="poa-sheet__title poa-sheet__title-en-only">{{ $headerEn }}</h1>
        </header>
        <div class="poa-sheet__body">
            @forelse($sectionsEn as $section)
                @if($skipManualSignature($section))
                    @continue
                @endif
                <section class="poa-clause @if($formatter->sectionIsSignature($section)) poa-signature-manual @endif">
                    {!! $formatter->formatSection($section, 'en', $signerName ?? '', $signerTitle ?? '', $signatureImage, $signedDate) !!}
                </section>
            @empty
                <p class="text-muted mb-0">No document content available.</p>
            @endforelse
        </div>
    </div>

    @if(count($sectionsAr ?? []) > 0)
    <div class="poa-lang-pane poa-lang-ar" dir="rtl" lang="ar" @if(!($showArabicOnly ?? false)) style="display:none" @endif>
        <header class="poa-sheet__header">
            <h1 class="poa-sheet__title" dir="rtl" lang="ar">{{ $headerAr }}</h1>
        </header>
        <div class="poa-sheet__body">
            @foreach($sectionsAr as $section)
                @if($skipManualSignature($section))
                    @continue
                @endif
                <section class="poa-clause @if($formatter->sectionIsSignature($section)) poa-signature-manual @endif">
                    {!! $formatter->formatSection($section, 'ar', $signerName ?? '', $signerTitle ?? '', $signatureImage, $signedDate) !!}
                </section>
            @endforeach
        </div>
    </div>
    @endif
    @endif

    @if(($showEsignFooter ?? false) && $signature)
        <footer class="poa-sheet__signed poa-signature-esign">
            <div class="poa-sheet__signed-grid">
                <table><tr>
                    <td>
                        <p class="mb-1"><strong>{{ ($showArabicOnly ?? false) ? 'وقع بواسطة:' : 'Signed by:' }}</strong> {{ $signature->signer_name }}</p>
                        <p class="mb-0 text-muted">{{ $signature->signed_at->format('F d, Y \a\t H:i') }}</p>
                    </td>
                    <td>
                        @if($signature->safeSignatureData())
                        <img src="{{ $signature->safeSignatureData() }}" alt="Signature" class="poa-sheet__signature-img">
                        @endif
                    </td>
                </tr></table>
            </div>
            <p class="poa-sheet__verification mb-0">
                {{ ($showArabicOnly ?? false) ? 'رمز التحقق:' : 'Verification code:' }} <code>{{ $signature->verification_code }}</code>
            </p>
            <p class="poa-sheet__esign-note mb-0">
                {{ ($showArabicOnly ?? false) ? 'توقيع إلكتروني ملزم قانوناً مع طابع زمني.' : 'This is a legally binding electronic signature with timestamp.' }}
            </p>
        </footer>
    @endif

    <div class="poa-sheet__footer">
        Copyright © AIP&amp;T. All rights reserved.
    </div>
</article>
