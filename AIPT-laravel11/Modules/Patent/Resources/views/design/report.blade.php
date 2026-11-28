@extends('patent::layouts.master')

@section('title', __('Designs Report'))

@push('styles')
<link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet" />
<link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css" rel="stylesheet" />
<link href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css" rel="stylesheet" />
<style>
    .stat-card {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .stat-card h3 {
        margin: 0;
        font-size: 2rem;
        font-weight: bold;
    }
    .stat-card p {
        margin: 5px 0 0 0;
        opacity: 0.9;
    }
    .filter-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .table-header {
        background: #4472C4;
        color: white;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-4">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h3>{{ $stats['total'] ?? 0 }}</h3>
                <p>{{ __('Total Designs') }}</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>{{ $stats['by_status']['Active'] ?? 0 }}</h3>
                <p>{{ __('Active Designs') }}</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>{{ $stats['by_activity']['Active'] ?? 0 }}</h3>
                <p>{{ __('Active Designs') }}</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <h3>${{ number_format($stats['total_transactions'] ?? 0, 2) }}</h3>
                <p>{{ __('Total Transactions') }}</p>
            </div>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="filter-card">
        <h4 class="mb-3"><i class="fas fa-filter"></i> {{ __('Filters') }}</h4>
        <form id="filterForm" method="GET" action="{{ route('patent.design.report') }}">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">{{ __('Client') }}</label>
                    <select name="client_id" class="form-select" id="filterClient">
                        <option value="">{{ __('All Clients') }}</option>
                        @foreach($clients as $id => $name)
                        <option value="{{ $id }}" {{ request('client_id') == $id ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Country') }}</label>
                    <select name="country_id" class="form-select" id="filterCountry">
                        <option value="">{{ __('All Countries') }}</option>
                        @foreach($countries as $id => $name)
                        <option value="{{ $id }}" {{ request('country_id') == $id ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Service Type') }}</label>
                    <select name="service_type_id" class="form-select" id="filterServiceType">
                        <option value="">{{ __('All Service Types') }}</option>
                        @foreach($serviceTypes as $id => $name)
                        <option value="{{ $id }}" {{ request('service_type_id') == $id ? 'selected' : '' }}>
                            {{ $name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Application Status') }}</label>
                    <select name="application_status" class="form-select" id="filterStatus">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach($statuses as $status)
                        <option value="{{ $status }}" {{ request('application_status') == $status ? 'selected' : '' }}>
                            {{ $status }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Activity (Status)</label>
                    <select name="activity_status" class="form-select" id="filterActivityStatus">
                        <option value="">{{ __('All Activities') }}</option>
                        @foreach($statuses as $status)
                        <option value="{{ $status }}" {{ request('activity_status') == $status ? 'selected' : '' }}>
                            {{ $status }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Date From') }}</label>
                    <input type="date" name="date_from" class="form-control" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Date To') }}</label>
                    <input type="date" name="date_to" class="form-control" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Search') }}</label>
                    <input type="text" name="search" class="form-control" placeholder="Search..." value="{{ request('search') }}">
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> {{ __('Apply Filters') }}
                    </button>
                    <a href="{{ route('patent.design.report') }}" class="btn btn-secondary">
                        <i class="fas fa-redo"></i> {{ __('Reset') }}
                    </a>
                    <button type="button" class="btn btn-success" onclick="exportExcel()">
                        <i class="fas fa-file-excel"></i> {{ __('Export Excel') }}
                    </button>
                    <button type="button" class="btn btn-danger" onclick="exportPdf()">
                        <i class="fas fa-file-pdf"></i> {{ __('Export PDF') }}
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Report Table -->
    <div class="card shadow rounded-4 border-0">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="fas fa-table"></i> {{ __('Designs Report') }}</h4>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="designsReportTable" class="table table-bordered table-hover table-striped" style="width:100%">
                    <thead class="table-header">
                        <tr>
                            <th>{{ __('Service Type') }}</th>
                            <th>{{ __('Activity') }}</th>
                            <th>{{ __('Route') }}</th>
                            <th>{{ __('Agent') }}</th>
                            <th>{{ __('Client Ref') }}</th>
                            <th>{{ __('AIPT Ref') }}</th>
                            <th>{{ __('Application Title') }}</th>
                            <th>{{ __('App No') }}</th>
                            <th>{{ __('Date of Filing') }}</th>
                            <th>{{ __('Priority No') }}</th>
                            <th>{{ __('Priority Filing Date') }}</th>
                            <th>{{ __('Applicant Name') }}</th>
                            <th>{{ __('Application Status') }}</th>
                            <th>{{ __('Granting No.') }}</th>
                            <th>{{ __('Granting Date') }}</th>
                            <th>{{ __('Transactions') }}</th>
                            <th>{{ __('Total Amount') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Data will be loaded via DataTables -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

<script>
$(document).ready(function() {
    var table = $('#designsReportTable').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: "{{ route('patent.design.report.data') }}",
            data: function(d) {
                d.client_id = $('#filterClient').val();
                d.country_id = $('#filterCountry').val();
                d.service_type_id = $('#filterServiceType').val();
                d.application_status = $('#filterStatus').val();
                d.activity_status = $('#filterActivityStatus').val();
                d.date_from = $('input[name="date_from"]').val();
                d.date_to = $('input[name="date_to"]').val();
                d.search = $('input[name="search"]').val();
            }
        },
        columns: [
            { data: 'service_type', name: 'service_type' },
            { data: 'activity', name: 'activity' },
            { data: 'route', name: 'route' },
            { data: 'agent', name: 'agent' },
            { data: 'client_ref', name: 'client_ref' },
            { data: 'aipt_ref', name: 'aipt_ref' },
            { data: 'application_title', name: 'application_title' },
            { data: 'app_no', name: 'app_no' },
            { data: 'date_of_filing', name: 'date_of_filing' },
            { data: 'priority_no', name: 'priority_no' },
            { data: 'priority_filing_date', name: 'priority_filing_date' },
            { data: 'applicant_name', name: 'applicant_name' },
            { data: 'application_status', name: 'application_status' },
            { data: 'granting_no', name: 'granting_no' },
            { data: 'granting_date', name: 'granting_date' },
            { data: 'transactions_count', name: 'transactions_count' },
            { data: 'transactions_total', name: 'transactions_total' },
            { data: 'actions', name: 'actions', orderable: false, searchable: false }
        ],
        dom: 'Bfrtip',
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: {
                    columns: ':visible:not(:last-child)'
                }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="fas fa-file-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: {
                    columns: ':visible:not(:last-child)'
                }
            },
            {
                extend: 'print',
                text: '<i class="fas fa-print"></i> Print',
                className: 'btn btn-primary btn-sm',
                exportOptions: {
                    columns: ':visible:not(:last-child)'
                }
            },
            {
                extend: 'colvis',
                text: '<i class="fas fa-columns"></i> Columns',
                className: 'btn btn-secondary btn-sm'
            }
        ],
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
        order: [[8, 'desc']] // Sort by filing date descending
    });

    // Reload table when filters change
    $('#filterForm').on('submit', function(e) {
        e.preventDefault();
        table.ajax.reload();
    });
});

function exportExcel() {
    var form = document.getElementById('filterForm');
    var formData = new FormData(form);
    var params = new URLSearchParams(formData);
    window.location.href = "{{ route('patent.design.report.export.excel') }}?" + params.toString();
}

function exportPdf() {
    var form = document.getElementById('filterForm');
    var formData = new FormData(form);
    var params = new URLSearchParams(formData);
    window.location.href = "{{ route('patent.design.report.export.pdf') }}?" + params.toString();
}
</script>
@endpush

