@php
    $locale = $locale ?? 'en';
    $isAr = $locale === 'ar';
    $signerName = trim((string) ($signerName ?? ''));
    $signerTitle = trim((string) ($signerTitle ?? ''));
    $signatureImage = trim((string) ($signatureImage ?? ''));
    $signedDate = trim((string) ($signedDate ?? ''));
    if ($signedDate === '') {
        $signedDate = now()->format('d/m/Y');
    }
@endphp
{{-- Typical POA signature labels (flat — nested tables break mPDF pagination) --}}
<br>
<div class="poa-signature-area" dir="{{ $isAr ? 'rtl' : 'ltr' }}" lang="{{ $locale }}">
    <p class="poa-signature-line"><strong>{{ $isAr ? 'الاسم:' : 'NAME:' }}</strong>@if($signerName !== '') {{ $signerName }}@endif</p>
    <p class="poa-signature-line"><strong>{{ $isAr ? 'المنصب:' : 'POSITION:' }}</strong>@if($signerTitle !== '') {{ $signerTitle }}@endif</p>
    <p class="poa-signature-line poa-signature-line--mark"><strong>{{ $isAr ? 'التوقيع:' : 'SIGNATURE:' }}</strong>@if($signatureImage !== '') <img src="{{ $signatureImage }}" alt="{{ $isAr ? 'التوقيع' : 'Signature' }}" class="poa-sheet__signature-img" width="140" height="46" style="width:140px;height:46px;vertical-align:middle;">@endif</p>
    <p class="poa-signature-line"><strong>{{ $isAr ? 'التاريخ:' : 'DATE:' }}</strong> {{ $signedDate }}</p>
</div>
