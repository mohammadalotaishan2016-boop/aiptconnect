@extends('trademarks::layouts.master')

@section('content')
<style>
    .show-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }

    .content-card {
        background: white;
        border-radius: 15px;
        padding: 2rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 2rem;
    }

    .meta-section {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 10px;
        margin-bottom: 2rem;
    }

    .meta-item {
        display: flex;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #e0e0e0;
    }

    .meta-item:last-child {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }

    .meta-label {
        font-weight: 600;
        color: #667eea;
        min-width: 150px;
    }

    .meta-value {
        color: #333;
    }

    .country-badge {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 0.5rem 1.2rem;
        border-radius: 20px;
        font-weight: 600;
        display: inline-block;
    }

    .status-badge {
        padding: 0.4rem 1rem;
        border-radius: 15px;
        font-weight: 600;
        display: inline-block;
    }

    .status-active {
        background: #d4edda;
        color: #155724;
    }

    .status-inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .variable-badge {
        background: #e3f2fd;
        color: #1976d2;
        padding: 0.3rem 0.8rem;
        border-radius: 10px;
        font-family: 'Courier New', monospace;
        margin: 0.2rem;
        display: inline-block;
        font-size: 0.9rem;
        border: 1px solid #2196f3;
    }

    .template-content {
        background: #fff;
        padding: 2rem;
        border: 2px solid #e0e0e0;
        border-radius: 10px;
        min-height: 300px;
        line-height: 1.8;
    }

    .action-btn {
        padding: 0.6rem 1.5rem;
        border-radius: 20px;
        border: none;
        font-weight: 600;
        margin: 0.3rem;
        transition: all 0.3s ease;
    }

    .btn-generate {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
    }

    .btn-edit {
        background: linear-gradient(135deg, #f093fb, #f5576c);
        color: white;
    }

    .btn-back {
        background: #6c757d;
        color: white;
    }

    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }

    .section-title {
        color: #667eea;
        font-weight: 700;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
</style>

<div class="container-fluid">
    <!-- Hero -->
    <div class="show-hero">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="mb-2">
                    <i class="fas fa-file-contract"></i> {{ $template->template_name }}
                </h1>
                <p class="mb-0" style="font-size: 1.05rem; opacity: 0.95;">
                    Power of Attorney Template Details
                </p>
            </div>
            <div class="col-md-4 text-md-right">
                <a href="{{ route('poa.generate.form', $template->id) }}" class="action-btn btn-generate">
                    <i class="fas fa-magic"></i> Generate POA
                </a>
                <a href="{{ route('poa.edit', $template->id) }}" class="action-btn btn-edit">
                    <i class="fas fa-edit"></i> Edit
                </a>
            </div>
        </div>
    </div>

    <!-- Metadata Section -->
    <div class="content-card">
        <h4 class="section-title">
            <i class="fas fa-info-circle"></i>
            Template Information
        </h4>

        <div class="meta-section">
            <div class="meta-item">
                <div class="meta-label">
                    <i class="fas fa-map-marker-alt"></i> Country:
                </div>
                <div class="meta-value">
                    <span class="country-badge">{{ $template->country->country_name ?? 'N/A' }}</span>
                </div>
            </div>

            <div class="meta-item">
                <div class="meta-label">
                    <i class="fas fa-toggle-on"></i> Status:
                </div>
                <div class="meta-value">
                    <span class="status-badge {{ $template->is_active ? 'status-active' : 'status-inactive' }}">
                        <i class="fas fa-{{ $template->is_active ? 'check' : 'times' }}-circle"></i>
                        {{ $template->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>

            @if($template->description)
            <div class="meta-item">
                <div class="meta-label">
                    <i class="fas fa-align-left"></i> Description:
                </div>
                <div class="meta-value">
                    {{ $template->description }}
                </div>
            </div>
            @endif

            <div class="meta-item">
                <div class="meta-label">
                    <i class="fas fa-user"></i> Created By:
                </div>
                <div class="meta-value">
                    {{ $template->creator->name ?? 'N/A' }}
                </div>
            </div>

            <div class="meta-item">
                <div class="meta-label">
                    <i class="fas fa-calendar"></i> Created At:
                </div>
                <div class="meta-value">
                    {{ $template->created_at->format('F d, Y h:i A') }}
                </div>
            </div>

            <div class="meta-item">
                <div class="meta-label">
                    <i class="fas fa-clock"></i> Last Updated:
                </div>
                <div class="meta-value">
                    {{ $template->updated_at->format('F d, Y h:i A') }}
                </div>
            </div>
        </div>

        <!-- Variables Section -->
        @if(count($variables) > 0)
        <h5 class="mb-3">
            <i class="fas fa-code"></i> Available Variables ({{ count($variables) }})
        </h5>
        <div class="mb-4">
            @foreach($variables as $variable)
                <span class="variable-badge">{!! '{' . $variable . '}' !!}</span>
            @endforeach
        </div>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            These variables will be replaced with actual values when generating a POA document
        </div>
        @else
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            No variables defined in this template. Consider adding variables like <code>{client_name}</code> for dynamic content.
        </div>
        @endif
    </div>

    <!-- Template Content -->
    <div class="content-card">
        <h4 class="section-title">
            <i class="fas fa-file-alt"></i>
            Template Content
        </h4>

        <div class="template-content">
            {!! $template->template_content !!}
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="text-center mb-4">
        <a href="{{ route('poa.generate.form', $template->id) }}" class="action-btn btn-generate">
            <i class="fas fa-magic"></i> Generate POA from this Template
        </a>
        <a href="{{ route('poa.edit', $template->id) }}" class="action-btn btn-edit">
            <i class="fas fa-edit"></i> Edit Template
        </a>
        <a href="{{ route('poa.index') }}" class="action-btn btn-back">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>
</div>
@endsection






