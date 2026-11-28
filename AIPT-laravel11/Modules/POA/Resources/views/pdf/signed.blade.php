<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @include('poa::pdf.partials.page-styles')
</head>
<body>
    {!! app(\Modules\POA\Services\POADocumentDisplayService::class)->renderSheet($document, $signature) !!}
</body>
</html>
