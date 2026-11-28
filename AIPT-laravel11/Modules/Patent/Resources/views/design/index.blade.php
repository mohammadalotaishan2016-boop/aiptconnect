@extends('patent::layouts.master')


@section('title', __('Patent design'))

@push('styles')
<!-- DataTables CSS -->
<link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet" />
<!-- Buttons CSS -->
<link href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="container-fluid px-4">
    <div class="card shadow rounded-4 border-0">
<div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
    <h4 class="mb-0">{{ __('Patent Designs') }}</h4>

    <div class="d-flex gap-2">
        <a href="{{ route('patent.design.report') }}" class="btn btn-info btn-sm">
            <i class="fas fa-chart-bar"></i> {{ __('Reports') }}
        </a>

        <a href="{{ route('patent.design.import.template') }}" class="btn btn-warning btn-sm">
            <i class="fas fa-file-excel"></i> {{ __('Download Template') }}
        </a>
        @if(auth()->user()->role_id==1)

        <!-- Import Button -->
        <button type="button"
                class="btn btn-success btn-sm"
                data-bs-toggle="modal"
                data-bs-target="#importDesignModal">
            <i class="fas fa-upload"></i> {{ __('Import') }}
        </button>
@endif
        <a href="{{ route('patent.design.create') }}" class="btn btn-light btn-sm">
            <i class="fas fa-plus"></i> {{ __('Add New') }}
        </a>
    </div>
</div>
<div class="modal fade" id="importDesignModal" tabindex="-1" aria-labelledby="importDesignModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <form action="{{ route('patent.design.import') }}"
              method="POST"
              enctype="multipart/form-data"
              class="modal-content">

            @csrf

            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="importDesignModalLabel">
                    <i class="fas fa-file-excel me-1"></i>
                    {{ __('Import Patent Designs') }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>

            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">{{ __('Excel File') }}</label>
                    <input type="file"
                           name="file"
                           class="form-control"
                           accept=".xlsx,.xls,.csv"
                           required>
                </div>

                <div class="alert alert-info mb-0">
                    <i class="fas fa-info-circle"></i>
                    Please use the official template to avoid import errors.
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-upload"></i> {{ __('Import') }}
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    {{ __('Cancel') }}
                </button>
            </div>

        </form>
    </div>
</div>



        <div class="card-body">

            {{-- فلاتر --}}
            <div class="row mb-3 g-2">

                <div class="col-md-3">
                    <select id="filterClient" class="form-select">
                        <option value="">-- Filter by Client --</option>
                        @foreach($clients as $client)
                        <option value="{{ $client }}">{{ $client }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select id="filterCountry" class="form-select">
                        <option value="">-- Filter by Country --</option>
                        @foreach($countries as $country)
                        <option value="{{ $country }}">{{ $country }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <input type="text" id="applicationSearch" class="form-control" placeholder="Search Applications...">
                </div>
            </div>

          <div class="table-responsive">
    <table id="applicationsTable" class="table table-bordered table-hover nowrap" style="width:100%">
        <thead class="table-light">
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
                <th class="text-center">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($data as $item)
            @php
                // Get service types
                $serviceTypes = DB::table('pt_service_types as s')
                    ->join('pt_service_types_fks as sf', 's.id', '=', 'sf.pt_service_type_id')
                    ->where('sf.table_id', $item->id)
                    ->where('sf.table_type', 'pt_design_tkts')
                    ->pluck('s.service_name')
                    ->implode(', ');

                // Get route from country details
                $countryDetail = DB::table('pt_country_details_tkts')
                    ->where('table_id', $item->id)
                    ->where('table_type', 'pt_design_tkts')
                    ->first();

                // Get agents (associates)
                $agents = DB::table('pt_associates as a')
                    ->join('pt_associates_fks as af', 'a.id', '=', 'af.associate_id')
                    ->where('af.table_id', $item->id)
                    ->where('af.table_type', 'pt_design_tkts')
                    ->pluck('a.associate_name')
                    ->implode(', ');

                // Get priority info
                $priorityDetail = DB::table('pt_country_details_tkts')
                    ->where('table_id', $item->id)
                    ->where('table_type', 'pt_design_tkts')
                    ->whereNotNull('priority_no')
                    ->orderBy('priority_date', 'asc')
                    ->first();

                $statusColors = [
                    'Active' => 'success',
                    'Closed' => 'secondary',
                    'Under filing' => 'primary',
                    'Transferred' => 'info',
                    'Rejected' => 'danger',
                    'Inactive' => 'dark',
                    'Abandon' => 'warning',
                    'Inquiry' => 'light',
                    '*****' => 'light'
                ];
                $color = $statusColors[$item->application_status ?? ''] ?? 'secondary';
            @endphp
            <tr>
                <td>{{ $serviceTypes ?: '-' }}</td>
                <td>{{ $item->application_status ?? '-' }}</td>
                <td>{{ $countryDetail ? ($countryDetail->route ?? '-') : '-' }}</td>
                <td>{{ $agents ?: '-' }}</td>
                <td>{{ $item->client_ref ?? '-' }}</td>
                <td>{{ $item->aipt_ref ?? '-' }}</td>
                <td>{{ $item->design_title ?? '-' }}</td>
                <td>{{ $item->filing_no ?? '-' }}</td>
                <td>{{ $item->filing_date ? date('Y-m-d', strtotime($item->filing_date)) : '-' }}</td>
                <td>{{ $priorityDetail ? ($priorityDetail->priority_no ?? '-') : '-' }}</td>
                <td>{{ $priorityDetail && $priorityDetail->priority_date ? date('Y-m-d', strtotime($priorityDetail->priority_date)) : '-' }}</td>
                <td>{{ $item->applicants ?? '-' }}</td>
                <td>
                    <span class="badge bg-{{ $color }}">
                        {{ $item->application_status ?? '-' }}
                    </span>
                </td>
                <td>{{ $item->registration_no ?? '-' }}</td>
                <td>{{ $item->registration_date ? date('Y-m-d', strtotime($item->registration_date)) : '-' }}</td>
                <td class="text-center">
                    <div class="btn-group" role="group">
                        <a href="{{ route('patent.design.show', $item->id) }}"
                            class="btn btn-sm btn-outline-info" title="{{ __('View') }}">
                            <i class="fas fa-eye"></i>
                        </a>
                        @if(Auth::user()->department_id==1 ||Auth::user()->role_id==1 )
                        <a href="{{ route('patent.design.edit', $item->id) }}"
                            class="btn btn-sm btn-outline-warning" title="{{ __('Edit') }}">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="{{ route('patent.design.transactions', $item->id) }}"
                            class="btn btn-sm btn-outline-success" title="{{ __('Transactions') }}">
                            <i class="fas fa-dollar-sign"></i>
                        </a>
                        <form action="{{ route('patent.design.destroy', $item->id) }}" method="POST"
                            class="d-inline-block deleteForm" data-id="{{ $item->id }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Delete') }}">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div> <!-- end table-responsive -->

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js">
    </script>

    <!-- DataTables core -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- DataTables Buttons -->
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.print.min.js"></script>

    <!-- JSZip (required for Excel export) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>

    <!-- pdfmake (optional if PDF export needed) -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.36/vfs_fonts.js"></script>

   <script>
    let table;
$(document).ready(function () {
    $('#designTable').DataTable({
        dom: 'Bfrtip', // B = Buttons, f = filter, r = processing, t = table, i = info, p = pagination
        buttons: [
            { extend: 'copyHtml5', className: 'btn btn-secondary btn-sm' },
            { extend: 'excelHtml5', className: 'btn btn-success btn-sm' },
            { extend: 'csvHtml5', className: 'btn btn-info btn-sm' },
            {
                extend: 'pdfHtml5',
                className: 'btn btn-danger btn-sm',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: { columns: ':visible:not(:last-child)' }
            },
            { extend: 'print', className: 'btn btn-primary btn-sm' },
            'colvis' // لإظهار/إخفاء الأعمدة
        ]
    });
});

    // حذف باستخدام AJAX
    $(document).on('submit', '.deleteForm', function (e) {
        e.preventDefault();
        if (!confirm('Are you sure you want to delete this record?')) return;
        const form = $(this);
        const id = form.data('id');
        $.ajax({
            url: `/patents/design/delete/${id}`,
            type: 'DELETE',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content')
            },
            success: function (response) {
                if (response.status === 'success') {
                    alert(response.message);
                    table.row(form.closest('tr')).remove().draw(); // أو table.ajax.reload() لو بتستخدم Ajax
                } else {
                    alert('Deletion failed.');
                }
            },
            error: function () {
                alert('Error occurred while deleting.');
            }
        });
    });
</script>

    @endpush