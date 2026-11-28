@extends('trademarks::layouts.master')

@section('content')
<style>
    .preview-hero {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(250, 112, 154, 0.3);
    }

    .preview-card {
        background: white;
        border-radius: 15px;
        padding: 0;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 2rem;
        overflow: hidden;
    }

    .preview-header {
        background: linear-gradient(135deg, rgba(250, 112, 154, 0.1), rgba(254, 225, 64, 0.1));
        padding: 1.5rem 2rem;
        border-bottom: 2px solid #f0f0f0;
    }

    .preview-body {
        padding: 3rem;
        min-height: 500px;
        background: #fff;
        box-shadow: inset 0 0 20px rgba(0,0,0,0.03);
    }

    .document-content {
        max-width: 800px;
        margin: 0 auto;
        line-height: 1.8;
        font-size: 1.05rem;
        color: #333;
    }

    .action-bar {
        background: #f8f9fa;
        padding: 1.5rem 2rem;
        border-top: 2px solid #f0f0f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .action-btn {
        padding: 0.8rem 2rem;
        border-radius: 25px;
        border: none;
        font-weight: 700;
        transition: all 0.3s ease;
        margin: 0.3rem;
    }

    .btn-download {
        background: linear-gradient(135deg, #fa709a, #fee140);
        color: white;
        box-shadow: 0 5px 15px rgba(250, 112, 154, 0.3);
    }

    .btn-print {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
    }

    .btn-regenerate {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
        box-shadow: 0 5px 15px rgba(79, 172, 254, 0.3);
    }

    .btn-back {
        background: #6c757d;
        color: white;
    }

    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        color: white;
    }

    .metadata {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
    }

    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #666;
    }

    .success-message {
        background: linear-gradient(135deg, #d4edda, #c3e6cb);
        border: 2px solid #28a745;
        color: #155724;
        padding: 1rem 1.5rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .success-icon {
        font-size: 2rem;
        animation: bounce 1s ease infinite;
    }

    @keyframes bounce {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-10px); }
    }

    .signature-section {
        margin-top: 3rem;
        padding: 2rem;
        background: #f8f9fa;
        border-radius: 10px;
        border: 2px dashed #fa709a;
    }

    .signature-pad {
        border: 2px solid #333;
        border-radius: 8px;
        background: white;
        cursor: crosshair;
        touch-action: none;
    }

    .signature-controls {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
        flex-wrap: wrap;
    }

    .signature-btn {
        padding: 0.6rem 1.5rem;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .btn-clear {
        background: #dc3545;
        color: white;
    }

    .btn-sign {
        background: linear-gradient(135deg, #28a745, #20c997);
        color: white;
        flex: 1;
        font-size: 1.1rem;
    }

    .signature-preview {
        margin-top: 1rem;
        padding: 1rem;
        background: white;
        border-radius: 8px;
        display: none;
    }

    .signature-preview img {
        max-width: 300px;
        border: 1px solid #ddd;
        border-radius: 5px;
    }

    @media print {
        .preview-hero,
        .preview-header,
        .action-bar,
        .success-message,
        .signature-section {
            display: none !important;
        }
        
        .preview-card {
            box-shadow: none;
            border: none;
        }
        
        .preview-body {
            padding: 0;
        }
    }
</style>

<div class="container-fluid">
    <!-- Hero -->
    <div class="preview-hero">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="mb-2">
                    <i class="fas fa-check-circle"></i> POA Generated Successfully
                </h1>
                <p class="mb-0" style="font-size: 1.05rem; opacity: 0.95;">
                    Review your Power of Attorney document and download or print
                </p>
            </div>
            <div class="col-md-4 text-md-right">
                <span style="font-size: 3rem; opacity: 0.7;">
                    <i class="fas fa-file-contract"></i>
                </span>
            </div>
        </div>
    </div>

    <!-- Success Message -->
    <div class="success-message">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div>
            <h5 class="mb-1">Document Ready!</h5>
            <p class="mb-0">Your Power of Attorney has been generated with all variables filled in.</p>
        </div>
    </div>

    <!-- Preview Card -->
    <div class="preview-card">
        <!-- Header -->
        <div class="preview-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-2">
                        <i class="fas fa-file-alt"></i> {{ $template->template_name }}
                    </h5>
                    <div class="metadata">
                        <div class="meta-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <strong>{{ $template->country->country_name ?? 'N/A' }}</strong>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            {{ now()->format('F d, Y') }}
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-user"></i>
                            {{ auth()->user()->name }}
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-md-right">
                    <button onclick="window.print()" class="action-btn btn-print">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>

        <!-- Document Content -->
        <div class="preview-body" id="printable-content">
            <div class="document-content">
                {!! $renderedContent !!}
            </div>

            @if($template->requires_signature)
            <!-- E-Signature Section -->
            <div class="signature-section">
                <h4 style="color: #fa709a; margin-bottom: 1.5rem;">
                    <i class="fas fa-signature"></i> {{ $template->signature_field_label ?? 'Electronic Signature' }}
                </h4>
                
                @if($template->signature_instructions)
                <div class="alert alert-info mb-3">
                    <i class="fas fa-info-circle"></i> {{ $template->signature_instructions }}
                </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Signer Name <span class="text-danger">*</span></strong></label>
                            <input type="text" id="signer_name" class="form-control" placeholder="Enter your full name" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><strong>Email Address</strong></label>
                            <input type="email" id="signer_email" class="form-control" placeholder="your@email.com">
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label><strong>Sign Below <span class="text-danger">*</span></strong></label>
                    <canvas id="signature-pad" class="signature-pad" width="700" height="200"></canvas>
                    <div class="signature-controls">
                        <button type="button" class="signature-btn btn-clear" onclick="clearSignature()">
                            <i class="fas fa-eraser"></i> Clear
                        </button>
                        <button type="button" class="signature-btn btn-sign" onclick="saveSignature()">
                            <i class="fas fa-check-circle"></i> Sign & Complete Document
                        </button>
                    </div>
                </div>

                <div id="signature-preview" class="signature-preview">
                    <strong>Signature Preview:</strong><br>
                    <img id="signature-img" src="" alt="Signature">
                </div>

                <small class="text-muted">
                    <i class="fas fa-shield-alt"></i> Your signature is secure and will be timestamped.
                    Document reference will be generated upon signing.
                </small>
            </div>
            @endif
        </div>

        <!-- Action Bar -->
        <div class="action-bar">
            <div>
                <form action="{{ route('poa.download.pdf', $template->id) }}" method="POST" style="display: inline;">
                    @csrf
                    @foreach(request('variables', []) as $key => $value)
                        <input type="hidden" name="variables[{{ $key }}]" value="{{ $value }}">
                    @endforeach
                    <button type="submit" class="action-btn btn-download">
                        <i class="fas fa-download"></i> Download PDF
                    </button>
                </form>
                
                <button onclick="window.print()" class="action-btn btn-print">
                    <i class="fas fa-print"></i> Print Document
                </button>
            </div>
            
            <div>
                <a href="{{ route('poa.generate.form', $template->id) }}" class="action-btn btn-regenerate">
                    <i class="fas fa-redo"></i> Generate Again
                </a>
                
                <a href="{{ route('poa.select') }}" class="action-btn btn-back">
                    <i class="fas fa-arrow-left"></i> New POA
                </a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
@if($template->requires_signature)
// Initialize signature pad
const canvas = document.getElementById('signature-pad');
const signaturePad = new SignaturePad(canvas, {
    backgroundColor: 'rgb(255, 255, 255)',
    penColor: 'rgb(0, 0, 0)',
    minWidth: 1,
    maxWidth: 3
});

// Resize canvas to fit container
function resizeCanvas() {
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    canvas.width = canvas.offsetWidth * ratio;
    canvas.height = canvas.offsetHeight * ratio;
    canvas.getContext("2d").scale(ratio, ratio);
    signaturePad.clear();
}

window.addEventListener("resize", resizeCanvas);
resizeCanvas();

// Clear signature
function clearSignature() {
    signaturePad.clear();
    document.getElementById('signature-preview').style.display = 'none';
}

// Save signature
function saveSignature() {
    if (signaturePad.isEmpty()) {
        Swal.fire({
            icon: 'warning',
            title: 'No Signature',
            text: 'Please provide your signature before proceeding.',
            confirmButtonColor: '#fa709a'
        });
        return;
    }

    const signerName = document.getElementById('signer_name').value.trim();
    if (!signerName) {
        Swal.fire({
            icon: 'warning',
            title: 'Name Required',
            text: 'Please enter your full name.',
            confirmButtonColor: '#fa709a'
        });
        document.getElementById('signer_name').focus();
        return;
    }

    // Get signature as data URL
    const signatureData = signaturePad.toDataURL();

    // Show preview
    document.getElementById('signature-img').src = signatureData;
    document.getElementById('signature-preview').style.display = 'block';

    // Prepare data
    const data = {
        signature_data: signatureData,
        signer_name: signerName,
        signer_email: document.getElementById('signer_email').value,
        variables: {!! json_encode(request('variables', [])) !!},
        _token: '{{ csrf_token() }}'
    };

    // Show loading
    Swal.fire({
        title: 'Processing Signature...',
        html: 'Please wait while we save your signed document.',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Save signature via AJAX
    fetch('{{ route('poa.save-signature', $template->id) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            Swal.fire({
                icon: 'success',
                title: 'Document Signed Successfully!',
                html: `
                    <div style="text-align: left; padding: 1rem;">
                        <p><strong>Document Reference:</strong> <code style="font-size: 1.1rem; color: #28a745;">${result.reference}</code></p>
                        <p><strong>Verification Code:</strong> <code style="font-size: 1.1rem; color: #007bff;">${result.verification_code}</code></p>
                        <p class="text-muted mt-2"><small>Please save these codes for your records.</small></p>
                    </div>
                `,
                confirmButtonText: 'View Signed Document',
                confirmButtonColor: '#28a745',
                showCancelButton: true,
                cancelButtonText: 'Close'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '/trademarks/poa/signed/' + data.reference;
                }
            });

            // Disable form after signing
            document.getElementById('signer_name').disabled = true;
            document.getElementById('signer_email').disabled = true;
            document.querySelector('.btn-sign').disabled = true;
            document.querySelector('.btn-clear').disabled = true;
            canvas.style.pointerEvents = 'none';
            canvas.style.opacity = '0.6';
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Signature Failed',
            text: 'An error occurred while saving your signature. Please try again.',
            confirmButtonColor: '#dc3545'
        });
    });
}
@endif

// Alternative: Generate PDF client-side
function generatePDFClientSide() {
    const element = document.getElementById('printable-content');
    const opt = {
        margin: 1,
        filename: 'POA_{{ str_replace(' ', '_', $template->template_name) }}_{{ now()->format('Y-m-d') }}.pdf',
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
    };
    
    html2pdf().set(opt).from(element).save();
}
</script>
@endsection

