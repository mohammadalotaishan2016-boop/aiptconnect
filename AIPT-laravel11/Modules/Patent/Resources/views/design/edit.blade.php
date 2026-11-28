@extends('patent::layouts.master')

@section('title', __('Edit Patent design'))

@section('content')
<div class="container mt-4">
    <form action="{{ route('patent.design.update', $application->id) }}" method="POST" enctype="multipart/form-data"
        class="card shadow rounded-3">
        @csrf
        @method('PUT')

        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
            <h5 class="mb-0">{{ __('Edit Patent design') }}</h5>

            <div class="d-flex align-items-center gap-2">
                @if(Auth::user()->department_id == 1 || Auth::user()->role_id == 1)
                <button class="btn btn-primary" type="button" data-bs-toggle="modal"
                    data-bs-target="#createRequestModal">
                    <i class="bi bi-plus-lg"></i> {{ __('Create Ticket') }}
                </button>

                <a href="{{ route('litigation.cases.create',['tktid' => $application->id, 'type' => 1, 'table_type' => 'pt_design_tkts']) }}"
                    class="btn btn-success">
                    <i class="bi bi-file-earmark-plus"></i> {{ __('Create Request') }}
                </a>
                @endif

                <!-- Copy to Clipboard Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="bi bi-clipboard"></i> {{ __('Copy ID') }}
                    </button>
                    <ul class="dropdown-menu p-3">
                        <li>
                            <input type="text" class="form-control form-control-sm mb-2" value="{{ $application->id }}"
                                id="textToCopy" readonly>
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
                $statuses = ['Active','Under
                filing','Closed','Transferred','Rejected','Inactive','Abandon','Inquiry','Filed','*****'];
                @endphp

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label>{{ __('design Status') }}</label>
                        <select name="application_status" class="form-control select2">
                            <option value="">{{ __('-- Select Status --') }}</option>
                            @foreach($statuses as $status)
                            <option value="{{ $status }}" {{ (old('application_status', $application->application_status
                                ?? '') == $status) ? 'selected' : '' }}>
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
                        @foreach($countries as $country)
                        <option value="{{ $country->id }}" @selected(in_array($country->id, $country_ids
                            ?? []))>
                            {{ $country->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label>{{ __('Service Type') }}</label>
                    <select name="services_fk[]" class="form-control select2" multiple>
                        @foreach($service_types as $service)

                        <option value="{{ $service->id }}" @selected(in_array($service->id, $service_types_ids ??
                            []))>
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
                        @foreach($applicants as $applicant)
                        <option value="{{ $applicant->id }}" @selected(in_array($applicant->id,
                            $applicant_ids ?? []))>
                            {{ $applicant->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label>{{ __('Procedure') }}</label>
                    <select name="procedure_id" class="form-control select2">
                        @foreach($procedures as $procedure)
                        <option value="{{ $procedure->id }}" @selected($application->procedure_id == $procedure->id)>
                            {{ $procedure->procedure_name }}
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
                        @foreach($clients as $client)
                        <option value="{{ $client->id }}" @selected(in_array($client->id, $client_ids ??
                            []))>
                            {{ $client->client_name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label>{{ __('Associate') }}</label>
                    <select name="associates_fks[]" class="form-control select2" multiple>
                        @foreach($associates as $associate)
                        <option value="{{ $associate->id }}" @selected(in_array($associate->id, $associates_fks
                            ?? []))>
                            {{ $associate->associate_name }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Country & Assigned Users --}}

            {{-- Title & Numbers --}}
            <div class="mb-3">
                <label>{{ __('Design Title') }}</label>
                <input type="text" name="application_title" class="form-control"
                    value="{{ $application->design_title }}">
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label>{{ __('Filing No') }}</label>
                    <input type="text" name="filing_no" class="form-control" value="{{ $application->filing_no }}">
                </div>
                <div class="col-md-6">
                    <label>{{ __('Filing Date') }}</label>
                    <input type="date" name="filing_date" class="form-control" value="{{ $application->filing_date }}">
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label>{{ __('Registration No (Granting No.)') }}</label>
                    <input type="text" name="registration_no" class="form-control" value="{{ $application->registration_no ?? '' }}">
                </div>
                <div class="col-md-6">
                    <label>{{ __('Registration Date (Granting Date)') }}</label>
                    <input type="date" name="registration_date" class="form-control" value="{{ $application->registration_date ?? '' }}">
                </div>
            </div>




            <div class="row g-3 mb-3">
                <div class="col-md-6"><label>{{ __('Client Ref') }}</label><input type="text" name="client_ref" class="form-control"
                        value="{{ $application->client_ref }}"></div>
                <div class="col-md-6"><label>{{ __('AIPT Ref') }}</label><input type="text" name="aipt_ref" class="form-control"
                        value="{{ $application->aipt_ref }}"></div>
            </div>

            {{-- <div class="mb-3"><label>{{ __('Annual Fees') }}</label><input type="number" step="0.01" name="annual_fees"
                    class="form-control" value="{{ $application->annual_fees }}"></div> --}}

            {{-- Status --}}
            {{-- <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label>{{ __('Status') }}</label>
                    <select name="main_methode_id" class="form-control select2" id="methode_select">
                        <option value="">{{ __('Select') }}</option>
                        @foreach($methods as $method)
                        <option value="{{ $method->id }}" data-deadline="{{ $method->has_deadline }}"
                            @selected($application->methode_id == $method->id)>
                            {{ $method->methode_name }}
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>


            <div id="dateTypeWrapper" class="mt-3" style="{{ $has_deadline ? '' : 'display:none;' }}">
                <h5 class="mb-3">{{ __('Deadline Tracker') }}</h5>
                @if (!empty($has_deadline))
                <div class="table-responsive">
                    <table class="table table-sm table-bordered text-center">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Country') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Filing Date') }}</th>
                                <th>{{ __('Deadline (Days)') }}</th>
                                <th>{{ __('Deadline Date') }}</th>
                                <th>{{ __('Remaining') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($has_deadline as $index => $dl)
                            <tr>


                                <input name="deadlines[{{ $index }}][id]" value="{{ $dl['id'] }}" hidden>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $dl['country'] }}</td>
                                <td>

                                    <select name="deadlines[{{ $index }}][methode_id]" class="form-control select2"
                                        id="methode_select">
                                        <option value="">{{ __('Select') }}</option>
                                        @foreach($methods as $method)
                                        <option value="{{ $method->id }}" data-deadline="{{ $method->has_deadline }}"
                                            @selected($application->methode_id == $method->id)>
                                            {{ $method->methode_name }}
                                        </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="date" name="deadlines[{{ $index }}][filing_date]" class="form-control"
                                        value="{{ $dl['filing_date'] }}">
                                </td>
                                <td>{{ $dl['deadline_value'] }}</td>
                                <td>
                                    <input type="date" name="deadlines[{{ $index }}][deadline_date]"
                                        class="form-control" value="{{ $dl['deadline_date'] }}">
                                </td>
                                <td>
                                    @if ($dl['remaining_days'] < 0) <span class="text-danger">{{ $dl['remaining_days']
                                        }} days ago</span>
                                        @elseif ($dl['remaining_days'] === 0)
                                        <span class="text-warning">{{ __('Today') }}</span>
                                        @else
                                        <span class="text-success">{{ $dl['remaining_days'] }} days left</span>
                                        @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="alert alert-info">{{ __('No deadline records found.') }}</div>
                @endif
            </div>--}}


            <div class="row">
                @foreach ($country_details as $country)
                <div class="col-md-3 mb-3">
                    <div class="card shadow-sm border-primary h-100">
                        <div class="card-body text-center">

                            {{-- عرض اسم الدولة --}}
                            <h5 class="card-title">
                                <a href="{{ route('patent.design.country-details.edit', $country->id) }}"
                                    class="badge bg-warning text-dark text-decoration-none">
                                    {{ \DB::table('pt_countries')->where('id', $country->country_id)->value('name') }}
                                </a>
                            </h5>

                        </div>
                    </div>
                </div>
                @endforeach
            </div>




            {{-- Attachment & Comments --}}
            <div class="mt-4">
                <label>{{ __('Comment (EN)') }}</label>
                <input type="text" name="patent_comment" class="form-control mb-2">

                <label>{{ __('Attachment') }}</label>
                <input type="file" name="attach" class="form-control mb-3">
            </div>
            @if($pt_deadline && count($pt_deadline))
            <div class="card mt-5 shadow-sm">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">{{ __('design History Deadline') }}</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light text-center">
                            <tr>
                                <th>{{ __('Deadline Comment') }}</th>
                                <th>{{ __('Deadline Date') }}</th>
                                <th>{{ __('Remaining Days') }}</th> {{-- ✅ العمود الجديد --}}
                                <th>{{ __('Created At') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pt_deadline as $index => $deadline)
                            @php
                            $remainingDays = (int) \Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($deadline->date),
                            false);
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
            @endif




            @if($histories && count($histories))
            <div class="card mt-5 shadow-sm">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0">{{ __('design History') }}</h5>
                </div>
                <div class="card-body p-0">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light text-center">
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
                                    @if($history->file_path)
                                    <a href="{{ asset('PT_files/'.$history->file_path) }}" target="_blank">{{ __('View') }}</a>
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
            @endif

        </div>

        @if(Auth::user()->department_id==1 ||Auth::user()->role_id==1 )
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">{{ __('Update design') }}</button>
            <a href="{{ route('patent.design.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            @endif
        </div>

    </form>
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
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(function () {
            $('.select2').select2({ width: '100%',placeholder: "-- Select --",
    allowClear: true });

            $('#methode_select').on('change', function () {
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
@endpush