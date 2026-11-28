@extends('trademarks::layouts.master')

@section('content')
<style>
    .list-hero {
        background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(79, 172, 254, 0.3);
    }

    .signed-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        border-left: 4px solid #28a745;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        transition: all 0.3s ease;
    }

    .signed-card:hover {
        transform: translateX(5px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .stat-card {
        background: white;
        border-radius: 10px;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    }

    .stat-value {
        font-size: 2.5rem;
        font-weight: 700;
        color: #4facfe;
    }

    .verified-badge {
        background: #d4edda;
        color: #155724;
        padding: 0.3rem 0.8rem;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .pending-badge {
        background: #fff3cd;
        color: #856404;
        padding: 0.3rem 0.8rem;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .action-btn {
        padding: 0.4rem 1rem;
        border-radius: 8px;
        margin: 0.2rem;
        font-size: 0.85rem;
        transition: all 0.3s ease;
        border: none;
        color: white;
    }

    .btn-view {
        background: linear-gradient(135deg, #667eea, #764ba2);
    }

    .btn-download {
        background: linear-gradient(135deg, #f093fb, #f5576c);
    }

    .action-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        color: white;
    }
</style>

<div class="container-fluid">
    <!-- Hero -->
    <div class="list-hero">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="mb-2">
                    <i class="fas fa-certificate"></i> Signed Documents
                </h1>
                <p class="mb-0" style="font-size: 1.05rem; opacity: 0.95;">
                    {{ $template->template_name }}
                </p>
            </div>
            <div class="col-md-4 text-md-right">
                <a href="{{ route('poa.show', $template->id) }}" class="btn btn-light">
                    <i class="fas fa-arrow-left"></i> Back to Template
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-value">{{ $signatures->total() }}</div>
                <div class="text-muted">Total Signatures</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-value">{{ $signatures->where('is_verified', true)->count() }}</div>
                <div class="text-muted">Verified</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-value">{{ $signatures->where('is_verified', false)->count() }}</div>
                <div class="text-muted">Pending</div>
            </div>
        </div>
    </div>

    <!-- Signed Documents List -->
    @if($signatures->count() > 0)
        @foreach($signatures as $signature)
            <div class="signed-card">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-2">
                            <i class="fas fa-user"></i> {{ $signature->signer_name }}
                        </h5>
                        <div class="mb-1">
                            <strong>Reference:</strong> <code>{{ $signature->document_reference }}</code>
                        </div>
                        @if($signature->signer_email)
                            <div class="mb-1">
                                <i class="fas fa-envelope"></i> {{ $signature->signer_email }}
                            </div>
                        @endif
                        <div>
                            @if($signature->is_verified)
                                <span class="verified-badge">
                                    <i class="fas fa-check-circle"></i> Verified
                                </span>
                            @else
                                <span class="pending-badge">
                                    <i class="fas fa-clock"></i> Pending
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="col-md-4">
                        <small class="text-muted">
                            <i class="fas fa-calendar"></i> {{ $signature->signed_at->format('M d, Y h:i A') }}
                        </small><br>
                        <small class="text-muted">
                            <i class="fas fa-network-wired"></i> {{ $signature->signer_ip }}
                        </small><br>
                        @if($signature->signer)
                            <small class="text-muted">
                                <i class="fas fa-user-tie"></i> By: {{ $signature->signer->name }}
                            </small>
                        @endif
                    </div>
                    <div class="col-md-2 text-md-right">
                        <a href="{{ route('poa.view-signed', $signature->document_reference) }}" class="action-btn btn-view">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a href="{{ route('poa.download-signed-pdf', $signature->document_reference) }}" class="action-btn btn-download">
                            <i class="fas fa-download"></i> PDF
                        </a>
                    </div>
                </div>
            </div>
        @endforeach

        <!-- Pagination -->
        <div class="d-flex justify-content-center mt-4">
            {{ $signatures->links() }}
        </div>
    @else
        <div class="text-center py-5">
            <i class="fas fa-file-signature" style="font-size: 4rem; color: #ccc;"></i>
            <h4 class="mt-3">No Signed Documents Yet</h4>
            <p class="text-muted">Documents signed using this template will appear here.</p>
        </div>
    @endif
</div>
@endsection






