<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>AI Image Similarity Analysis</title>

  @include('layouts.headerscript')

</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">AI Image Similarity Analysis</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
              <li class="breadcrumb-item active">AI Image Similarity</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
<div class="container-fluid">
    <!-- Image Upload Form -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-upload"></i> Upload Image for Comparison
                    </h3>
                </div>
                <div class="card-body">
                    <!-- Instructions -->
                    <div class="alert alert-info mb-3">
                        <h6><i class="fas fa-lightbulb"></i> How to select images from your Downloads folder:</h6>
                        <ol class="mb-0">
                            <li>Click the "Browse" button below to open the file dialog</li>
                            <li>In the file dialog, navigate to your Downloads folder (usually in the sidebar)</li>
                            <li>Select the image you want to compare</li>
                            <li>You'll see a preview of the selected image</li>
                            <li>Click "Find Similar Images" to start the AI comparison</li>
                        </ol>
                        <div class="mt-2">
                            <strong>Quick Tip:</strong> On Mac, you can press <kbd>Cmd + Shift + O</kbd> in the file dialog to quickly navigate to your Downloads folder.
                        </div>
                    </div>
                    
                    <form id="imageUploadForm" enctype="multipart/form-data">
                        @csrf
                        <div class="row">
                            <div class="col-md-8">
                                <div class="form-group">
                                    <label for="imageFile">Select Image to Compare</label>
                                    <div class="input-group">
                                        <div class="custom-file">
                                            <input type="file" class="custom-file-input" id="imageFile" name="image" accept="image/*" required>
                                            <label class="custom-file-label" for="imageFile">Choose file from Downloads or any folder</label>
                                        </div>
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('imageFile').click()">
                                                <i class="fas fa-folder-open"></i> Browse
                                            </button>
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-search"></i> Find Similar Images
                                            </button>
                                        </div>
                                    </div>
                                    <small class="form-text text-muted">
                                        <i class="fas fa-info-circle"></i> 
                                        You can select images from your Downloads folder or any other location on your computer.
                                        Supported formats: JPEG, PNG, JPG, GIF (Max 10MB)
                                    </small>
                                    
                                    <!-- Image Preview -->
                                    <div id="imagePreview" class="mt-3" style="display: none;">
                                        <h6>Selected Image Preview:</h6>
                                        <img id="previewImg" src="" alt="Preview" class="img-fluid rounded" style="max-height: 200px; border: 2px solid #dee2e6;">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="similarityThreshold">Similarity Threshold</label>
                                    <select class="form-control" id="similarityThreshold" name="threshold">
                                        <option value="0.7">70% (High Similarity)</option>
                                        <option value="0.5" selected>50% (Medium Similarity)</option>
                                        <option value="0.3">30% (Low Similarity)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Comparison Results -->
    <div class="row mb-4" id="comparisonResults" style="display: none;">
        <div class="col-12">
            <div class="card card-success">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-chart-line"></i> Comparison Results
                    </h3>
                </div>
                <div class="card-body" id="comparisonResultsBody">
                    <!-- Results will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Existing Trademarks -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-search-plus mr-2"></i>
                        AI Image Similarity Analysis
                    </h3>
                    <div class="card-tools">
                        <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#batchProcessModal">
                            <i class="fas fa-cogs mr-1"></i>
                            Batch Process All Images
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Search and Filter Section -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <input type="text" class="form-control" id="searchInput" placeholder="Search trademarks...">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" id="thresholdSelect">
                                <option value="0.5">Similarity ≥ 50%</option>
                                <option value="0.6">Similarity ≥ 60%</option>
                                <option value="0.7" selected>Similarity ≥ 70%</option>
                                <option value="0.8">Similarity ≥ 80%</option>
                                <option value="0.9">Similarity ≥ 90%</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-control" id="limitSelect">
                                <option value="5">Show 5 results</option>
                                <option value="10" selected>Show 10 results</option>
                                <option value="20">Show 20 results</option>
                                <option value="50">Show 50 results</option>
                            </select>
                        </div>
                    </div>

                    <!-- Trademarks Grid -->
                    <div class="row" id="trademarksGrid">
                        @foreach($trademarks as $trademark)
                        <div class="col-md-4 col-lg-3 mb-4 trademark-card" data-trademark-id="{{ $trademark->id }}" data-name="{{ strtolower($trademark->trademark_name) }}">
                            <div class="card h-100">
                                <div class="card-img-top-container" style="height: 200px; overflow: hidden; position: relative;">
                                    @if($trademark->img_paths)
                                        <img src="/public/TradeMarksLogo/images/{{ $trademark->img_paths }}" 
                                             class="card-img-top" 
                                             style="width: 100%; height: 100%; object-fit: cover;"
                                             alt="{{ $trademark->trademark_name }}"
                                             onerror="this.src='/dist/img/default-150x150.png'">
                                    @else
                                        <div class="d-flex align-items-center justify-content-center h-100 bg-light">
                                            <i class="fas fa-image fa-3x text-muted"></i>
                                        </div>
                                    @endif
                                    <div class="card-img-overlay d-flex justify-content-end align-items-start">
                                        <span class="badge badge-info">
                                            <i class="fas fa-robot mr-1"></i>
                                            AI Ready
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body d-flex flex-column">
                                    <h6 class="card-title text-truncate" title="{{ $trademark->trademark_name }}">
                                        {{ $trademark->trademark_name }}
                                    </h6>
                                    <p class="card-text small text-muted">
                                        <strong>Client:</strong> {{ $trademark->client->name ?? 'N/A' }}<br>
                                        <strong>Country:</strong> {{ $trademark->country->country_name ?? 'N/A' }}<br>
                                        <strong>Class:</strong> {{ $trademark->class ?? 'N/A' }}
                                    </p>
                                    <div class="mt-auto">
                                        <div class="btn-group w-100" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary find-similar-btn" 
                                                    data-trademark-id="{{ $trademark->id }}">
                                                <i class="fas fa-search mr-1"></i>
                                                Find Similar
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-info analyze-btn" 
                                                    data-trademark-id="{{ $trademark->id }}">
                                                <i class="fas fa-brain mr-1"></i>
                                                Analyze
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center">
                        {{ $trademarks->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Similarity Results Modal -->
<div class="modal fade" id="similarityModal" tabindex="-1" role="dialog" aria-labelledby="similarityModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="similarityModalLabel">
                    <i class="fas fa-search-plus mr-2"></i>
                    Similar Images Found
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="similarityResults">
                    <!-- Results will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Image Analysis Modal -->
<div class="modal fade" id="analysisModal" tabindex="-1" role="dialog" aria-labelledby="analysisModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="analysisModalLabel">
                    <i class="fas fa-brain mr-2"></i>
                    Image Analysis
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div id="analysisResults">
                    <!-- Analysis will be loaded here -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Batch Process Modal -->
<div class="modal fade" id="batchProcessModal" tabindex="-1" role="dialog" aria-labelledby="batchProcessModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="batchProcessModalLabel">
                    <i class="fas fa-cogs mr-2"></i>
                    Batch Process Images
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>This will process all trademark images that haven't been analyzed yet. This may take several minutes.</p>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>Note:</strong> This process uses AI to analyze images and may consume API credits.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="startBatchProcess">
                    <i class="fas fa-play mr-1"></i>
                    Start Processing
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Loading Overlay -->
<div id="loadingOverlay" class="loading-overlay" style="display: none;">
    <div class="loading-spinner">
        <div class="spinner-border text-primary" role="status">
            <span class="sr-only">Loading...</span>
        </div>
        <p class="mt-2">Processing image with AI...</p>
    </div>
</div>

@push('styles')
<style>
.trademark-card {
    transition: transform 0.2s ease-in-out;
}

.trademark-card:hover {
    transform: translateY(-2px);
}

.card-img-top-container {
    position: relative;
}

.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
}

.loading-spinner {
    text-align: center;
    color: white;
}

.similarity-item {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    padding: 1rem;
    margin-bottom: 1rem;
}

.similarity-score {
    font-size: 1.2rem;
    font-weight: bold;
}

.similarity-score.high {
    color: #dc3545;
}

.similarity-score.medium {
    color: #ffc107;
}

.similarity-score.low {
    color: #28a745;
}

.analysis-feature {
    background-color: #f8f9fa;
    border-radius: 0.25rem;
    padding: 0.5rem;
    margin-bottom: 0.5rem;
}

.feature-label {
    font-weight: bold;
    color: #495057;
}

.feature-value {
    color: #6c757d;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Search functionality
    $('#searchInput').on('keyup', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('.trademark-card').each(function() {
            const trademarkName = $(this).data('name');
            if (trademarkName.includes(searchTerm)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Image upload form functionality
    $('#imageUploadForm').on('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const threshold = parseFloat($('#similarityThreshold').val());
        
        showLoading();
        
        $.ajax({
            url: '/image-similarity/compare-uploaded-image',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                hideLoading();
                displayComparisonResults(response, threshold);
            },
            error: function(xhr) {
                hideLoading();
                showAlert('Error comparing image: ' + (xhr.responseJSON?.message || 'Unknown error'), 'error');
            }
        });
    });

    // File input label update and image preview
    $('#imageFile').on('change', function() {
        const file = this.files[0];
        const fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').text(fileName || 'Choose file');
        
        // Show image preview
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#previewImg').attr('src', e.target.result);
                $('#imagePreview').show();
            };
            reader.readAsDataURL(file);
        } else {
            $('#imagePreview').hide();
        }
    });

    // Find similar images
    $('.find-similar-btn').on('click', function() {
        const trademarkId = $(this).data('trademark-id');
        const threshold = parseFloat($('#thresholdSelect').val());
        const limit = parseInt($('#limitSelect').val());
        
        showLoading();
        
        $.ajax({
            url: '/image-similarity/find-similar',
            method: 'POST',
            data: {
                trademark_id: trademarkId,
                threshold: threshold,
                limit: limit,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    displaySimilarityResults(response.similarities);
                    $('#similarityModal').modal('show');
                } else {
                    showAlert('Error: ' + response.message, 'danger');
                }
            },
            error: function(xhr) {
                hideLoading();
                showAlert('Error finding similar images', 'danger');
            }
        });
    });

    // Analyze image
    $('.analyze-btn').on('click', function() {
        const trademarkId = $(this).data('trademark-id');
        
        showLoading();
        
        $.ajax({
            url: '/image-similarity/analysis/' + trademarkId,
            method: 'GET',
            success: function(response) {
                hideLoading();
                if (response.success) {
                    displayAnalysisResults(response.analysis);
                    $('#analysisModal').modal('show');
                } else {
                    showAlert('Error: ' + response.message, 'danger');
                }
            },
            error: function(xhr) {
                hideLoading();
                showAlert('Error analyzing image', 'danger');
            }
        });
    });

    // Batch process
    $('#startBatchProcess').on('click', function() {
        showLoading();
        
        $.ajax({
            url: '/image-similarity/batch-process',
            method: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showAlert(response.message, 'success');
                    $('#batchProcessModal').modal('hide');
                } else {
                    showAlert('Error: ' + response.message, 'danger');
                }
            },
            error: function(xhr) {
                hideLoading();
                showAlert('Error in batch processing', 'danger');
            }
        });
    });

    function displaySimilarityResults(similarities) {
        let html = '';
        
        if (similarities.length === 0) {
            html = '<div class="alert alert-info">No similar images found with the current threshold.</div>';
        } else {
            similarities.forEach(function(similarity) {
                const scoreClass = similarity.similarity_score >= 0.8 ? 'high' : 
                                 similarity.similarity_score >= 0.6 ? 'medium' : 'low';
                
                html += `
                    <div class="similarity-item">
                        <div class="row">
                            <div class="col-md-3">
                                <img src="/public/TradeMarksLogo/images/${similarity.image_path}" 
                                     class="img-fluid" 
                                     style="max-height: 150px; object-fit: cover;"
                                     onerror="this.src='/dist/img/default-150x150.png'">
                            </div>
                            <div class="col-md-9">
                                <h6>${similarity.trademark.trademark_name}</h6>
                                <p class="text-muted small">
                                    <strong>Client:</strong> ${similarity.trademark.client?.name || 'N/A'}<br>
                                    <strong>Country:</strong> ${similarity.trademark.country?.country_name || 'N/A'}<br>
                                    <strong>Class:</strong> ${similarity.trademark.class || 'N/A'}
                                </p>
                                <div class="similarity-score ${scoreClass}">
                                    Similarity: ${(similarity.similarity_score * 100).toFixed(1)}%
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
        }
        
        $('#similarityResults').html(html);
    }

    function displayAnalysisResults(analysis) {
        let html = `
            <div class="row">
                <div class="col-md-4">
                    <img src="/public/TradeMarksLogo/images/${analysis.image_path}" 
                         class="img-fluid" 
                         style="max-height: 300px; object-fit: cover;"
                         onerror="this.src='/dist/img/default-150x150.png'">
                </div>
                <div class="col-md-8">
                    <h6>Analysis Details</h6>
                    <div class="analysis-feature">
                        <div class="feature-label">Embedding Length:</div>
                        <div class="feature-value">${analysis.embedding_length} dimensions</div>
                    </div>
                    <div class="analysis-feature">
                        <div class="feature-label">Similarity Threshold:</div>
                        <div class="feature-value">${(analysis.similarity_threshold * 100).toFixed(1)}%</div>
                    </div>
                    <div class="analysis-feature">
                        <div class="feature-label">Processed:</div>
                        <div class="feature-value">${new Date(analysis.created_at).toLocaleString()}</div>
                    </div>
                </div>
            </div>
        `;
        
        if (analysis.features) {
            html += '<hr><h6>Extracted Features</h6>';
            
            if (analysis.features.basic) {
                html += '<h6 class="mt-3">Basic Features</h6>';
                Object.entries(analysis.features.basic).forEach(([key, value]) => {
                    html += `
                        <div class="analysis-feature">
                            <div class="feature-label">${key.replace('_', ' ').toUpperCase()}:</div>
                            <div class="feature-value">${value}</div>
                        </div>
                    `;
                });
            }
            
            if (analysis.features.labels && analysis.features.labels.length > 0) {
                html += '<h6 class="mt-3">Detected Labels</h6>';
                analysis.features.labels.forEach(label => {
                    html += `
                        <div class="analysis-feature">
                            <div class="feature-label">${label.description}:</div>
                            <div class="feature-value">${(label.score * 100).toFixed(1)}% confidence</div>
                        </div>
                    `;
                });
            }
        }
        
        $('#analysisResults').html(html);
    }

    function showLoading() {
        $('#loadingOverlay').show();
    }

    function hideLoading() {
        $('#loadingOverlay').hide();
    }

    function showAlert(message, type) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        `;
        $('body').prepend(alertHtml);
        
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }

    // Display comparison results
    function displayComparisonResults(response, threshold) {
        const resultsContainer = $('#comparisonResultsBody');
        const resultsCard = $('#comparisonResults');
        
        if (!response.similarities || response.similarities.length === 0) {
            resultsContainer.html(`
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    No similar images found above the ${(threshold * 100).toFixed(0)}% threshold.
                </div>
            `);
        } else {
            let html = `
                <div class="row">
                    <div class="col-md-4">
                        <h6>Uploaded Image</h6>
                        <img src="${response.uploaded_image_url}" class="img-fluid rounded" style="max-height: 200px;">
                    </div>
                    <div class="col-md-8">
                        <h6>Similar Images Found (${response.similarities.length})</h6>
                        <div class="row">
            `;
            
            response.similarities.forEach(similarity => {
                const percentage = (similarity.similarity_score * 100).toFixed(1);
                const badgeClass = similarity.similarity_score >= 0.7 ? 'badge-success' : 
                                 similarity.similarity_score >= 0.5 ? 'badge-warning' : 'badge-info';
                
                html += `
                    <div class="col-md-6 mb-3">
                        <div class="card">
                            <div class="card-body p-2">
                                <div class="row">
                                    <div class="col-4">
                                        <img src="${similarity.trademark.image_url}" class="img-fluid rounded" style="max-height: 80px;">
                                    </div>
                                    <div class="col-8">
                                        <h6 class="mb-1">${similarity.trademark.trademark_name || 'Unnamed'}</h6>
                                        <p class="mb-1 text-muted small">${similarity.trademark.client?.name || 'No Client'}</p>
                                        <span class="badge ${badgeClass}">${percentage}% Similar</span>
                                        <br>
                                        <a href="/image-similarity/show/${similarity.trademark.id}" class="btn btn-sm btn-outline-primary mt-1">
                                            <i class="fas fa-eye"></i> View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            html += `
                        </div>
                    </div>
                </div>
            `;
            
            resultsContainer.html(html);
        }
        
        resultsCard.show();
        $('html, body').animate({
            scrollTop: resultsCard.offset().top - 100
        }, 500);
    }
});
</script>
@endpush

    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

</body>
</html>
