<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POA - {{ $template->template_name }}</title>
    <style>
        @page {
            margin: 2cm;
        }

        body {
            font-family: 'DejaVu Sans', 'Arial', sans-serif;
            font-size: 12pt;
            line-height: 1.6;
            color: #333;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #333;
        }

        .header h1 {
            font-size: 18pt;
            margin: 0 0 10px 0;
            color: #000;
        }

        .header .metadata {
            font-size: 10pt;
            color: #666;
        }

        .content {
            text-align: justify;
            margin-bottom: 30px;
        }

        .content p {
            margin-bottom: 15px;
        }

        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 1px solid #999;
            text-align: center;
            font-size: 9pt;
            color: #666;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        table, th, td {
            border: 1px solid #999;
        }

        th, td {
            padding: 10px;
            text-align: left;
        }

        th {
            background-color: #f0f0f0;
            font-weight: bold;
        }

        .signature-section {
            margin-top: 50px;
        }

        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 50px 0 5px 0;
        }

        .signature-label {
            font-size: 10pt;
            color: #666;
        }

        h2 {
            font-size: 14pt;
            color: #000;
            margin-top: 20px;
            margin-bottom: 10px;
        }

        h3 {
            font-size: 12pt;
            color: #333;
            margin-top: 15px;
            margin-bottom: 8px;
        }

        strong {
            font-weight: bold;
            color: #000;
        }

        ul, ol {
            margin-left: 20px;
            margin-bottom: 15px;
        }

        li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>{{ $template->template_name }}</h1>
        <div class="metadata">
            <strong>Country:</strong> {{ $template->country->country_name ?? 'N/A' }} | 
            <strong>Date:</strong> {{ now()->format('F d, Y') }}
        </div>
    </div>

    <!-- Content -->
    <div class="content">
        {!! $content !!}
    </div>

    @if(isset($signature) && $signature)
    <!-- Signature Section -->
    <div style="margin-top: 50px; padding: 20px; background: #f8f8f8; border: 2px solid #28a745; border-radius: 10px;">
        <h3 style="color: #28a745; margin-bottom: 20px; text-align: center;">
            Electronic Signature
        </h3>
        
        <div style="text-align: center; margin-bottom: 20px;">
            <img src="{{ $signature }}" alt="Signature" style="max-width: 300px; max-height: 150px; border: 1px solid #333; background: white; padding: 10px;">
        </div>

        @if(isset($signed_info))
        <table style="width: 100%; margin-top: 20px; border: none;">
            <tr>
                <td style="border: none; padding: 5px;"><strong>Signed by:</strong></td>
                <td style="border: none; padding: 5px;">{{ $signed_info->signer_name }}</td>
                <td style="border: none; padding: 5px;"><strong>Date:</strong></td>
                <td style="border: none; padding: 5px;">{{ $signed_info->signed_at->format('F d, Y h:i A') }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 5px;"><strong>Reference:</strong></td>
                <td style="border: none; padding: 5px;" colspan="3">{{ $signed_info->document_reference }}</td>
            </tr>
            <tr>
                <td style="border: none; padding: 5px;"><strong>Verification Code:</strong></td>
                <td style="border: none; padding: 5px;">{{ $signed_info->verification_code }}</td>
                <td style="border: none; padding: 5px;"><strong>IP Address:</strong></td>
                <td style="border: none; padding: 5px;">{{ $signed_info->signer_ip }}</td>
            </tr>
        </table>
        @endif

        <p style="text-align: center; font-size: 9pt; color: #666; margin-top: 15px;">
            <strong>This signature is legally binding and timestamped.</strong><br>
            Digitally signed and cryptographically secured.
        </p>
    </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        <p>
            <strong>POWER OF ATTORNEY</strong><br>
            @if(isset($signed_info))
                Digitally signed on {{ $signed_info->signed_at->format('F d, Y \a\t h:i A') }}<br>
                This document is electronically signed and legally binding.
            @else
                Generated on {{ now()->format('F d, Y \a\t h:i A') }}<br>
                This document is computer-generated.
            @endif
        </p>
    </div>
</body>
</html>

