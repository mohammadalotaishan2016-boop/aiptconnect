@extends('hr::layouts.app')

@section('title', 'My Performance')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-star"></i>
                        My Performance - {{ $employee->first_name }} {{ $employee->last_name }}
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Performance Statistics -->
                    <div class="row mb-4">
                        <div class="col-md-2">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['total_reviews'] }}</h4>
                                    <small>Total Reviews</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['completed_reviews'] }}</h4>
                                    <small>Completed</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-warning text-white">
                                <div class="card-body text-center">
                                    <h4>{{ $stats['pending_reviews'] }}</h4>
                                    <small>Pending</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center">
                                    <h4>{{ round($stats['average_rating'], 1) ?: 'N/A' }}</h4>
                                    <small>Avg Rating</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-secondary text-white">
                                <div class="card-body text-center">
                                    <h4>
                                        @if($stats['last_review_date'])
                                            @if($stats['last_review_date'] instanceof \Carbon\Carbon)
                                                {{ $stats['last_review_date']->format('M Y') }}
                                            @else
                                                {{ \Carbon\Carbon::parse($stats['last_review_date'])->format('M Y') }}
                                            @endif
                                        @else
                                            N/A
                                        @endif
                                    </h4>
                                    <small>Last Review</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="card bg-dark text-white">
                                <div class="card-body text-center">
                                    <h4>
                                        @if($stats['next_review_date'])
                                            @if($stats['next_review_date'] instanceof \Carbon\Carbon)
                                                {{ $stats['next_review_date']->format('M Y') }}
                                            @else
                                                {{ \Carbon\Carbon::parse($stats['next_review_date'])->format('M Y') }}
                                            @endif
                                        @else
                                            N/A
                                        @endif
                                    </h4>
                                    <small>Next Review</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Review Alert -->
                    @if($currentReview)
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <h6 class="alert-heading">
                                <i class="fas fa-exclamation-triangle"></i>
                                Performance Review Pending
                            </h6>
                            <p class="mb-0">
                                You have a performance review due for {{ $currentReview->review_period }}. 
                                Please complete your self-assessment by 
                                @if($currentReview->next_review_date)
                                    @if($currentReview->next_review_date instanceof \Carbon\Carbon)
                                        {{ $currentReview->next_review_date->format('M d, Y') }}
                                    @else
                                        {{ \Carbon\Carbon::parse($currentReview->next_review_date)->format('M d, Y') }}
                                    @endif
                                @else
                                    the specified date
                                @endif.
                            </p>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Recent Performance Reviews -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-history"></i>
                                        Recent Performance Reviews
                                    </h6>
                                </div>
                                <div class="card-body">
                                    @if($recentReviews->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Review Period</th>
                                                        <th>Review Date</th>
                                                        <th>Reviewer</th>
                                                        <th>Overall Rating</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($recentReviews as $review)
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $review->review_period }}</strong>
                                                            </td>
                                                            <td>
                                                                @if($review->review_date)
                                                                    @if($review->review_date instanceof \Carbon\Carbon)
                                                                        {{ $review->review_date->format('M d, Y') }}
                                                                    @else
                                                                        {{ \Carbon\Carbon::parse($review->review_date)->format('M d, Y') }}
                                                                    @endif
                                                                @else
                                                                    <span class="text-muted">N/A</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($review->reviewer)
                                                                    {{ $review->reviewer->first_name }} {{ $review->reviewer->last_name }}
                                                                @else
                                                                    <span class="text-muted">N/A</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($review->overall_rating)
                                                                    <div class="d-flex align-items-center">
                                                                        <span class="badge badge-{{ $review->overall_rating >= 4 ? 'success' : ($review->overall_rating >= 3 ? 'warning' : 'danger') }} mr-2">
                                                                            {{ $review->overall_rating }}/5
                                                                        </span>
                                                                        <div class="stars">
                                                                            @for($i = 1; $i <= 5; $i++)
                                                                                <i class="fas fa-star {{ $i <= $review->overall_rating ? 'text-warning' : 'text-muted' }}"></i>
                                                                            @endfor
                                                                        </div>
                                                                    </div>
                                                                @else
                                                                    <span class="text-muted">Not rated</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <span class="badge badge-success">Completed</span>
                                                            </td>
                                                            <td>
                                                                <a href="{{ route('hr.performances.show', $review) }}" class="btn btn-sm btn-info">
                                                                    <i class="fas fa-eye"></i>
                                                                    View
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="text-center py-3">
                                            <p class="text-muted">No completed performance reviews found.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- All Performance Reviews -->
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-list"></i>
                                        All Performance Reviews
                                    </h6>
                                </div>
                                <div class="card-body">
                                    @if($performances->count() > 0)
                                        <div class="table-responsive">
                                            <table class="table table-striped">
                                                <thead>
                                                    <tr>
                                                        <th>Review Period</th>
                                                        <th>Review Date</th>
                                                        <th>Reviewer</th>
                                                        <th>Overall Rating</th>
                                                        <th>Status</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($performances as $performance)
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $performance->review_period }}</strong>
                                                            </td>
                                                            <td>
                                                                @if($performance->review_date)
                                                                    @if($performance->review_date instanceof \Carbon\Carbon)
                                                                        {{ $performance->review_date->format('M d, Y') }}
                                                                    @else
                                                                        {{ \Carbon\Carbon::parse($performance->review_date)->format('M d, Y') }}
                                                                    @endif
                                                                @else
                                                                    <span class="text-muted">N/A</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($performance->reviewer)
                                                                    {{ $performance->reviewer->first_name }} {{ $performance->reviewer->last_name }}
                                                                @else
                                                                    <span class="text-muted">N/A</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($performance->overall_rating)
                                                                    <div class="d-flex align-items-center">
                                                                        <span class="badge badge-{{ $performance->overall_rating >= 4 ? 'success' : ($performance->overall_rating >= 3 ? 'warning' : 'danger') }} mr-2">
                                                                            {{ $performance->overall_rating }}/5
                                                                        </span>
                                                                        <div class="stars">
                                                                            @for($i = 1; $i <= 5; $i++)
                                                                                <i class="fas fa-star {{ $i <= $performance->overall_rating ? 'text-warning' : 'text-muted' }}"></i>
                                                                            @endfor
                                                                        </div>
                                                                    </div>
                                                                @else
                                                                    <span class="text-muted">Not rated</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <span class="badge badge-{{ $performance->status === 'completed' ? 'success' : ($performance->status === 'pending_employee_review' ? 'warning' : 'info') }}">
                                                                    {{ ucfirst(str_replace('_', ' ', $performance->status)) }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <div class="btn-group" role="group">
                                                                    <a href="{{ route('hr.performances.show', $performance) }}" class="btn btn-sm btn-info">
                                                                        <i class="fas fa-eye"></i>
                                                                        View
                                                                    </a>
                                                                    @if($performance->status === 'pending_employee_review')
                                                                        <a href="{{ route('hr.performances.edit', $performance) }}" class="btn btn-sm btn-warning">
                                                                            <i class="fas fa-edit"></i>
                                                                            Complete
                                                                        </a>
                                                                    @endif
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                        <div class="d-flex justify-content-center mt-3">
                                            {{ $performances->links() }}
                                        </div>
                                    @else
                                        <div class="text-center py-4">
                                            <i class="fas fa-star fa-3x text-muted mb-3"></i>
                                            <h5 class="text-muted">No Performance Reviews Found</h5>
                                            <p class="text-muted">No performance reviews have been conducted yet.</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
/* Ensure all text is black and readable */
.card-body, .table, .table td, .table th, .form-control, .btn, label, span, div, p, h1, h2, h3, h4, h5, h6 {
    color: #000000 !important;
}

/* Table specific styling */
.table {
    color: #000000 !important;
}

.table td, .table th {
    color: #000000 !important;
}

.table-striped tbody tr:nth-of-type(odd) {
    background-color: rgba(0, 0, 0, 0.05);
}

.table-striped tbody tr:nth-of-type(even) {
    background-color: rgba(255, 255, 255, 1);
}

/* Statistics cards */
.card.bg-primary, .card.bg-success, .card.bg-warning, .card.bg-info, .card.bg-secondary, .card.bg-dark {
    color: #ffffff !important;
}

.card.bg-primary h4, .card.bg-success h4, .card.bg-warning h4, .card.bg-info h4, .card.bg-secondary h4, .card.bg-dark h4 {
    color: #ffffff !important;
}

.card.bg-primary small, .card.bg-success small, .card.bg-warning small, .card.bg-info small, .card.bg-secondary small, .card.bg-dark small {
    color: rgba(255, 255, 255, 0.8) !important;
}

/* Button styling */
.btn {
    font-weight: 500;
}

.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
}

/* Status badges */
.badge {
    font-weight: 500;
}

.badge-success {
    background-color: #28a745;
    color: #ffffff;
}

.badge-warning {
    background-color: #ffc107;
    color: #000000;
}

.badge-danger {
    background-color: #dc3545;
    color: #ffffff;
}

.badge-info {
    background-color: #17a2b8;
    color: #ffffff;
}

/* Stars styling */
.stars .fas.fa-star.text-warning {
    color: #ffc107 !important;
}

.stars .fas.fa-star.text-muted {
    color: #6c757d !important;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize any JavaScript functionality here
    console.log('My performance page loaded successfully');
});
</script>
@endpush

