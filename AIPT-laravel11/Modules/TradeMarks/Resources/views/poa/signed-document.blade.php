@extends('trademarks::layouts.master')

@section('content')
<style>
    .signed-hero {
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(40, 167, 69, 0.3);
    }

    .verification-badge {
        background: #fff;
        color: #28a745;
        padding: 1rem 1.5rem;
        border-radius: 10px;
        display: inline-block;
        font-weight: 700;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }

    .signed-card {
        background: white;
        border-radius: 15px;
        padding: 0;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 2rem;
        overflow: hidden;
    }

    .signed-header {
        background: linear-gradient(135deg, rgba(40, 167, 69, 0.1), rgba(32, 201, 151, 0.1));
        padding: 2rem;
        border-bottom: 2px solid #f0f0f0;
    }

    .signature-meta {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .meta-box {
        background: #f8f9fa;
        padding: 1rem;
        border-radius: 8px;
        border-left: 4px solid #28a745;
    }

    .meta-label {
        font-weight: 600;
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 0.3rem;
    }

    .meta-value {
        font-size: 1.1rem;
        color: #333;
        font-weight: 700;
    }

    .document-body {
        padding: 3rem;
        min-height: 400px;
    }

    .document-content {
        max-width: 800px;
        margin: 0 auto;
        line-height: 1.8;
    }

    .signature-display {
        margin-top: 3rem;
        padding: 2rem;
        background: #f8f9fa;
        border-radius: 10px;
        text-align: center;
    }

    .signature-display img {
        max-width: 400px;
        border: 2px solid #28a745;
        border-radius: 8px;
        background: white;
        padding: 1rem;
    }

    .action-btn {
        padding: 0.8rem 2rem;
        border-radius: 25px;
        border: none;
        font-weight: 700;
        margin: 0.5rem;
        transition: all 0.3s ease;
    }

    .btn-download {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
    }

    .btn-print {
        background: linear-gradient(135deg, #fa709a, #fee140);
        color: white;
    }

    .btn-back {
        background: #6c757d;
        color: white;
    }

    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        color: white;
    }

    .verified-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: #d4edda;
        color: #155724;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
    }

    .unverified-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: #fff3cd;
        color: #856404;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
    }
</style>

<div class="container-fluid">
    <!-- Hero -->
    <div class="signed-hero">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="mb-2">
                    <i class="fas fa-certificate"></i> Signed POA Document
                </h1>
                <p class="mb-2" style="font-size: 1.05rem; opacity: 0.95;">
                    {{ $template->template_name }}
                </p>
                <div class="verification-badge">
                    <i class="fas fa-fingerprint"></i> {{ $signature->document_reference }}
                </div>
            </div>
            <div class="col-md-4 text-md-right">
                @if($signature->is_verified)
                    <span class="verified-badge">
                        <i class="fas fa-check-circle"></i> Verified
                    </span>
                @else
                    <span class="unverified-badge">
                        <i class="fas fa-clock"></i> Pending Verification
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Signed Document -->
    <div class="signed-card">
        <!-- Header with Metadata -->
        <div class="signed-header">
            <h4 class="mb-3"><i class="fas fa-info-circle"></i> Document Information</h4>
            
            <div class="signature-meta">
                <div class="meta-box">
                    <div class="meta-label"><i class="fas fa-user"></i> Signed By</div>
                    <div class="meta-value">{{ $signature->signer_name }}</div>
                    @if($signature->signer_email)
                        <small class="text-muted">{{ $signature->signer_email }}</small>
                    @endif
                </div>

                <div class="meta-box">
                    <div class="meta-label"><i class="fas fa-calendar-check"></i> Signed On</div>
                    <div class="meta-value">{{ $signature->signed_at->format('M d, Y') }}</div>
                    <small class="text-muted">{{ $signature->signed_at->format('h:i A') }}</small>
                </div>

                <div class="meta-box">
                    <div class="meta-label"><i class="fas fa-map-marker-alt"></i> Country</div>
                    <div class="meta-value">{{ $template->country->country_name ?? 'N/A' }}</div>
                </div>

                <div class="meta-box">
                    <div class="meta-label"><i class="fas fa-network-wired"></i> IP Address</div>
                    <div class="meta-value">{{ $signature->signer_ip }}</div>
                </div>
            </div>
        </div>

        <!-- Document Content -->
        <div class="document-body" id="printable-content">
            <div class="document-content">
                {!! $renderedContent !!}
            </div>

            <!-- Signature Display -->
            <div class="signature-display">
                <h5><i class="fas fa-signature"></i> Electronic Signature</h5>
                <p class="text-muted">Digitally signed by {{ $signature->signer_name }} on {{ $signature->signed_at->format('F d, Y \a\t h:i A') }}</p>
                <img src="{{ $signature->signature_data }}" alt="Signature">
                <p class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt"></i> This signature is legally binding and timestamped.<br>
                        <strong>Reference:</strong> {{ $signature->document_reference }} |
                        <strong>Verification Code:</strong> {{ $signature->verification_code }}
                    </small>
                </p>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="text-center mb-4">
        <a href="{{ route('poa.download-signed-pdf', $signature->document_reference) }}" class="action-btn btn-download">
            <i class="fas fa-file-pdf"></i> Download PDF
        </a>
        <button onclick="window.print()" class="action-btn btn-print">
            <i class="fas fa-print"></i> Print Document
        </button>
        <a href="{{ route('poa.index') }}" class="action-btn btn-back">
            <i class="fas fa-arrow-left"></i> Back to Templates
        </a>
    </div>
</div>

<style>
    @media print {
        .signed-hero,
        .action-btn,
        .signed-header {
            display: none !important;
        }
        
        .signed-card {
            box-shadow: none;
            border: none;
        }
    }
</style>
@endsection






