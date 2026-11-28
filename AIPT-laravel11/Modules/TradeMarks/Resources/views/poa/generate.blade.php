@extends('trademarks::layouts.master')

@section('content')
<style>
    .generate-hero {
        background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(67, 233, 123, 0.3);
    }

    .generate-card {
        background: white;
        border-radius: 15px;
        padding: 2.5rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 2rem;
    }

    .template-info {
        background: linear-gradient(135deg, rgba(67, 233, 123, 0.1), rgba(56, 249, 215, 0.1));
        padding: 1.5rem;
        border-radius: 10px;
        border-left: 4px solid #43e97b;
        margin-bottom: 2rem;
    }

    .variable-section {
        margin-bottom: 2rem;
    }

    .variable-item {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 10px;
        margin-bottom: 1rem;
        border: 2px solid #e0e0e0;
        transition: all 0.3s ease;
    }

    .variable-item:focus-within {
        border-color: #43e97b;
        box-shadow: 0 0 0 0.2rem rgba(67, 233, 123, 0.25);
    }

    .variable-label {
        font-weight: 700;
        color: #333;
        margin-bottom: 0.8rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .variable-code {
        background: #e3f2fd;
        color: #1976d2;
        padding: 0.2rem 0.6rem;
        border-radius: 5px;
        font-family: 'Courier New', monospace;
        font-size: 0.85rem;
        border: 1px solid #2196f3;
    }

    .form-control {
        border: 2px solid #e0e0e0;
        border-radius: 8px;
        padding: 0.75rem;
        font-size: 1rem;
        transition: all 0.3s ease;
    }

    .form-control:focus {
        border-color: #43e97b;
        box-shadow: 0 0 0 0.2rem rgba(67, 233, 123, 0.25);
    }

    .generate-btn {
        background: linear-gradient(135deg, #43e97b, #38f9d7);
        color: white;
        padding: 1rem 3rem;
        border-radius: 25px;
        border: none;
        font-weight: 700;
        font-size: 1.1rem;
        box-shadow: 0 5px 15px rgba(67, 233, 123, 0.3);
        transition: all 0.3s ease;
    }

    .generate-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(67, 233, 123, 0.4);
    }

    .cancel-btn {
        background: #6c757d;
        color: white;
        padding: 1rem 3rem;
        border-radius: 25px;
        border: none;
        font-weight: 700;
        font-size: 1.1rem;
        margin-left: 1rem;
    }

    .help-text {
        font-size: 0.85rem;
        color: #6c757d;
        margin-top: 0.3rem;
    }

    .country-badge {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 0.5rem 1.2rem;
        border-radius: 20px;
        font-weight: 600;
        display: inline-block;
    }

    .section-title {
        color: #43e97b;
        font-weight: 700;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
</style>

<div class="container-fluid">
    <!-- Hero -->
    <div class="generate-hero">
        <h1 class="mb-2">
            <i class="fas fa-edit"></i> Fill POA Details
        </h1>
        <p class="mb-0" style="font-size: 1.05rem; opacity: 0.95;">
            Provide values for the template variables to generate your customized POA document
        </p>
    </div>

    <!-- Template Info -->
    <div class="template-info">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-2">
                    <i class="fas fa-file-contract"></i> {{ $template->template_name }}
                </h5>
                <span class="country-badge">
                    <i class="fas fa-map-marker-alt"></i> {{ $template->country->country_name ?? 'N/A' }}
                </span>
            </div>
            <div class="col-md-6 text-md-right">
                @if($template->description)
                    <p class="mb-0 text-muted">{{ $template->description }}</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Generation Form -->
    <form action="{{ route('poa.generate', $template->id) }}" method="POST">
        @csrf

        <div class="generate-card">
            <h4 class="section-title">
                <i class="fas fa-list-ul"></i>
                Variable Values
                <small class="text-muted" style="font-size: 0.9rem; font-weight: normal;">
                    ({{ count($variables) }} field{{ count($variables) != 1 ? 's' : '' }} required)
                </small>
            </h4>

            @if(count($variables) > 0)
                <div class="variable-section">
                    @foreach($variables as $variable)
                        <div class="variable-item">
                            <label class="variable-label">
                                <i class="fas fa-tag"></i>
                                {{ ucwords(str_replace('_', ' ', $variable)) }}
                                <span class="variable-code">{!! '{' . $variable . '}' !!}</span>
                            </label>
                            <input type="text" 
                                   name="variables[{{ $variable }}]" 
                                   class="form-control @error('variables.'.$variable) is-invalid @enderror"
                                   value="{{ old('variables.'.$variable) }}"
                                   placeholder="Enter {{ str_replace('_', ' ', $variable) }}"
                                   required>
                            <div class="help-text">
                                <i class="fas fa-info-circle"></i>
                                This will replace <code>{!! '{' . $variable . '}' !!}</code> in the template
                            </div>
                            @error('variables.'.$variable)
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endforeach
                </div>
            @else
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    This template has no variables defined. The POA will be generated as-is without any customization.
                </div>
            @endif

            <!-- Action Buttons -->
            <div class="text-center mt-4">
                <button type="submit" class="generate-btn">
                    <i class="fas fa-magic"></i> Generate POA Document
                </button>
                <a href="{{ route('poa.select') }}" class="cancel-btn">
                    <i class="fas fa-arrow-left"></i> Back to Selection
                </a>
            </div>
        </div>
    </form>
</div>

<script>
$(document).ready(function() {
    // Auto-fill date if there's a date variable
    $('input[name="variables[date]"]').val(new Date().toLocaleDateString('en-GB'));
    
    // Form validation
    $('form').on('submit', function(e) {
        let isValid = true;
        
        $('input[required]').each(function() {
            if ($(this).val().trim() === '') {
                isValid = false;
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields');
        }
    });
});
</script>
@endsection






