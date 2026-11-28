@extends('patent::layouts.master')

@section('title', __('Import Patent Applications'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .import-container {
        max-width: 900px;
        margin: 0 auto;
    }
    
    .import-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
        border-radius: 15px 15px 0 0;
        text-align: center;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .import-header h2 {
        margin: 0;
        font-weight: 600;
        font-size: 2rem;
    }
    
    .import-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
    }
    
    .import-card {
        border: none;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        overflow: hidden;
    }
    
    .import-body {
        padding: 2.5rem;
        background: white;
    }
    
    .step-card {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        border: none;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .step-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
    }
    
    .step-number {
        width: 50px;
        height: 50px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: bold;
        margin-right: 1rem;
        flex-shrink: 0;
    }
    
    .step-content h5 {
        margin: 0 0 0.5rem 0;
        color: #2d3748;
        font-weight: 600;
    }
    
    .step-content p {
        margin: 0;
        color: #4a5568;
        font-size: 0.95rem;
    }
    
    .upload-area {
        border: 3px dashed #cbd5e0;
        border-radius: 12px;
        padding: 3rem 2rem;
        text-align: center;
        background: #f7fafc;
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
    }
    
    .upload-area:hover {
        border-color: #667eea;
        background: #edf2f7;
    }
    
    .upload-area.dragover {
        border-color: #667eea;
        background: #e6fffa;
    }
    
    .upload-icon {
        font-size: 4rem;
        color: #667eea;
        margin-bottom: 1rem;
    }
    
    .file-input {
        position: absolute;
        opacity: 0;
        width: 100%;
        height: 100%;
        cursor: pointer;
        top: 0;
        left: 0;
    }
    
    .file-info {
        margin-top: 1rem;
        padding: 1rem;
        background: #e6fffa;
        border-radius: 8px;
        display: none;
    }
    
    .file-info.show {
        display: block;
    }
    
    .file-info-icon {
        color: #667eea;
        margin-right: 0.5rem;
    }
    
    .country-select-wrapper {
        position: relative;
    }
    
    .country-select-wrapper::before {
        content: "🌍";
        position: absolute;
        left: 15px;
        top: 50%;
        transform: translateY(-50%);
        z-index: 10;
        font-size: 1.2rem;
    }
    
    .select2-container {
        width: 100% !important;
    }
    
    .select2-selection {
        height: 45px !important;
        border: 2px solid #e2e8f0 !important;
        border-radius: 8px !important;
        padding-left: 40px !important;
    }
    
    .select2-selection__rendered {
        line-height: 43px !important;
        padding-left: 25px !important;
    }
    
    .select2-selection__arrow {
        height: 43px !important;
    }
    
    .btn-import {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        padding: 1rem 2.5rem;
        font-size: 1.1rem;
        font-weight: 600;
        border-radius: 10px;
        color: white;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
    }
    
    .btn-import:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        color: white;
    }
    
    .btn-import:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }
    
    .btn-download-template {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        color: white;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-download-template:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(17, 153, 142, 0.4);
        color: white;
    }
    
    .info-box {
        background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%);
        border-left: 4px solid #f39c12;
        padding: 1.25rem;
        border-radius: 8px;
        margin-bottom: 1.5rem;
    }
    
    .info-box h6 {
        margin: 0 0 0.5rem 0;
        color: #856404;
        font-weight: 600;
    }
    
    .info-box ul {
        margin: 0;
        padding-left: 1.5rem;
        color: #856404;
    }
    
    .info-box li {
        margin-bottom: 0.25rem;
    }
    
    .alert-custom {
        border-radius: 10px;
        border: none;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
    }
    
    .progress-wrapper {
        display: none;
        margin-top: 1.5rem;
    }
    
    .progress-wrapper.show {
        display: block;
    }
    
    .progress {
        height: 25px;
        border-radius: 12px;
        background: #e2e8f0;
        overflow: hidden;
    }
    
    .progress-bar {
        background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
        transition: width 0.3s ease;
    }
    
    .back-link {
        color: #667eea;
        text-decoration: none;
        font-weight: 500;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
    }
    
    .back-link:hover {
        color: #764ba2;
        transform: translateX(-5px);
    }
    
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.5;
        }
    }
    
    .uploading {
        animation: pulse 1.5s ease-in-out infinite;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="import-container">
        <!-- Back Link -->
        <a href="{{ route('patent.applications.index') }}" class="back-link">
            <i class="fas fa-arrow-left"></i>
            {{ __('Back to Applications') }}
        </a>

        <!-- Header -->
        <div class="import-header">
            <h2><i class="fas fa-file-import me-2"></i>{{ __('Import Patent Applications') }}</h2>
            <p>{{ __('Upload your Excel file to bulk import patent data') }}</p>
        </div>

        <!-- Main Card -->
        <div class="card import-card">
            <div class="import-body">
                <!-- Success/Error Messages -->
                @if(session('success'))
                    <div class="alert alert-success alert-custom alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i>
                        <strong>Success!</strong> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-custom alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Error!</strong> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                <!-- Steps Guide -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="step-card">
                            <div class="d-flex align-items-start">
                                <div class="step-number">1</div>
                                <div class="step-content">
                                    <h5>{{ __('Download Template') }}</h5>
                                    <p>{{ __('Get the Excel template with the correct format') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card">
                            <div class="d-flex align-items-start">
                                <div class="step-number">2</div>
                                <div class="step-content">
                                    <h5>{{ __('Fill Your Data') }}</h5>
                                    <p>{{ __('Enter your patent data following the template structure') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="step-card">
                            <div class="d-flex align-items-start">
                                <div class="step-number">3</div>
                                <div class="step-content">
                                    <h5>{{ __('Upload & Import') }}</h5>
                                    <p>{{ __('Select your file, choose country, and import') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Info Box -->
                <div class="info-box">
                    <h6><i class="fas fa-info-circle me-2"></i>Important Notes:</h6>
                    <ul>
                        <li>Required columns: <strong>{{ __('PCT No') }}</strong> (Column H), <strong>{{ __('Filing No') }}</strong> (Column K), <strong>{{ __('Status') }}</strong> (Column Q)</li>
                        <li>{{ __('Use the downloaded template to ensure correct format') }}</li>
                        <li>{{ __('All imported records will be assigned to the selected country') }}</li>
                        <li>{{ __('If PCT number exists, country details will be added to existing application') }}</li>
                    </ul>
                </div>

                <!-- Import Form -->
                <form action="{{ route('patent.import.store') }}" method="POST" enctype="multipart/form-data" id="importForm">
                    @csrf

                    <!-- Download Template -->
                    <div class="mb-4 text-center">
                        <a href="{{ route('patent.downloadTemplate') }}" class="btn btn-download-template" download>
                            <i class="fas fa-download me-2"></i>
                            {{ __('Download Excel Template') }}
                        </a>
                    </div>

                    <!-- File Upload Area -->
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-3">
                            <i class="fas fa-file-excel me-2 text-success"></i>
                            {{ __('Select Excel File') }}
                        </label>
                        <div class="upload-area" id="uploadArea">
                            <input type="file" name="file" id="fileInput" class="file-input" accept=".xls,.xlsx,.csv" required>
                            <div class="upload-icon">
                                <i class="fas fa-cloud-upload-alt"></i>
                            </div>
                            <h5 class="mb-2">{{ __('Drag & Drop or Click to Upload') }}</h5>
                            <p class="text-muted mb-0">Supported formats: .xlsx, .xls, .csv (Max: 10MB)</p>
                        </div>
                        <div class="file-info" id="fileInfo">
                            <i class="fas fa-file-excel file-info-icon"></i>
                            <span id="fileName"></span>
                            <span class="text-muted ms-2" id="fileSize"></span>
                        </div>
                    </div>

                    <!-- Country Selection -->
                    <div class="mb-4">
                        <label class="form-label fw-bold mb-3">
                            <i class="fas fa-globe me-2 text-primary"></i>
                            {{ __('Select Country') }}
                        </label>
                        <div class="country-select-wrapper">
                            <select name="country_id" id="countrySelect" class="form-select" required>
                                <option value="">{{ __('-- Select Country --') }}</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            <i class="fas fa-info-circle me-1"></i>
                            {{ __('This country will be applied to all imported records') }}
                        </small>
                    </div>

                    <!-- Progress Bar -->
                    <div class="progress-wrapper" id="progressWrapper">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Uploading...</span>
                            <span class="text-muted" id="progressPercent">0%</span>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" style="width: 0%" id="progressBar"></div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-import btn-lg" id="submitBtn">
                            <i class="fas fa-upload me-2"></i>
                            {{ __('Upload & Import Applications') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
$(document).ready(function() {
    // Initialize Select2
    $('#countrySelect').select2({
        placeholder: '-- Select Country --',
        allowClear: true,
        theme: 'bootstrap-5'
    });

    // File input change handler
    $('#fileInput').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const fileName = file.name;
            const fileSize = (file.size / 1024 / 1024).toFixed(2) + ' MB';
            
            $('#fileName').text(fileName);
            $('#fileSize').text('(' + fileSize + ')');
            $('#fileInfo').addClass('show');
            $('#uploadArea').addClass('border-success');
        }
    });

    // Drag and drop handlers
    const uploadArea = document.getElementById('uploadArea');
    const fileInput = document.getElementById('fileInput');

    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadArea.classList.add('dragover');
    });

    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
    });

    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadArea.classList.remove('dragover');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            const file = files[0];
            const fileName = file.name;
            const fileSize = (file.size / 1024 / 1024).toFixed(2) + ' MB';
            
            $('#fileName').text(fileName);
            $('#fileSize').text('(' + fileSize + ')');
            $('#fileInfo').addClass('show');
            $('#uploadArea').addClass('border-success');
        }
    });

    // Form submission handler
    $('#importForm').on('submit', function(e) {
        const fileInput = $('#fileInput')[0];
        const countrySelect = $('#countrySelect').val();

        // Validation
        if (!fileInput.files.length) {
            e.preventDefault();
            alert('Please select an Excel file to upload.');
            return false;
        }

        if (!countrySelect) {
            e.preventDefault();
            alert('Please select a country.');
            $('#countrySelect').focus();
            return false;
        }

        // Show progress and disable button
        $('#progressWrapper').addClass('show');
        $('#submitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-2"></i>Uploading...');
        
        // Simulate progress (since we can't track actual upload progress easily)
        let progress = 0;
        const progressInterval = setInterval(function() {
            progress += 10;
            if (progress <= 90) {
                $('#progressBar').css('width', progress + '%');
                $('#progressPercent').text(progress + '%');
            }
        }, 200);

        // Clear interval after form submits (this is just visual feedback)
        setTimeout(function() {
            clearInterval(progressInterval);
        }, 5000);
    });

    // Click on upload area to trigger file input
    uploadArea.addEventListener('click', function(e) {
        if (e.target !== fileInput) {
            fileInput.click();
        }
    });
});
</script>
@endpush


