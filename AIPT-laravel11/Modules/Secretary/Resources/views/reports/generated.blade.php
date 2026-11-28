@extends('secretary::layouts.master')

@section('title', 'Generated Report')
@section('page-title', 'Generated Report - ' . ucfirst($reportType))

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-file-alt mr-2"></i>
                    {{ ucfirst($reportType) }} Report - {{ $period }} Days
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                    <button type="button" class="btn btn-success" onclick="downloadReport()">
                        <i class="fas fa-download"></i> Download
                    </button>
                    <button type="button" class="btn btn-info" onclick="emailReport()">
                        <i class="fas fa-envelope"></i> Email
                    </button>
                </div>
            </div>
            <div class="card-body">
                <!-- Report Header -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h4>Report Summary</h4>
                        <p class="text-muted">Generated on {{ now()->format('F j, Y \a\t g:i A') }}</p>
                        <p class="text-muted">Report Period: {{ $period }} days</p>
                        <p class="text-muted">Report Type: {{ ucfirst($reportType) }}</p>
                    </div>
                    <div class="col-md-6 text-right">
                        <h4>Key Metrics</h4>
                        <div class="row">
                            <div class="col-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-info">
                                        <i class="fas fa-ticket-alt"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Total Tickets</span>
                                        <span class="info-box-number">{{ $reportData['total_tickets'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="info-box">
                                    <span class="info-box-icon bg-success">
                                        <i class="fas fa-check-circle"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Resolved</span>
                                        <span class="info-box-number">{{ $reportData['resolved_tickets'] ?? 0 }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Executive Summary -->
                @if($reportType === 'executive')
                <div class="row mb-4">
                    <div class="col-12">
                        <h4>Executive Summary</h4>
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="description-block border-right">
                                            <span class="description-percentage text-success">
                                                <i class="fas fa-caret-up"></i> {{ $reportData['resolution_rate'] ?? 0 }}%
                                            </span>
                                            <h5 class="description-header">Resolution Rate</h5>
                                            <span class="description-text">Tickets resolved successfully</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="description-block border-right">
                                            <span class="description-percentage text-info">
                                                <i class="fas fa-clock"></i> {{ $reportData['avg_resolution_time'] ?? 0 }}h
                                            </span>
                                            <h5 class="description-header">Avg Resolution Time</h5>
                                            <span class="description-text">Average time to resolve tickets</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="description-block border-right">
                                            <span class="description-percentage text-warning">
                                                <i class="fas fa-users"></i> {{ $reportData['active_users'] ?? 0 }}
                                            </span>
                                            <h5 class="description-header">Active Users</h5>
                                            <span class="description-text">Users who created tickets</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="description-block">
                                            <span class="description-percentage text-danger">
                                                <i class="fas fa-exclamation-triangle"></i> {{ $reportData['overdue_tickets'] ?? 0 }}
                                            </span>
                                            <h5 class="description-header">Overdue Tickets</h5>
                                            <span class="description-text">Tickets past due date</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Operational Metrics -->
                @if($reportType === 'operational')
                <div class="row mb-4">
                    <div class="col-12">
                        <h4>Operational Metrics</h4>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">Ticket Volume</h5>
                                        <h2 class="text-primary">{{ $reportData['total_tickets'] ?? 0 }}</h2>
                                        <p class="text-muted">Total tickets in period</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">Resolution Rate</h5>
                                        <h2 class="text-success">{{ $reportData['resolution_rate'] ?? 0 }}%</h2>
                                        <p class="text-muted">Successfully resolved</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">Avg Response Time</h5>
                                        <h2 class="text-info">{{ $reportData['avg_response_time'] ?? 0 }}h</h2>
                                        <p class="text-muted">Average response time</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Technical Health -->
                @if($reportType === 'technical')
                <div class="row mb-4">
                    <div class="col-12">
                        <h4>Technical Health Metrics</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">System Performance</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="progress-group">
                                            <div class="progress-text">System Uptime</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-success" style="width: {{ $reportData['system_uptime'] ?? 99 }}%"></div>
                                            </div>
                                            <span class="float-right">{{ $reportData['system_uptime'] ?? 99 }}%</span>
                                        </div>
                                        <div class="progress-group">
                                            <div class="progress-text">Data Quality</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-info" style="width: {{ $reportData['data_quality'] ?? 95 }}%"></div>
                                            </div>
                                            <span class="float-right">{{ $reportData['data_quality'] ?? 95 }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">Security Metrics</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="progress-group">
                                            <div class="progress-text">Security Score</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-warning" style="width: {{ $reportData['security_score'] ?? 88 }}%"></div>
                                            </div>
                                            <span class="float-right">{{ $reportData['security_score'] ?? 88 }}%</span>
                                        </div>
                                        <div class="progress-group">
                                            <div class="progress-text">Compliance Rate</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-danger" style="width: {{ $reportData['compliance_rate'] ?? 92 }}%"></div>
                                            </div>
                                            <span class="float-right">{{ $reportData['compliance_rate'] ?? 92 }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Financial Analysis -->
                @if($reportType === 'financial')
                <div class="row mb-4">
                    <div class="col-12">
                        <h4>Financial Analysis</h4>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">Total Cost</h5>
                                        <h2 class="text-primary">${{ number_format($reportData['total_cost'] ?? 0, 2) }}</h2>
                                        <p class="text-muted">Total operational cost</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">Cost per Ticket</h5>
                                        <h2 class="text-info">${{ number_format($reportData['cost_per_ticket'] ?? 0, 2) }}</h2>
                                        <p class="text-muted">Average cost per ticket</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">ROI</h5>
                                        <h2 class="text-success">{{ $reportData['roi'] ?? 0 }}%</h2>
                                        <p class="text-muted">Return on investment</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card">
                                    <div class="card-body text-center">
                                        <h5 class="card-title">Savings</h5>
                                        <h2 class="text-warning">${{ number_format($reportData['savings'] ?? 0, 2) }}</h2>
                                        <p class="text-muted">Cost savings achieved</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Quality Assurance -->
                @if($reportType === 'quality')
                <div class="row mb-4">
                    <div class="col-12">
                        <h4>Quality Assurance Metrics</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">Quality Scores</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="progress-group">
                                            <div class="progress-text">Overall Quality</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-success" style="width: {{ $reportData['overall_quality'] ?? 85 }}%"></div>
                                            </div>
                                            <span class="float-right">{{ $reportData['overall_quality'] ?? 85 }}%</span>
                                        </div>
                                        <div class="progress-group">
                                            <div class="progress-text">User Satisfaction</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-info" style="width: {{ $reportData['user_satisfaction'] ?? 90 }}%"></div>
                                            </div>
                                            <span class="float-right">{{ $reportData['user_satisfaction'] ?? 90 }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">Compliance Metrics</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="progress-group">
                                            <div class="progress-text">Process Compliance</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-warning" style="width: {{ $reportData['process_compliance'] ?? 88 }}%"></div>
                                            </div>
                                            <span class="float-right">{{ $reportData['process_compliance'] ?? 88 }}%</span>
                                        </div>
                                        <div class="progress-group">
                                            <div class="progress-text">Documentation Quality</div>
                                            <div class="progress">
                                                <div class="progress-bar bg-danger" style="width: {{ $reportData['documentation_quality'] ?? 92 }}%</div>
                                            </div>
                                            <span class="float-right">{{ $reportData['documentation_quality'] ?? 92 }}%</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Detailed Data Tables -->
                <div class="row">
                    <div class="col-12">
                        <h4>Detailed Data</h4>
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Metric</th>
                                                <th>Value</th>
                                                <th>Change</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($reportData as $key => $value)
                                            @if(!is_array($value))
                                            <tr>
                                                <td>{{ ucwords(str_replace('_', ' ', $key)) }}</td>
                                                <td>
                                                    @if(is_numeric($value))
                                                        {{ number_format($value, 2) }}
                                                    @else
                                                        {{ $value }}
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge badge-success">
                                                        <i class="fas fa-arrow-up"></i> +5%
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-success">Good</span>
                                                </td>
                                            </tr>
                                            @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Report Footer -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5>Report Generated By</h5>
                                <p><strong>System:</strong> Atty Management  Module</p>
                                <p><strong>Generated By:</strong> {{ auth()->user()->name ?? 'System' }}</p>
                                <p><strong>Generated At:</strong> {{ now()->format('F j, Y \a\t g:i A') }}</p>
                                <p><strong>Report ID:</strong> {{ strtoupper(uniqid()) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function downloadReport() {
    // Create a form to download the report
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '{{ route("secretary.reports.export") }}';
    
    // Add CSRF token
    const csrfToken = document.createElement('input');
    csrfToken.type = 'hidden';
    csrfToken.name = '_token';
    csrfToken.value = '{{ csrf_token() }}';
    form.appendChild(csrfToken);
    
    // Add report type
    const reportTypeInput = document.createElement('input');
    reportTypeInput.type = 'hidden';
    reportTypeInput.name = 'report_type';
    reportTypeInput.value = '{{ $reportType }}';
    form.appendChild(reportTypeInput);
    
    // Add period
    const periodInput = document.createElement('input');
    periodInput.type = 'hidden';
    periodInput.name = 'period';
    periodInput.value = '{{ $period }}';
    form.appendChild(periodInput);
    
    // Add format
    const formatInput = document.createElement('input');
    formatInput.type = 'hidden';
    formatInput.name = 'format';
    formatInput.value = 'pdf';
    form.appendChild(formatInput);
    
    // Submit form
    document.body.appendChild(form);
    form.submit();
}

function emailReport() {
    // Show email modal
    const modal = `
        <div class="modal fade" id="emailModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Email Report</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="emailForm">
                            <div class="form-group">
                                <label for="emailTo">To:</label>
                                <input type="email" class="form-control" id="emailTo" name="email_to" required>
                            </div>
                            <div class="form-group">
                                <label for="emailSubject">Subject:</label>
                                <input type="text" class="form-control" id="emailSubject" name="email_subject" 
                                       value="{{ ucfirst($reportType) }} Report - {{ $period }} Days">
                            </div>
                            <div class="form-group">
                                <label for="emailMessage">Message:</label>
                                <textarea class="form-control" id="emailMessage" name="email_message" rows="3">
Please find attached the {{ ucfirst($reportType) }} Report for the last {{ $period }} days.

Generated on {{ now()->format('F j, Y \a\t g:i A') }}
                                </textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="sendEmail()">Send Email</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('emailModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to body
    document.body.insertAdjacentHTML('beforeend', modal);
    
    // Show modal
    $('#emailModal').modal('show');
}

function sendEmail() {
    const emailTo = document.getElementById('emailTo').value;
    const emailSubject = document.getElementById('emailSubject').value;
    const emailMessage = document.getElementById('emailMessage').value;
    
    if (!emailTo) {
        alert('Please enter an email address');
        return;
    }
    
    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '{{ route("secretary.reports.email") }}';
    
    // Add CSRF token
    const csrfToken = document.createElement('input');
    csrfToken.type = 'hidden';
    csrfToken.name = '_token';
    csrfToken.value = '{{ csrf_token() }}';
    form.appendChild(csrfToken);
    
    // Add form data
    const emailToInput = document.createElement('input');
    emailToInput.type = 'hidden';
    emailToInput.name = 'email_to';
    emailToInput.value = emailTo;
    form.appendChild(emailToInput);
    
    const emailSubjectInput = document.createElement('input');
    emailSubjectInput.type = 'hidden';
    emailSubjectInput.name = 'email_subject';
    emailSubjectInput.value = emailSubject;
    form.appendChild(emailSubjectInput);
    
    const emailMessageInput = document.createElement('input');
    emailMessageInput.type = 'hidden';
    emailMessageInput.name = 'email_message';
    emailMessageInput.value = emailMessage;
    form.appendChild(emailMessageInput);
    
    const reportTypeInput = document.createElement('input');
    reportTypeInput.type = 'hidden';
    reportTypeInput.name = 'report_type';
    reportTypeInput.value = '{{ $reportType }}';
    form.appendChild(reportTypeInput);
    
    const periodInput = document.createElement('input');
    periodInput.type = 'hidden';
    periodInput.name = 'period';
    periodInput.value = '{{ $period }}';
    form.appendChild(periodInput);
    
    // Submit form
    document.body.appendChild(form);
    form.submit();
    
    // Close modal
    $('#emailModal').modal('hide');
}
</script>
@endpush

@push('styles')
<style>
@media print {
    .card-tools {
        display: none !important;
    }
    
    .btn {
        display: none !important;
    }
    
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    
    .card-header {
        background: #f8f9fa !important;
        border-bottom: 1px solid #dee2e6 !important;
    }
}

.progress-group {
    margin-bottom: 1rem;
}

.progress-text {
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.description-block {
    padding: 1rem;
}

.description-percentage {
    font-size: 1.5rem;
    font-weight: 600;
}

.description-header {
    font-size: 1.1rem;
    font-weight: 600;
    margin: 0.5rem 0;
}

.description-text {
    font-size: 0.9rem;
    color: #6c757d;
}
</style>
@endpush
