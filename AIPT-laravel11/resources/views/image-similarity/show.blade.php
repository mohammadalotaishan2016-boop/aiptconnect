<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trademark Similarity Analysis</title>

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
            <h1 class="m-0">Trademark Similarity Analysis</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('image-similarity.index') }}">AI Image Similarity</a></li>
              <li class="breadcrumb-item active">Analysis</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-search-plus mr-2"></i>
                        Similarity Analysis: {{ $trademark->trademark_name }}
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('image-similarity.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left mr-1"></i>
                            Back to Search
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Source Trademark -->
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h5>Source Trademark</h5>
                            <div class="card">
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-3">
                                            @if($trademark->img_paths)
                                                <img src="/public/TradeMarksLogo/images/{{ $trademark->img_paths }}" 
                                                     class="img-fluid" 
                                                     style="max-height: 200px; object-fit: cover;"
                                                     alt="{{ $trademark->trademark_name }}"
                                                     onerror="this.src='/dist/img/default-150x150.png'">
                                            @else
                                                <div class="d-flex align-items-center justify-content-center h-100 bg-light" style="height: 200px;">
                                                    <i class="fas fa-image fa-3x text-muted"></i>
                                                </div>
                                            @endif
                                        </div>
                                        <div class="col-md-9">
                                            <h6>{{ $trademark->trademark_name }}</h6>
                                            <p class="text-muted">
                                                <strong>Client:</strong> {{ $trademark->client->name ?? 'N/A' }}<br>
                                                <strong>Country:</strong> {{ $trademark->country->country_name ?? 'N/A' }}<br>
                                                <strong>Class:</strong> {{ $trademark->class ?? 'N/A' }}<br>
                                                <strong>AIPT Ref:</strong> {{ $trademark->aiptref ?? 'N/A' }}<br>
                                                <strong>Client Ref:</strong> {{ $trademark->clientref ?? 'N/A' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Similarity Results -->
                    <div class="row">
                        <div class="col-md-12">
                            <h5>Similar Images Found</h5>
                            @if($similarityResults->count() > 0)
                                <div class="row">
                                    @foreach($similarityResults as $result)
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="card h-100">
                                            <div class="card-img-top-container" style="height: 200px; overflow: hidden;">
                                                <img src="/public/TradeMarksLogo/images/{{ $result->targetTrademark->img_paths }}" 
                                                     class="card-img-top" 
                                                     style="width: 100%; height: 100%; object-fit: cover;"
                                                     alt="{{ $result->targetTrademark->trademark_name }}"
                                                     onerror="this.src='/dist/img/default-150x150.png'">
                                                <div class="card-img-overlay d-flex justify-content-end align-items-start">
                                                    @php
                                                        $scoreClass = $result->similarity_score >= 0.8 ? 'badge-danger' : 
                                                                     $result->similarity_score >= 0.6 ? 'badge-warning' : 'badge-success';
                                                    @endphp
                                                    <span class="badge {{ $scoreClass }} similarity-badge">
                                                        {{ number_format($result->similarity_score * 100, 1) }}%
                                                    </span>
                                                </div>
                                            </div>
                                            <div class="card-body d-flex flex-column">
                                                <h6 class="card-title text-truncate" title="{{ $result->targetTrademark->trademark_name }}">
                                                    {{ $result->targetTrademark->trademark_name }}
                                                </h6>
                                                <p class="card-text small text-muted">
                                                    <strong>Client:</strong> {{ $result->targetTrademark->client->name ?? 'N/A' }}<br>
                                                    <strong>Country:</strong> {{ $result->targetTrademark->country->country_name ?? 'N/A' }}<br>
                                                    <strong>Class:</strong> {{ $result->targetTrademark->class ?? 'N/A' }}
                                                </p>
                                                <div class="mt-auto">
                                                    <div class="btn-group w-100" role="group">
                                                        <a href="{{ route('trademarkstkts.show', $result->targetTrademark->id) }}" 
                                                           class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-eye mr-1"></i>
                                                            View Details
                                                        </a>
                                                        <button type="button" class="btn btn-sm btn-outline-info review-btn" 
                                                                data-result-id="{{ $result->id }}"
                                                                data-is-review="{{ $result->is_manual_review ? 'true' : 'false' }}">
                                                            <i class="fas fa-{{ $result->is_manual_review ? 'check' : 'flag' }} mr-1"></i>
                                                            {{ $result->is_manual_review ? 'Reviewed' : 'Mark Review' }}
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    No similar images found for this trademark. Try adjusting the similarity threshold or process more images.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" role="dialog" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalLabel">
                    <i class="fas fa-flag mr-2"></i>
                    Mark for Review
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="reviewForm">
                    <input type="hidden" id="reviewResultId" name="result_id">
                    <div class="form-group">
                        <label for="reviewStatus">Review Status</label>
                        <select class="form-control" id="reviewStatus" name="is_manual_review">
                            <option value="0">No Review Needed</option>
                            <option value="1">Needs Manual Review</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="reviewNotes">Review Notes</label>
                        <textarea class="form-control" id="reviewNotes" name="review_notes" rows="3" 
                                  placeholder="Add any notes about this similarity match..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveReview">
                    <i class="fas fa-save mr-1"></i>
                    Save Review
                </button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
.similarity-badge {
    font-size: 0.9rem;
    font-weight: bold;
}

.card-img-top-container {
    position: relative;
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
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Review button click
    $('.review-btn').on('click', function() {
        const resultId = $(this).data('result-id');
        const isReview = $(this).data('is-review') === 'true';
        
        $('#reviewResultId').val(resultId);
        $('#reviewStatus').val(isReview ? '1' : '0');
        $('#reviewNotes').val('');
        
        $('#reviewModal').modal('show');
    });

    // Save review
    $('#saveReview').on('click', function() {
        const resultId = $('#reviewResultId').val();
        const isReview = $('#reviewStatus').val() === '1';
        const notes = $('#reviewNotes').val();
        
        $.ajax({
            url: '/image-similarity/review/' + resultId,
            method: 'POST',
            data: {
                is_manual_review: isReview,
                review_notes: notes,
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                if (response.success) {
                    showAlert('Review status updated successfully', 'success');
                    $('#reviewModal').modal('hide');
                    
                    // Update button state
                    const btn = $(`.review-btn[data-result-id="${resultId}"]`);
                    if (isReview) {
                        btn.html('<i class="fas fa-check mr-1"></i>Reviewed');
                        btn.removeClass('btn-outline-info').addClass('btn-success');
                    } else {
                        btn.html('<i class="fas fa-flag mr-1"></i>Mark Review');
                        btn.removeClass('btn-success').addClass('btn-outline-info');
                    }
                    btn.data('is-review', isReview);
                } else {
                    showAlert('Error: ' + response.message, 'danger');
                }
            },
            error: function(xhr) {
                showAlert('Error updating review status', 'danger');
            }
        });
    });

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
