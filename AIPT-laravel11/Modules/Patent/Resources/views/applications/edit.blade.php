@extends('patent::layouts.master')

@section('title', __('Edit Patent Application'))

@section('content')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
    .country-card {
    transition: all 0.3s ease-in-out;
    border-radius: 12px;
}

.country-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
}
.methode-badge {
    max-width: 100%;
    white-space: nowrap;       /* يمنع النزول لسطر جديد */
    overflow: hidden;          /* يخفي الزيادة */
    text-overflow: ellipsis;   /* ... */
    display: inline-block;
    font-size: 13px;
    padding: 6px 10px;
}

    </style>
    <div class="container mt-4">
        <form action="{{ route('patent.applications.update', $application->id) }}" method="POST" enctype="multipart/form-data"
            class="card shadow rounded-3">
            @csrf
            @method('PUT')

            <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                <h5 class="mb-0">{{ __('Edit Patent Application') }}</h5>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @include('taskops::components.create-work-item-button', [
                        'subjectType' => 'patent_ticket',
                        'subjectId' => $application->id,
                        'class' => 'btn btn-outline-secondary btn-sm',
                        'label' => 'TaskOps',
                    ])
                    @if (Auth::user()->department_id == 1 || Auth::user()->role_id == 1)
                        <a href="{{ route('secretary.tickets.create', ['related_type' => 'patent', 'related_id' => $application->id]) }}"
                            class="btn btn-primary" title="{{ __('Create Secretary Ticket for this Patent Application') }}">
                            <i class="bi bi-plus-lg"></i> {{ __('Create Secretary Ticket') }}
                        </a>

                        <a href="{{ route('litigation.cases.create', ['tktid' => $application->id, 'type' => 1, 'table_type' => 'pt_patent_tkts']) }}"
                            class="btn btn-success">
                            <i class="bi bi-file-earmark-plus"></i> {{ __('Create Request') }}
                        </a>
                    @endif

                    <!-- View Changes Button -->
                    <a href="{{ route('patent.changes.application', $application->id) }}" class="btn btn-info">
                        <i class="bi bi-clock-history"></i> {{ __('View Changes') }}
                    </a>

                    <!-- Copy to Clipboard Dropdown -->
                    <div class="dropdown">
                        <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="bi bi-clipboard"></i> {{ __('Copy ID') }}
                        </button>
                        <ul class="dropdown-menu p-3">
                            <li>
                                <input type="text" class="form-control form-control-sm mb-2"
                                    value="{{ $application->id }}" id="textToCopy" readonly>
                                <button class="btn btn-sm btn-dark w-100" id="copyButton" data-bs-toggle="tooltip"
                                    title="{{ __('Click to copy') }}">
                                    <i class="bi bi-clipboard-check"></i> {{ __('Copy') }}
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Toast for feedback -->
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 9999">
                <div id="copyToast" class="toast align-items-center text-white bg-success border-0" role="alert">
                    <div class="d-flex">
                        <div class="toast-body">{{ __('Copied to clipboard!') }}</div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto"
                            data-bs-dismiss="toast"></button>
                    </div>
                </div>
            </div>


            <div class="card-body">


                <div class="row g-3 mb-3">
                    @php
                        $statuses = [
                            'Active',
                            'Under filing',
                            'Closed',
                            'Transferred',
                            'Rejected',
                            'Inactive',
                            'Abandon',
                            'Inquiry',
                            '*****',
                        ];
                    @endphp

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label>{{ __('Application Status') }}</label>
                            <select name="application_status" class="form-control select2">
                                <option value="">{{ __('-- Select Status --') }}</option>
                                @foreach ($statuses as $status)
                                    <option value="{{ $status }}"
                                        {{ old('application_status', $application->application_status ?? '') == $status ? 'selected' : '' }}>
                                        {{ $status }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>


                </div>


                {{-- Basic Dropdown Fields --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label>{{ __('Country') }}</label>
                        <select name="countries_fk[]" class="form-control select2" multiple>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @selected(in_array($country->id, $country_ids ?? []))>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label>{{ __('Service Type') }}</label>
                        <select name="services_fk[]" class="form-control select2" multiple>
                            @foreach ($service_types as $service)
                                <option value="{{ $service->id }}" @selected(in_array($service->id, $service_types_ids ?? []))>
                                    {{ $service->service_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Second Row --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label>{{ __('Applicant') }}</label>
                        <select name="applicants_fk[]" class="form-control select2" multiple>
                            @foreach ($applicants as $applicant)
                                <option value="{{ $applicant->id }}" @selected(in_array($applicant->id, $applicant_ids ?? []))>
                                    {{ $applicant->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>


                </div>

                {{-- Client & Associate --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label>{{ __('Client') }}</label>
                        <select name="clients_fk[]" class="form-control select2" multiple>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @selected(in_array($client->id, $client_ids ?? []))>
                                    {{ $client->client_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- <div class="col-md-6">
                        <label>{{ __('Associate') }}</label>
                        <select name="associates_fks[]" class="form-control select2" multiple>
                            @foreach ($associates as $associate)
                                <option value="{{ $associate->id }}" @selected(in_array($associate->id, $associates_fks ?? []))>
                                    {{ $associate->associate_name }}
                                </option>
                            @endforeach
                        </select>
                    </div> --}}
                </div>

                {{-- Country & Assigned Users --}}

                {{-- Title & Numbers --}}
                <div class="mb-3">
                    <label>{{ __('Application Title') }}</label>
                    <input type="text" name="application_title" class="form-control"
                        value="{{ $application->application_title }}">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-12">
                        <label for="route" class="form-label">{{ __('Route') }}</label>
                        <select name="route" id="route" class="form-control">
                            <option value="">{{ __('-- Select Route --') }}</option>
                            <option value="PCT"
                                {{ old('route', $application->route ?? '') == 'PCT' ? 'selected' : '' }}>{{ __('PCT') }}</option>
                            <option value="Paris"
                                {{ old('route', $application->route ?? '') == 'Paris' ? 'selected' : '' }}>{{ __('Paris Route') }}
                            </option>
                            <option value="National"
                                {{ old('route', $application->route ?? '') == 'National' ? 'selected' : '' }}>{{ __('National Phase') }}</option>
                            <option value="validation"
                                {{ old('route', $application->route ?? '') == 'validation' ? 'selected' : '' }}>{{ __('Validation') }}
                            </option>
                            <option value="UtilityModel"
                                {{ old('route', $application->route ?? '') == 'UtilityModel' ? 'selected' : '' }}>{{ __('Utility Model') }}</option>
                        </select>
                    </div>
                    {{-- // in vaildation case
//PCT  number->EP Filing Number
// PCT  date->EP Filing Date 

// Priority  number ->EP Publication Number
// Priority  date ->EP Publication date --}}

                    {{-- PCT Fields --}}
                    <div class="col-md-6 mt-3 pct-fields">
                        <label for="pct_no" class="form-label">
                            @if ( $application->route  == 'validation')
                                EP Filing No
                            @else
                                PCT No
                            @endif



                        </label>
                        <input type="text" name="pct_no" id="pct_no" class="form-control"
                            value="{{ old('pct_no', $application->pct_no ?? '') }}">
                    </div>

                    <div class="col-md-6 mt-3 pct-fields">
                        <label for="pct_date" class="form-label">
        @if ( $application->route  == 'validation')                                EP Filing Date
                            @else
                                PCT Date
                            @endif
                        </label>
                        <input type="date" name="pct_date" id="pct_date" class="form-control"
                            value="{{ old('pct_date', $application->pct_date ?? '') }}">
                    </div>

                    {{-- Priority Fields --}}
                    <div class="col-md-6 mt-3 priority-fields">
                        <label for="priority_no" class="form-label">
                                   @if ( $application->route  == 'validation')EP Publication Number @else
                                Priority No
                            @endif

                        </label>
                        <input type="text" name="priority_no" id="priority_no" class="form-control"
                            value="{{ old('priority_no', $application->priority_no ?? '') }}">
                    </div>

                    <div class="col-md-6 mt-3 priority-fields">
                        <label for="priority_date" class="form-label">
                           @if ( $application->route  == 'validation')
                                EP Publication Date
                            @else
                                Priority Date
                            @endif
                        </label>
                        <input type="date" name="priority_date" id="priority_date" class="form-control"
                            value="{{ old('priority_date', $application->priority_date ?? '') }}">
                    </div>




                </div>

    


                <div class="row">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label>{{ __('Oldest Priority No') }}</label>
                            <input type="text" class="form-control" value="{{ $application->old_priority_no }}"
                                readonly>
                        </div>
                        <div class="col-md-6">
                            <label>{{ __('Oldest Priority Date') }}</label>
                            <input type="date" class="form-control" value="{{ $application->old_priority_date }}"
                                readonly>
                        </div>
                    </div>





@foreach ($country_details as $country)
    <div class="col-md-3 col-sm-6 mb-4">
        <div class="card border-0 shadow-sm h-100 country-card">
            <div class="card-body text-center d-flex flex-column justify-content-center">

                {{-- اسم الدولة --}}
             @php
// خريطة الألوان لكل Status
$statusColors = [
    'Active'        => 'success',
    'Under filing'  => 'info',
    'Closed'        => 'secondary',
    'Transferred'   => 'primary',
    'Rejected'      => 'danger',
    'Inactive'      => 'dark',
    'Abandon'       => 'warning',
    'Inquiry'       => 'info',
    '*****'         => 'light',
];
@endphp

<a href="{{ route('patent.applications.country-details.edit', $country->id) }}"
   class="text-decoration-none d-block">

    <h5 class="fw-bold mb-2">
        {{-- اسم الدولة --}}
        {{ \DB::table('pt_countries')->where('id', $country->country_id)->value('name') }}

        {{-- الحالة --}}
        @if(isset($country->application_status) && $country->application_status)
        <br>
            <span class=" badge bg-{{ $statusColors[$country->application_status] ?? 'secondary' }}">
                {{ $country->application_status }}
            </span>
        @endif
    </h5>
</a>
                {{-- اسم الإجراء --}}
              <span class="badge bg-warning text-dark methode-badge">
    {{ \DB::table('pt_procedures')->where('id', $country->procedure_id)->value('procedure_name') ?? "N/A" }}
</span>


            </div>
        </div>
    </div>
@endforeach

                    <div class="col-12">
                        @include('patent::applications.partials.secretary-related-tickets', ['application' => $application])
                    </div>




                    {{-- @foreach ($country_details as $country)
                        @php
                            $countryName = \DB::table('pt_countries')->where('id', $country->country_id)->value('name');
                            // Get sub-applications for this country detail
                            $subApps = \DB::table('pt_country_details_tkts as cdt')
                                ->join('pt_countries as c', 'c.id', '=', 'cdt.country_id')
                                ->where('cdt.table_id', $country->id)
                                ->where('cdt.table_type', 'pt_country_details_tkts')
                                ->select('cdt.id', 'c.name as country_name', 'cdt.filing_no')
                                ->get();
                        @endphp
                        <div class="col-md-3 mb-3">
                            <div class="card shadow-sm border-primary h-100">
                                <div class="card-body text-center">
                                    <h5 class="card-title">
                                        <a href="{{ route('patent.applications.country-details.edit', $country->id) }}"
                                            class="badge bg-warning text-dark text-decoration-none">
                                            {{ $countryName }}
                                        </a>
                                    </h5>
                                    @if($subApps->count() > 0)
                                        <div class="mt-2">
                                            <small class="text-muted d-block mb-1">
                                                <i class="fas fa-sitemap"></i> {{ $subApps->count() }} Sub-application(s)
                                            </small>
                                            <div class="d-flex flex-wrap gap-1 justify-content-center">
                                                @foreach($subApps as $subApp)
                                                    <a href="{{ route('patent.applications.country-details.edit', $subApp->id) }}"
                                                       class="badge bg-info text-white" 
                                                       title="{{ $subApp->country_name }} - {{ $subApp->filing_no ?? 'No filing' }}">
                                                        {{ $subApp->country_name }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach --}}

                </div>




                {{-- Attachment & Comments --}}
                <div class="mt-4">
                    <label>{{ __('Comment (EN)') }}</label>
                    <input type="text" name="patent_comment" class="form-control mb-2">

                    <label>{{ __('Attachment') }}</label>
                    <input type="file" name="attach" class="form-control mb-3">
                </div>
{{-- ================= Application History Deadline ================= --}}
@if ($pt_deadline && count($pt_deadline))
    <div class="card mt-5 shadow-sm">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">{{ __('Application History Deadline') }}</h5>
        </div>

        <div class="card-body p-0">

            <div style="max-height: 300px; overflow-y: auto;">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light text-center sticky-top">
                        <tr>
                            <th>{{ __('Deadline Comment') }}</th>
                            <th>{{ __('Deadline Date') }}</th>
                            <th>{{ __('Remaining Days') }}</th>
                            <th>{{ __('Created At') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pt_deadline as $index => $deadline)
                            @php
                                $remainingDays = (int) \Carbon\Carbon::now()->diffInDays(
                                    \Carbon\Carbon::parse($deadline->date),
                                    false
                                );
                            @endphp
                            <tr>
                                <td>{{ $deadline->message }}</td>
                                <td>{{ \Carbon\Carbon::parse($deadline->date)->format('Y-m-d') }}</td>
                                <td>
                                    @if ($remainingDays >= 0)
                                        <span class="text-success">{{ $remainingDays }} day(s) remaining</span>
                                    @else
                                        <span class="text-danger">Ended {{ abs($remainingDays) }} day(s) ago</span>
                                    @endif
                                </td>
                                <td>{{ \Carbon\Carbon::parse($deadline->created_at)->format('Y-m-d') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>
    </div>
@endif


{{-- ================= Application History ================= --}}
@if ($histories && count($histories))
    <div class="card mt-5 shadow-sm">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">{{ __('Application History') }}</h5>
        </div>

        <div class="card-body p-0">

            <div style="max-height: 350px; overflow-y: auto;">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light text-center sticky-top">
                        <tr>
                            <th>#</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Comment') }}</th>
                            <th>{{ __('Added By') }}</th>
                            <th>{{ __('File') }}</th>
                            <th>{{ __('Created At') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($histories as $index => $history)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $history->type }}</td>
                                <td>{{ $history->comment }}</td>
                                <td>{{ $history->added_by_name ?? 'N/A' }}</td>
                                <td class="text-center">
                                    @if ($history->file_path)
                                        <a href="{{ asset('PT_files/' . $history->file_path) }}" target="_blank">
                                            {{ __('View') }}
                                        </a>
                                    @else
                                        No file
                                    @endif
                                </td>
                                <td>{{ \Carbon\Carbon::parse($history->created_at)->format('Y-m-d') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

        </div>
    </div>
@endif


            </div>

            @if (Auth::user()->department_id == 1 || Auth::user()->role_id == 1)
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">{{ __('Update Application') }}</button>
                    <a href="{{ route('patent.applications.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            @endif
    </div>

    </form>
    </div>

    <!-- Transaction Management Section -->
    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header">
                        <h5 class="mb-0">{{ __('Transaction Management') }}</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="d-grid gap-2">
                                    <a href="{{ route('patent.transactions.index', $application->id) }}"
                                        class="btn btn-success">
                                        <i class="fas fa-receipt"></i> {{ __('View Patent Transactions') }}
                                    </a>
                                    <a href="{{ route('patent.transactions.create', $application->id) }}"
                                        class="btn btn-primary">
                                        <i class="fas fa-plus"></i> {{ __('Add New Transaction') }}
                                    </a>
                                    <a href="{{ route('patent.reports.patent', $application->id) }}"
                                        class="btn btn-info">
                                        <i class="fas fa-chart-line"></i> {{ __('Patent Transaction Report') }}
                                    </a>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="d-grid gap-2">
                                    <a href="{{ route('acc-transactions.index', ['table' => 'pt_patent_tkts', 'id' => $application->id]) }}"
                                        class="btn btn-info">
                                        <i class="fas fa-chart-line"></i> {{ __('View All Transactions') }}
                                    </a>
                                    <a href="{{ route('acc-transactions.create', $application->id) }}?from_patent=true"
                                        class="btn btn-warning">
                                        <i class="fas fa-plus-circle"></i> {{ __('Add Legacy Transaction') }}
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Transaction Stats -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6>{{ __('Quick Stats') }}</h6>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="card bg-primary text-white">
                                            <div class="card-body text-center">
                                                <h6>{{ __('Total Transactions') }}</h6>
                                                <h4>{{ \Modules\Patent\Entities\PatentTransaction::where('patent_id', $application->id)->count() }}
                                                </h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-success text-white">
                                            <div class="card-body text-center">
                                                <h6>{{ __('Paid Amount') }}</h6>
                                                <h4>${{ number_format(\Modules\Patent\Entities\PatentTransaction::where('patent_id', $application->id)->where('status', 'paid')->sum('amount_usd'), 2) }}
                                                </h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-warning text-white">
                                            <div class="card-body text-center">
                                                <h6>{{ __('Pending') }}</h6>
                                                <h4>${{ number_format(\Modules\Patent\Entities\PatentTransaction::where('patent_id', $application->id)->where('status', 'pending')->sum('amount_usd'), 2) }}
                                                </h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="card bg-info text-white">
                                            <div class="card-body text-center">
                                                <h6>{{ __('Approved') }}</h6>
                                                <h4>${{ number_format(\Modules\Patent\Entities\PatentTransaction::where('patent_id', $application->id)->where('status', 'approved')->sum('amount_usd'), 2) }}
                                                </h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <div class="modal fade" id="createRequestModal" tabindex="-1" aria-labelledby="createRequestModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <form id="createRequestForm">
                @csrf
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">{{ __('Create New Request') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label>{{ __('Type') }}</label>
                            <input type="text" name="type" class="form-control" required>
                            <input type="hidden" name="id_type" value="{{ $application->id }}">
                        </div>
                        <div class="mb-3">
                            <label>{{ __('Name') }}</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>{{ __('Email') }}</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>{{ __('Phone') }}</label>
                            <input type="text" name="phone" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>{{ __('Subject') }}</label>
                            <input type="text" name="subject" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>{{ __('Message') }}</label>
                            <textarea name="message" class="form-control" rows="4" required></textarea>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="submit" class="btn btn-success">{{ __('Send Request') }}</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    {{-- Select2 --}}
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(function() {
            $('.select2').select2({
                width: '100%',
                placeholder: "-- Select --",
                allowClear: true
            });

            $('#methode_select').on('change', function() {
                $('#dateTypeWrapper').toggle($(this).find(':selected').data('deadline') == 1);
            });
        });
    </script>

    <script>
        $('#createRequestForm').submit(function(e) {
            e.preventDefault();
            var form = $(this);
            $.ajax({
                url: "{{ route('patent.requests.store') }}",
                method: "POST",
                data: form.serialize(),
                success: function(res) {
                    $('#createRequestModal').modal('hide');
                    form[0].reset();
                    alert('تم الإرسال بنجاح');
                },
                error: function(xhr) {
                    alert('حصل خطأ أثناء الإرسال');
                }
            });
        });
    </script>
    <script>
        $(document).ready(function() {

            toggleFields();

            $('#route').on('change', function() {
                toggleFields();
            });

            function toggleFields() {
                const route = $('#route').val();

                // hide all
                $('.priority-fields, .pct-fields')
                    .hide();
           

                if (route === 'PCT') {
                    $('.pct-fields').show();
                } else if (route === 'Paris' || route === 'UtilityModel') {
                    $('.priority-fields').show();
                } else if (route === 'validation') {
                    $('.pct-fields').show();
                    $('.priority-fields').show();
                }
            }

        });
    </script>
@endpush
