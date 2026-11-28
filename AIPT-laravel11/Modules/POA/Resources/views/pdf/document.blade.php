<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('poa::pdf.partials.pdf-compact-styles')
</head>
<body>
    {!! app(\Modules\POA\Services\POADocumentDisplayService::class)->renderSheet(
        $document,
        $signature ?? null,
        $languageMode ?? 'both',
        $signatureMode ?? 'normal',
        false,
        $textAlign ?? 'justify'
    ) !!}
</body>
</html>
