@extends('secretary::layouts.master')

@section('title', 'Professional Reports')
@section('page-title', 'Atty Management  Module Reports')

@section('content')
<div class="row">
    <!-- Report Categories -->
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-chart-line mr-2"></i>
                    Professional Reports & Analytics
                </h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-primary" onclick="showQuickReport()">
                        <i class="fas fa-plus"></i> Quick Report
                    </button>
                </div>
            </div>
            <div class="card-body">
                <p class="text-muted">Generate comprehensive professional reports and analytics for the Atty Management  module. Choose from various report types tailored for different audiences and purposes.</p>
            </div>
        </div>
    </div>

    <!-- Executive Reports -->
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-user-tie mr-2"></i>
                    Executive Summary
                </h5>
            </div>
            <div class="card-body">
                <p class="card-text">High-level overview for management and stakeholders including KPIs, financial performance, and strategic insights.</p>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success mr-2"></i> Key Performance Indicators</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Financial Performance</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Strategic Insights</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Risk Assessment</li>
                </ul>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-users mr-1"></i> Audience: C-Level, Directors, Managers<br>
                        <i class="fas fa-calendar mr-1"></i> Frequency: Monthly
                    </small>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary btn-block" onclick="generateReport('executive')">
                    <i class="fas fa-file-alt"></i> Generate Report
                </button>
            </div>
        </div>
    </div>

    <!-- Operational Reports -->
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-cogs mr-2"></i>
                    Operational Report
                </h5>
            </div>
            <div class="card-body">
                <p class="card-text">Detailed operational metrics and performance indicators for day-to-day management and process optimization.</p>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success mr-2"></i> Ticket Volume Analysis</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Resolution Times</li>
                    <li><i class="fas fa-check text-success mr-2"></i> User Activity</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Process Efficiency</li>
                </ul>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-users mr-1"></i> Audience: Operations Team, Supervisors<br>
                        <i class="fas fa-calendar mr-1"></i> Frequency: Weekly
                    </small>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-info btn-block" onclick="generateReport('operational')">
                    <i class="fas fa-file-alt"></i> Generate Report
                </button>
            </div>
        </div>
    </div>

    <!-- Technical Reports -->
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-warning text-dark">
                <h5 class="card-title mb-0">
                    <i class="fas fa-server mr-2"></i>
                    Technical Health
                </h5>
            </div>
            <div class="card-body">
                <p class="card-text">System performance, security, and technical metrics for IT teams and system administrators.</p>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success mr-2"></i> System Performance</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Security Metrics</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Data Quality</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Infrastructure Health</li>
                </ul>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-users mr-1"></i> Audience: IT Team, System Admins<br>
                        <i class="fas fa-calendar mr-1"></i> Frequency: Daily
                    </small>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-warning btn-block" onclick="generateReport('technical')">
                    <i class="fas fa-file-alt"></i> Generate Report
                </button>
            </div>
        </div>
    </div>

    <!-- Financial Reports -->
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-dollar-sign mr-2"></i>
                    Financial Analysis
                </h5>
            </div>
            <div class="card-body">
                <p class="card-text">Cost analysis, ROI, and financial performance metrics for budget holders and finance teams.</p>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success mr-2"></i> Cost Analysis</li>
                    <li><i class="fas fa-check text-success mr-2"></i> ROI Metrics</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Budget Performance</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Value Delivery</li>
                </ul>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-users mr-1"></i> Audience: Finance Team, Budget Holders<br>
                        <i class="fas fa-calendar mr-1"></i> Frequency: Monthly
                    </small>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-success btn-block" onclick="generateReport('financial')">
                    <i class="fas fa-file-alt"></i> Generate Report
                </button>
            </div>
        </div>
    </div>

    <!-- Quality Reports -->
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-danger text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-check-circle mr-2"></i>
                    Quality Assurance
                </h5>
            </div>
            <div class="card-body">
                <p class="card-text">Quality metrics, compliance, and improvement recommendations for quality teams and process owners.</p>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success mr-2"></i> Quality Scores</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Compliance Rates</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Defect Analysis</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Improvement Areas</li>
                </ul>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-users mr-1"></i> Audience: Quality Team, Compliance Officers<br>
                        <i class="fas fa-calendar mr-1"></i> Frequency: Bi-weekly
                    </small>
                </div>
            </div>
            <div class="card-footer">
                <button class="btn btn-danger btn-block" onclick="generateReport('quality')">
                    <i class="fas fa-file-alt"></i> Generate Report
                </button>
            </div>
        </div>
    </div>

    <!-- Analytics Dashboard -->
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card h-100">
            <div class="card-header bg-secondary text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-pie mr-2"></i>
                    Analytics Dashboard
                </h5>
            </div>
            <div class="card-body">
                <p class="card-text">Interactive real-time analytics dashboard with charts, graphs, and comprehensive metrics visualization.</p>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success mr-2"></i> Real-time Charts</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Interactive Filters</li>
                    <li><i class="fas fa-check text-success mr-2"></i> KPI Monitoring</li>
                    <li><i class="fas fa-check text-success mr-2"></i> Trend Analysis</li>
                </ul>
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="fas fa-users mr-1"></i> Audience: All Users<br>
                        <i class="fas fa-calendar mr-1"></i> Frequency: Real-time
                    </small>
                </div>
            </div>
            <div class="card-footer">
                <a href="{{ route('secretary.analytics.index') }}" class="btn btn-secondary btn-block">
                    <i class="fas fa-external-link-alt"></i> Open Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-bolt mr-2"></i>
                    Quick Actions
                </h3>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-primary btn-block" onclick="showExportOptions()">
                            <i class="fas fa-download mr-2"></i>Export Data
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-info btn-block" onclick="scheduleReport()">
                            <i class="fas fa-calendar mr-2"></i>Schedule Report
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-success btn-block" onclick="printReport()">
                            <i class="fas fa-print mr-2"></i>Print Report
                        </button>
                    </div>
                    <div class="col-md-3 mb-3">
                        <button class="btn btn-outline-warning btn-block" onclick="emailReport()">
                            <i class="fas fa-envelope mr-2"></i>Email Report
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Reports -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-history mr-2"></i>
                    Recent Reports
                </h3>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Report Type</th>
                                <th>Period</th>
                                <th>Generated By</th>
                                <th>Generated At</th>
                                <th>Format</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <span class="badge badge-primary">Executive Summary</span>
                                </td>
                                <td>Last 30 Days</td>
                                <td>{{ auth()->user()->name ?? 'System' }}</td>
                                <td>{{ now()->subHours(2)->format('Y-m-d H:i') }}</td>
                                <td>PDF</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-download"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="badge badge-info">Operational Report</span>
                                </td>
                                <td>Last 7 Days</td>
                                <td>{{ auth()->user()->name ?? 'System' }}</td>
                                <td>{{ now()->subDays(1)->format('Y-m-d H:i') }}</td>
                                <td>Excel</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-download"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="badge badge-warning">Technical Health</span>
                                </td>
                                <td>Last 30 Days</td>
                                <td>{{ auth()->user()->name ?? 'System' }}</td>
                                <td>{{ now()->subDays(3)->format('Y-m-d H:i') }}</td>
                                <td>HTML</td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-sm btn-outline-success">
                                        <i class="fas fa-download"></i>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function showQuickReport() {
    const modal = `
        <div class="modal fade" id="quickReportModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Quick Report Generator</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="quickReportForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="quickReportType">Report Type:</label>
                                        <select class="form-control" id="quickReportType" name="report_type">
                                            <option value="executive">Executive Summary</option>
                                            <option value="operational">Operational Report</option>
                                            <option value="technical">Technical Health</option>
                                            <option value="financial">Financial Analysis</option>
                                            <option value="quality">Quality Assurance</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="quickPeriod">Time Period:</label>
                                        <select class="form-control" id="quickPeriod" name="period">
                                            <option value="7">Last 7 Days</option>
                                            <option value="30" selected>Last 30 Days</option>
                                            <option value="90">Last 90 Days</option>
                                            <option value="365">Last Year</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="quickFormat">Output Format:</label>
                                        <select class="form-control" id="quickFormat" name="format">
                                            <option value="html" selected>HTML (View in Browser)</option>
                                            <option value="pdf">PDF Document</option>
                                            <option value="excel">Excel Spreadsheet</option>
                                            <option value="json">JSON Data</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="quickEmail">Email Report:</label>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="quickEmail" name="email_report">
                                            <label class="form-check-label" for="quickEmail">
                                                Send report via email
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" onclick="submitQuickReport()">Generate Report</button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing modal if any
    const existingModal = document.getElementById('quickReportModal');
    if (existingModal) {
        existingModal.remove();
    }
    
    // Add modal to body
    document.body.insertAdjacentHTML('beforeend', modal);
    
    // Show modal
    $('#quickReportModal').modal('show');
}

function submitQuickReport() {
    const reportType = document.getElementById('quickReportType').value;
    const period = document.getElementById('quickPeriod').value;
    const format = document.getElementById('quickFormat').value;
    const emailReport = document.getElementById('quickEmail').checked;
    
    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = '{{ route("secretary.reports.generate") }}';
    
    // Add CSRF token
    const csrfToken = document.createElement('input');
    csrfToken.type = 'hidden';
    csrfToken.name = '_token';
    csrfToken.value = '{{ csrf_token() }}';
    form.appendChild(csrfToken);
    
    // Add form data
    const reportTypeInput = document.createElement('input');
    reportTypeInput.type = 'hidden';
    reportTypeInput.name = 'report_type';
    reportTypeInput.value = reportType;
    form.appendChild(reportTypeInput);
    
    const periodInput = document.createElement('input');
    periodInput.type = 'hidden';
    periodInput.name = 'period';
    periodInput.value = period;
    form.appendChild(periodInput);
    
    const formatInput = document.createElement('input');
    formatInput.type = 'hidden';
    formatInput.name = 'format';
    formatInput.value = format;
    form.appendChild(formatInput);
    
    if (emailReport) {
        const emailInput = document.createElement('input');
        emailInput.type = 'hidden';
        emailInput.name = 'email_report';
        emailInput.value = '1';
        form.appendChild(emailInput);
    }
    
    // Submit form
    document.body.appendChild(form);
    form.submit();
    
    // Close modal
    $('#quickReportModal').modal('hide');
}

function scheduleReport() {
    alert('Report scheduling functionality would be implemented here');
}

function printReport() {
    window.print();
}

function emailReport() {
    alert('Email report functionality would be implemented here');
}
</script>
@endpush
