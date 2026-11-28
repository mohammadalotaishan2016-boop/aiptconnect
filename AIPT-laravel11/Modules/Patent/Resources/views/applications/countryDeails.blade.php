@extends('patent::layouts.master')
@php
    $countryName = $countries->firstWhere('id', $countryDetails->country_id)->name ?? '';
@endphp

@section('title', "Edit $countryName Detail")

@section('content')


    <div class="container mt-4">
        <div class="card shadow rounded-3">

<div class="card border-primary shadow-sm">
    <div class="card-body p-3">

        @if($countryDetails->verify == 1)

            <div class="d-flex align-items-center mb-3">
                <span class="badge bg-primary fs-6 px-3 py-2">
                    <i class="fas fa-check-circle me-1"></i>
                    {{ __('Verified') }}
                </span>
            </div>

            <div class="small text-muted">
                <div class="mb-2">
                    <i class="fas fa-user text-primary me-2"></i>
                    <strong>Verified By:</strong>
                    {{ $countryDetails->verify_user }}
                </div>

                <div>
                    <i class="fas fa-calendar-alt text-primary me-2"></i>
                    <strong>Date:</strong>
                    {{ \Carbon\Carbon::parse($countryDetails->verify_at)->format('d/m/Y h:i A') }}
                </div>
            </div>

        @else

    @can('pt-applicant-verify')
        <form action="{{ route('patent.applications.verify', $countryDetails->id) }}" method="POST">
            @csrf

            <button class="btn btn-primary w-100">
                <i class="fas fa-check-circle me-1"></i>
                {{ __('Verify Application') }}
            </button>
        </form>

    @endcan

@endif

    </div>
</div>

            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h4 class="mb-0">
                    @if (isset($parentCountryDetail))
                        <span class="badge bg-warning me-2">{{ __('Sub-Application') }}</span>
                    @endif
                    Edit Ticket -
                    <strong>{{ __('Country:') }}</strong> {{ $countries->firstWhere('id', $countryDetails->country_id)->name ?? '' }} |
                    <strong>{{ __('AIPT Ref:') }}</strong> {{ $application->aipt_ref ?? $countryDetails->aipt_ref ?? '-' }} |
                    <strong>{{ __('Client Ref:') }}</strong> {{ $application->client_ref ?? $countryDetails->client_ref ?? '-' }} |
                    <strong>{{ __('Title:') }}</strong> {{ $application->application_title ?? '-' }}
                    @if (isset($parentCountryDetail))
                        | <strong>Parent:</strong>
                        {{ $countries->firstWhere('id', $parentCountryDetail->country_id)->name ?? '' }}
                    @endif
                </h4>

                <div class="d-flex gap-2">
                    @can('secretary-ticket-create')
                        <a href="{{ route('secretary.tickets.create', ['related_type' => 'patent_country_detail', 'related_id' => $countryDetails->id]) }}"
                            class="btn btn-warning btn-sm" title="{{ __('Create secretary ticket for this country / sub-application') }}">
                            <i class="fas fa-plus-circle me-1"></i> {{ __('Secretary Ticket') }}
                        </a>
                    @endcan
                    @if (isset($parentCountryDetail))
                        <a href="{{ route('patent.applications.country-details.edit', $parentCountryDetail->id) }}"
                            class="btn btn-light btn-sm">
                            <i class="fas fa-level-up-alt me-1"></i> {{ __('Parent') }}
                        </a>
                    @elseif (!empty($application->id))
                        <a href="{{ route('patent.applications.edit', $application->id) }}" class="btn btn-light btn-sm">
                            <i class="fas fa-level-up-alt me-1"></i> {{ __('Main Application') }}
                        </a>
                    @endif
                    <button type="button" class="btn btn-light btn-sm " onclick="window.history.back();">
                        <i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}
                    </button>
                </div>
            </div>

            @if (!empty($orphanedParentPatent))
                <div class="alert alert-warning m-3 mb-0">
                    <i class="fas fa-exclamation-triangle me-1"></i>
                    {{ __('Parent patent application is missing (deleted or never linked). You can still edit this country designation; Annual Fees / Transactions need a valid main application.') }}
                    <span class="text-muted small d-block mt-1">
                        table_type={{ $countryDetails->table_type }} · table_id={{ $countryDetails->table_id }}
                    </span>
                </div>
            @endif

            <form action="{{ route('patent.applications.countrydetails.update', $countryDetails->id) }}" method="POST"
                enctype="multipart/form-data">

                @csrf
                <div class="card-body row">

                    <div class="col-12">
                        @include('patent::applications.partials.secretary-related-tickets', [
                            'application' => $application,
                            'countryDetails' => $countryDetails,
                        ])
                    </div>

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

                            <div class="col-md-6">
                                <label>{{ __('Application Status') }}</label>
                                <select name="application_status" class="form-control ">
                                    <option value="">{{ __('-- Select Status --') }}</option>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}"
                                            {{ old('application_status', $countryDetails->application_status ?? '') == $status ? 'selected' : '' }}>
                                            {{ $status }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            



                    @php
                        // Values must match the pt_country_details_tkts.route enum
                        $designationRouteOptions = [
                            'PCT' => __('PCT'),
                            'Regular' => __('Regular'),
                            'Validation' => __('Validation'),
                            'Local' => __('Local'),
                            'Other' => __('Other'),
                        ];
                        $effectiveRoute = \Modules\Patent\Support\OfficialFeeRuleContext::forCountryDetail($countryDetails)['route'] ?? null;
                    @endphp
                    <div class="col-md-4 mt-3"> <label for="route" class="form-label">{{ __('Route') }}</label>
                        <select name="route" id="route" class="form-control">
                            <option value="">{{ __('-- Select Route --') }}</option>
                            @foreach ($designationRouteOptions as $routeValue => $routeLabel)
                                <option value="{{ $routeValue }}" @selected(old('route', $countryDetails->route) === $routeValue)>{{ $routeLabel }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            @if (empty($countryDetails->route) && $effectiveRoute)
                                {{ __('Not set — annual fee rules use the main application route:') }} <strong>{{ $effectiveRoute }}</strong>
                            @elseif (empty($countryDetails->route))
                                {{ __('Not set — annual fee rule cases that depend on route will not match.') }}
                            @else
                                {{ __('Used by Official Fee Rules cases to pick the due-date calculation.') }}
                            @endif
                        </div>
                    </div>

                    @if (\Illuminate\Support\Facades\Schema::hasColumn('pt_country_details_tkts', 'applicant_type'))
                        <div class="col-md-4 mt-3">
                            <label for="applicant_type" class="form-label">{{ __('Applicant Type') }}</label>
                            <select name="applicant_type" id="applicant_type" class="form-control">
                                <option value="">{{ __('Not set (uses Corporate fees)') }}</option>
                                <option value="corporate" @selected(old('applicant_type', $countryDetails->applicant_type ?? '') === 'corporate')>{{ __('Corporate') }}</option>
                                <option value="individual" @selected(old('applicant_type', $countryDetails->applicant_type ?? '') === 'individual')>{{ __('Individual') }}</option>
                            </select>
                            <div class="form-text">{{ __('Selects which Official Fee Rules schedule applies to annual fees.') }}</div>
                        </div>
                    @endif

                    <div class="col-md-4 mt-3">
                        <label for="client_ref" class="form-label">{{ __('Client Ref') }}</label>
                        <input type="text" name="client_ref" class="form-control"
                            value="{{ $countryDetails->client_ref }}">
                    </div>

                    <div class="col-md-4 mt-3">
                        <label for="aipt_ref" class="form-label">{{ __('AIPT Ref') }}</label>
                        <input type="text" name="aipt_ref" class="form-control" value="{{ $countryDetails->aipt_ref }}">
                    </div>


                    @php
                        $selectedAssociates = DB::table('pt_associates_fks')
                            ->where('table_type', 'pt_country_details_tkts')
                            ->where('table_id', $countryDetails->id)
                            ->pluck('associate_id')
                            ->toArray();
                    @endphp

                    <div class="col-md-4 mt-3">
                        <label>{{ __('Associate') }}</label>
                        <select name="associates_fks[]" class="form-control select2" multiple>
                            @foreach ($associates as $associate)
                                <option value="{{ $associate->id }}" @selected(in_array($associate->id, $selectedAssociates ?? []))>
                                    {{ $associate->associate_name ?? 'N/A' }}
                                </option>
                            @endforeach
                        </select>
                    </div>





                    <div class="col-md-6 mt-3">
                        <label for="pct_no" class="form-label">

                            @if (old('route', $application->route ?? '') == 'validation')
                                EP Filing No
                            @else
                                PCT No
                            @endif




                        </label>
                        <input type="text" name="pct_no" class="form-control"
                            value="{{ old('pct_no', $application->pct_no ?? $countryDetails->pct_no) }}">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="pct_date" class="form-label">

                            @if (old('route', $application->route ?? '') == 'validation')
                                EP Filing Date
                            @else
                                PCT Date
                            @endif

                        </label>
                        <input type="date" name="pct_date" class="form-control"
                            value="{{ old('pct_date', $application->pct_date ?? $countryDetails->pct_date) }}">
                    </div>
                    @if (old('route', $application->route ?? '') == 'validation')
                    @else
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label>{{ __('Filing No') }}</label>
                                <input type="text" name="filing_no" class="form-control"
                                    value="{{ old('filing_no', $countryDetails->filing_no) }}">
                            </div>
                            <div class="col-md-6">
                                <label>{{ __('Filing Date') }}</label>
                                <input type="date" name="filing_date" class="form-control"
                                    value="{{ old('filing_date', $countryDetails->filing_date) }}">
                            </div>
                        </div>
                    @endif

                    {{-- Grant / publication / national-phase dates (used by official fee due-date engine) --}}
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label>{{ __('Granting No.') }}</label>
                            <input type="text" name="grant_no" class="form-control"
                                value="{{ old('grant_no', $countryDetails->grant_no ?? '') }}"
                                placeholder="{{ __('Granting No.') }}">
                        </div>
                        <div class="col-md-6">
                            <label>{{ __('Granting Date') }}</label>
                            <input type="date" name="grant_date" class="form-control"
                                value="{{ old('grant_date', $countryDetails->grant_date ?? '') }}">
                            <div class="form-text">{{ __('Used when official fee rules are based on grant / registration date.') }}</div>
                        </div>
                        <div class="col-md-6">
                            <label>{{ __('Publication Date') }}</label>
                            <input type="date" name="publication_date" class="form-control"
                                value="{{ old('publication_date', $countryDetails->publication_date ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label>{{ __('National Phase Entry Date') }}</label>
                            <input type="date" name="national_phase_entry_date" class="form-control"
                                value="{{ old('national_phase_entry_date', $countryDetails->national_phase_entry_date ?? '') }}">
                        </div>
                    </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label>
                                    @if (old('route', $application->route ?? '') == 'validation')
                                        EP Publication No
                                    @else
                                        Priority No
                                    @endif
                                </label>
                                <input type="text" name="Periority_no" class="form-control"
                                    value="{{ old('Periority_no', $application->priority_no ?? $countryDetails->priority_no) }}">
                            </div>
                            <div class="col-md-6">
                                <label>
                                    @if (old('route', $application->route ?? '') == 'validation')
                                        EP Publication Date
                                    @else
                                        Priority Date
                                    @endif
                                </label>
                                <input type="date" name="Periority_date" class="form-control"
                                    value="{{ old('Periority_date', $application->priority_date ?? $countryDetails->priority_date) }}">
                            </div>
                        </div>
                        <div class="row mt-4">

                            {{-- Extra Priorities --}}
                            <div class="col-md-12">
                                <div class="card shadow-sm">
                                    <div class="card-body">

                                        <h5 class="mb-3">{{ __('Extra Priorities') }}</h5>

                                        <div id="extraPrioritiesContainer">
                                            @php
                                                $extraPriorities = json_decode(
                                                    $countryDetails->priority_extra ?? '[]',
                                                    true,
                                                );
                                            @endphp

                                            @foreach ($extraPriorities as $index => $priority)
                                                <div class="row align-items-center g-2 mb-2 priority-row">

                                                    <div class="col-md-5">
                                                        <input type="text"
                                                            name="priority_extra[{{ $index }}][no]"
                                                            class="form-control" placeholder="{{ __('Priority No') }}"
                                                            value="{{ $priority['no'] ?? '' }}">
                                                    </div>

                                                    <div class="col-md-5">
                                                        <input type="date"
                                                            name="priority_extra[{{ $index }}][date]"
                                                            class="form-control" value="{{ $priority['date'] ?? '' }}">
                                                    </div>

                                                    <div class="col-md-2 text-center">
                                                        <button type="button"
                                                            class="btn btn-danger btn-sm remove-priority">
                                                            🗑
                                                        </button>
                                                    </div>

                                                </div>
                                            @endforeach
                                        </div>

                                        <button type="button" id="addPriorityBtn"
                                            class="btn btn-outline-primary btn-sm mt-3">
                                            ➕ Add Priority
                                        </button>

                                    </div>
                                </div>
                            </div>

                        </div>

                        {{-- Procedure --}}
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">{{ __('Procedure') }}</label>
                                <select name="methode_id" class="form-control select2" id="methode_select">
                                    <option value="">{{ __('Select') }}</option>
                                    @foreach ($methods as $method)
                                        <option value="{{ $method->id }}" data-deadline="{{ $method->has_deadline }}"
                                            @selected($countryDetails->methode_id == $method->id)>
                                            {{ $method->methode_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label>{{ __('Status') }}</label>
                                <select name="procedure_id" class="form-control select2" id="procedure_select">
                                    <option value="">{{ __('Select') }}</option>
                                    @if ($countryDetails->methode_id)
                                        @php
                                            $procedures = DB::table('pt_procedures')
                                                ->where('method_id', $countryDetails->methode_id)
                                                ->get();
                                        @endphp
                                        @foreach ($procedures as $procedure)
                                            <option value="{{ $procedure->id }}" @selected($countryDetails->procedure_id == $procedure->id)>
                                                {{ $procedure->procedure_name }}
                                            </option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>

                        @if (isset($stepLogs) && $stepLogs->count())
                            <div class="card mt-4 shadow-sm border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Procedure & Status History (Steps)</h5>
                                </div>
                                <div class="card-body p-0">
                                    <div style="max-height: 300px; overflow-y: auto;">
                                        <table class="table table-hover table-striped mb-0">
                                            <thead class="table-dark sticky-top">
                                                <tr>
                                                    <th>{{ __('User') }}</th>
                                                    <th>{{ __('Old Procedure') }}</th>
                                                    <th>{{ __('New Procedure') }}</th>
                                                    <th>{{ __('Old Status') }}</th>
                                                    <th>{{ __('New Status') }}</th>
                                                    <th>{{ __('Date') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($stepLogs as $log)
                                                    <tr>
                                                        <td><span class="badge bg-info text-dark">{{ $log->user_name }}</span></td>
                                                        <td class="text-muted">{{ $log->old_methode_name ?? 'None' }}</td>
                                                        <td class="fw-bold text-primary">{{ $log->new_methode_name ?? 'None' }}</td>
                                                        <td class="text-muted">{{ $log->old_procedure_name ?? 'None' }}</td>
                                                        <td class="fw-bold text-success">{{ $log->new_procedure_name ?? 'None' }}</td>
                                                        <td>{{ \Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i') }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="row g-3 mb-3">
                            <div class="col-md-12 mt-3" id="dateTypeWrapper" style="display: none;">
                                <label> {{ __('Status Date Type') }}</label>
                                <select class="form-control" id="date_type_select" name="date_type">
                                    <option value=""></option>
                                    <option value="pct">


                                        @if (old('route', $countryDetails->route ?? '') == 'Validation')
                                            EP Filing Date
                                        @else
                                            PCT Date
                                        @endif


                                    </option>
                                    <option value="Periority">
                                        @if (old('route', $countryDetails->route ?? '') == 'Validation')
                                            EP Publication Date
                                        @else
                                            Priority Date
                                        @endif
                                    </option>
                                    <option value="manual">{{ __('Manual') }} </option>
                                </select>
                            </div>

                            <div class="col-md-12 mt-3" id="manualDateInput" style="display: none;">
                                <label> {{ __('Date') }}</label>
                                <input type="date" class="form-control" name="manual_date">
                            </div>

                        </div>


                        <div id="deadlineTrackerWrapper" class="mt-3" style="{{ $has_deadline ? '' : 'display:none;' }}">
                            <h5 class="mb-3">{{ __('Deadline Tracker') }}</h5>
                            @if (!empty($has_deadline))
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered text-center">
                                        <thead class="table-light">
                                            <tr>
                                                <th>#</th>
                                                <th>{{ __('Country') }}</th>
                                                <th>{{ __('Type Date') }}</th>
                                                <th> {{ __('Date') }}</th>

                                                <th>{{ __('Deadline (Days)') }}</th>
                                                <th>{{ __('Deadline Date') }}</th>
                                                <th>{{ __('Remaining') }}</th>
                                                <th>{{ __('Done') }}</th>
                                                <th>{{ __('Done BY') }}</th><!-- جديد -->
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($has_deadline as $index => $dl)
                                                <tr>


                                                    <input name="deadlines[{{ $index }}][id]"
                                                        value="{{ $dl['id'] }}" hidden>
                                                    <td>{{ $index + 1 }}</td>
                                                    <td>{{ $dl['country'] }}</td>
                                                    <td>{{ $dl['filing_type'] }}</td>
                                                    <td>{{ $dl['filing_date'] }}</td>

                                                    <td>{{ $dl['deadline_value'] }}</td>
                                                    <td>
                                                        <input type="date"
                                                            name="deadlines[{{ $index }}][deadline_date]"
                                                            class="form-control" value="{{ $dl['deadline_date'] }}">
                                                    </td>
                                                    <td>
                                                        @if ($dl['is_done'])
                                                            <span class="badge bg-secondary">{{ __('Done') }}</span>
                                                        @elseif ($dl['remaining_days'] < 0)
                                                            <span class="text-danger">{{ $dl['remaining_days'] }} days
                                                                ago</span>
                                                        @elseif ($dl['remaining_days'] === 0)
                                                            <span class="text-warning">{{ __('Today') }}</span>
                                                        @else
                                                            <span class="text-success">{{ $dl['remaining_days'] }} days
                                                                left</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if (!$dl['is_done'])
                                                            <input type="checkbox" data-id="{{ $dl['id'] }}"
                                                                class="mark-done-checkbox"
                                                                {{ $dl['is_done'] ? 'checked' : '' }}>
                                                        @else
                                                            <input type="checkbox" checked disabled>
                                                        @endif
                                                    </td>

                                                    <td>


                                                        @if ($dl['done_by'])
                                                            {{ \App\Models\User::find($dl['done_by'])->name ?? 'Unknown' }}
                                                        @else
                                                            —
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
                        </div>





                        <br><br><br>
                        <div class="col-md-12">
                            <h4
                                style="margin-top: 30px; margin-bottom: 10px; font-weight: bold; border-bottom: 2px solid #ccc; padding-bottom: 5px;">
                                📎 Review Attachments
                            </h4>

                            <!-- 🔧 حقل إضافة مرفق -->
                            <div style="margin-bottom: 20px; display: flex; gap: 10px;">
                                <input type="text" id="newAttachmentKey" placeholder="أدخل اسم المرفق الجديد..."
                                    style="padding: 8px 12px; border: 1px solid #ccc; border-radius: 5px; flex: 1;">
                                <button type="button" onclick="addAttachment()"
                                    style="padding: 8px 16px; background-color: #007bff; color: white; border: none; border-radius: 5px;">
                                    ➕ إضافة
                                </button>
                            </div>

                            <!-- ✅ عناصر المرفقات -->
                            <div id="attachmentContainer" style="display: flex; flex-wrap: wrap; gap: 15px;">
                                @php
                                    $first = $countryDetails;
                                    $attachments = json_decode($first->attachment ?? '{}', true);
                                @endphp

                                @foreach ($attachments as $key => $value)
                                    @php
                                        $color = $value ? '#28a745' : '#dc3545';
                                    @endphp

                                    <div class="attachment-item" data-key="{{ $key }}"
                                        style="background-color: {{ $color }}; padding: 10px 15px; border-radius: 8px; min-width: 160px;">

                                        <!-- 🟡 تأكيد إرسال القيمة حتى لو مش متحدد -->
                                        <input type="hidden" name="attachment[{{ $key }}]" value="0">

                                        <label
                                            style="color: white; font-weight: bold; display: flex; align-items: center;">
                                            <input type="checkbox" name="attachment[{{ $key }}]" value="1"
                                                {{ $value ? 'checked' : '' }} style="margin-right: 8px;">
                                            {{ strtoupper($key) }}
                                        </label>

                                        <button type="button" onclick="removeAttachment(this)"
                                            style="margin-top: 5px; background-color: transparent; border: none; color: white; font-size: 18px;">
                                            ❌
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                        </div>



                        <div class="mt-4">
                            <label>{{ __('Comment (EN)') }}</label>
                            <input type="text" name="patent_comment" class="form-control mb-2">

                            <label>{{ __('Attachment') }}</label>
                            <input type="file" name="attach" class="form-control mb-3">
                        </div>
@if ($notes && $notes->count())
    <div class="card mt-5 shadow-sm">
        <div class="card-header bg-secondary text-white">
            <h5 class="mb-0">{{ __('Notes') }}</h5>
        </div>

        <div class="card-body p-0">
            <div style="max-height: 350px; overflow-y: auto;">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light text-center sticky-top">
                        <tr>
                            <th>#</th>
                            <th>{{ __('Comment') }}</th>
                            <th>{{ __('Added By') }}</th>
                            <th>{{ __('File') }}</th>
                            <th>{{ __('Created At') }}</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($notes as $index => $note)
                            <tr>
                                <td>{{ $index + 1 }}</td>

                                <td>{{ $note->comment }}</td>

                                <td>{{ $note->added_by_name ?? 'N/A' }}</td>

                                <td>
                                    @if ($note->file_path)
                                        <a href="{{ asset('public/PT_files/' . $note->file_path) }}"
                                           target="_blank">
                                            {{ __('View') }}
                                        </a>
                                    @else
                                        {{ __('No file') }}
                                    @endif
                                </td>

                                <td>
                                    {{ \Carbon\Carbon::parse($note->created_at)->format('Y-m-d') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
                        @if ($histories && $histories->count())
                            <div class="card mt-5 shadow-sm">
                                <div class="card-header bg-secondary text-white">
                                    <h5 class="mb-0">{{ __('Application History') }}</h5>
                                </div>

                                <div class="card-body p-0">

                                    {{-- SCROLL CONTAINER --}}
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
                                                        <td>{{ $histories->firstItem() + $index }}</td>
                                                        <td>{{ $history->type }}</td>
                                                        <td>{{ $history->comment }}</td>
                                                        <td>{{ $history->added_by_name ?? 'N/A' }}</td>
                                                        <td>
                                                            @if ($history->file_path)
                                                                <a href="{{ asset('public/PT_files/' . $history->file_path) }}"
                                                                    target="_blank">{{ __('View') }}</a>
                                                            @else
                                                                No file
                                                            @endif
                                                        </td>
                                                        <td>{{ \Carbon\Carbon::parse($history->created_at)->format('Y-m-d') }}
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    {{-- Pagination --}}
                                    <div class="mt-3 px-3">
                                        {{ $histories->withQueryString()->links() }}
                                    </div>

                                </div>
                            </div>
                        @endif

                        @if (!empty($application->id))
                        <!-- Transaction Management Section -->
                        <div class="card mt-4 shadow">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="fas fa-receipt me-2"></i>{{ __('Transaction Management') }}</h5>
                            </div>
                            <div class="card-body">
                                @php
                                    // Get transactions for this specific country detail
                                    $countryDetailTransactions = \Modules\Patent\Entities\PatentTransaction::where('patent_id', $application->id)
                                        ->where('country_detail_id', $countryDetails->id)
                                        ->get();
                                    
                                    // Count statistics
                                    $totalTransactions = $countryDetailTransactions->count();
                                    $paidAmount = $countryDetailTransactions->where('status', 'paid')->sum('amount_usd');
                                    $pendingAmount = $countryDetailTransactions->where('status', 'pending')->sum('amount_usd');
                                @endphp
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <div class="d-grid gap-2">
                                            <a href="{{ route('patent.transactions.index', $application->id) }}?country_detail_id={{ $countryDetails->id }}"
                                                class="btn btn-success">
                                                <i class="fas fa-receipt"></i> {{ __('View Transactions for this Country') }}
                                            </a>
                                            <a href="{{ route('patent.transactions.create', $application->id) }}?country_detail_id={{ $countryDetails->id }}"
                                                class="btn btn-primary">
                                                <i class="fas fa-plus"></i> {{ __('Add New Transaction') }}
                                            </a>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-grid gap-2">
                                            <a href="{{ route('patent.transactions.index', $application->id) }}"
                                                class="btn btn-info">
                                                <i class="fas fa-list"></i> {{ __('View All Patent Transactions') }}
                                            </a>
                                            <a href="{{ route('acc-transactions.index', ['table' => 'pt_country_details_tkts', 'id' => $countryDetails->id]) }}"
                                                class="btn btn-warning">
                                                <i class="fas fa-chart-line"></i> {{ __('View Legacy Transactions') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <!-- Quick Stats -->
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="card bg-primary text-white">
                                            <div class="card-body text-center py-2">
                                                <h6 class="mb-0">{{ __('Total Transactions') }}</h6>
                                                <h4 class="mb-0">{{ $totalTransactions }}</h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-success text-white">
                                            <div class="card-body text-center py-2">
                                                <h6 class="mb-0">{{ __('Paid Amount') }}</h6>
                                                <h4 class="mb-0">${{ number_format($paidAmount, 2) }}</h4>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="card bg-warning text-dark">
                                            <div class="card-body text-center py-2">
                                                <h6 class="mb-0">{{ __('Pending Amount') }}</h6>
                                                <h4 class="mb-0">${{ number_format($pendingAmount, 2) }}</h4>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                @if($countryDetailTransactions->count() > 0)
                                <!-- Recent Transactions Table -->
                                <div class="mt-3">
                                    <h6><i class="fas fa-clock me-1"></i> {{ __('Recent Transactions') }}</h6>
                                    <div style="max-height: 200px; overflow-y: auto;">
                                        <table class="table table-sm table-bordered table-hover mb-0">
                                            <thead class="table-light sticky-top">
                                                <tr>
                                                    <th>{{ __('Ref No') }}</th>
                                                    <th>{{ __('Date') }}</th>
                                                    <th>{{ __('Amount') }}</th>
                                                    <th>{{ __('Status') }}</th>
                                                    <th>{{ __('Action') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($countryDetailTransactions->take(5) as $txn)
                                                <tr>
                                                    <td>{{ $txn->reference_no }}</td>
                                                    <td>{{ $txn->transaction_date ? $txn->transaction_date->format('Y-m-d') : '-' }}</td>
                                                    <td>{{ $txn->currency }} {{ number_format($txn->amount, 2) }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ $txn->status == 'paid' ? 'success' : ($txn->status == 'pending' ? 'warning' : 'secondary') }}">
                                                            {{ ucfirst($txn->status) }}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('patent.transactions.show', [$application->id, $txn->id]) }}" 
                                                           class="btn btn-sm btn-info" title="{{ __('View') }}">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Annual Fees Management Section -->
                        @php
                            $annualFeesQuery = DB::table('pt_annual_fee_deadlines')
                                ->where('patent_id', $application->id)
                                ->where('country_id', $countryDetails->country_id);
                            // Own designation first; include legacy rows (null country_detail_id) only on main-level details
                            if (\Illuminate\Support\Facades\Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
                                if ($countryDetails->table_type === 'pt_patent_tkts') {
                                    $annualFeesQuery->where(function ($q) use ($countryDetails) {
                                        $q->where('country_detail_id', $countryDetails->id)
                                            ->orWhereNull('country_detail_id');
                                    });
                                } else {
                                    $annualFeesQuery->where('country_detail_id', $countryDetails->id);
                                }
                            }
                            $annualFees = $annualFeesQuery->orderBy('fee_year')->get();
                            $isNestedSubApp = $countryDetails->table_type === 'pt_country_details_tkts';
                            $paidYears = $annualFees->where('status', 'paid')->pluck('fee_year')->toArray();
                            $pendingYears = $annualFees
                                ->whereIn('status', ['pending', 'overdue'])
                                ->pluck('fee_year')
                                ->toArray();
                            $maxPaidYear = count($paidYears) > 0 ? max($paidYears) : 0;
                            $totalPaid = $annualFees->where('status', 'paid')->sum('total_amount_due');
                            $totalPending = $annualFees
                                ->whereIn('status', ['pending', 'overdue'])
                                ->sum('total_amount_due');
                            $overdueCount = $annualFees->where('status', 'overdue')->count();
                            $currentCountryName =
                                $countries->firstWhere('id', $countryDetails->country_id)->name ?? 'Unknown';

                            // Same context + rule selection as AnnualFeeManagementService (applicant type, route, divisional, parent PCT/priority)
                            $feeDateContext = \Modules\Patent\Support\OfficialFeeRuleContext::forCountryDetail($countryDetails);
                            $designationApplicantType = $feeDateContext['applicant_type'] ?? null;
                            $officialFeeRulesByYear = \Modules\Patent\Support\OfficialFeeRuleContext::rulesByYear(
                                (int) $countryDetails->country_id,
                                $designationApplicantType
                            );

                            // Project upcoming years from Official Fee Rules even when no deadline row exists yet
                            $existingFeeYears = $annualFees->pluck('fee_year')->map(fn ($y) => (int) $y)->all();
                            $upcomingFeeProjections = collect();
                            foreach ($officialFeeRulesByYear as $feeYear => $ruleRow) {
                                $feeYear = (int) $feeYear;
                                if ($feeYear < 1 || $feeYear > 20 || in_array($feeYear, $existingFeeYears, true)) {
                                    continue;
                                }
                                $dueDate = null;
                                $graceFromRule = null;
                                $caseLabel = null;
                                try {
                                    $dueRules = $ruleRow->due_date_rules ?? null;
                                    if (is_string($dueRules)) {
                                        $dueRules = json_decode($dueRules, true) ?: [];
                                    }
                                    $calc = \Modules\Patent\Support\OfficialFeeDueDateCalculator::calculate(
                                        $feeYear,
                                        is_array($dueRules) ? $dueRules : null,
                                        $feeDateContext,
                                        $ruleRow->due_date_month ? (int) $ruleRow->due_date_month : null
                                    );
                                    $dueDate = $calc['due_date'] ?? null;
                                    $graceFromRule = $calc['grace_period_end'] ?? null;
                                    $caseLabel = ($calc['case']['index'] ?? null) !== null ? $calc['case']['label'] : null;
                                } catch (\Throwable $e) {
                                    $dueDate = null;
                                }
                                if (! $dueDate) {
                                    continue;
                                }
                                $windows = \Modules\Patent\Support\OfficialFeePenaltyCalculator::paymentWindows(
                                    $dueDate,
                                    $ruleRow->due_date_rules ?? null,
                                    $ruleRow->penalty_rules ?? null,
                                    $graceFromRule,
                                    $feeDateContext
                                );
                                $upcomingFeeProjections->push((object) [
                                    'case_label' => $caseLabel,
                                    'fee_year' => $feeYear,
                                    'due_date' => $dueDate,
                                    'normal_period_start' => $windows['normal_period_start'] ?? null,
                                    'normal_period_end' => $windows['normal_period_end'] ?? null,
                                    'grace_period_end' => $windows['grace_period_end'] ?? null,
                                    'official_fee' => (float) ($ruleRow->official_fee ?? 0),
                                    'currency' => $ruleRow->currency ?? 'USD',
                                    'applicant_type' => $ruleRow->applicant_type ?? null,
                                    'rule_id' => $ruleRow->id ?? null,
                                ]);
                            }
                            $upcomingFeeProjections = $upcomingFeeProjections->sortBy('fee_year')->values();
                        @endphp

                        <div class="card mt-4 shadow-lg border-0"
                            style="background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 50%, #312e81 100%); border-radius: 20px; overflow: hidden;">
                            <div class="card-body p-4">
                                <!-- Header -->
                                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                                    <div class="d-flex align-items-center">
                                        <div class="p-3 rounded-circle me-3"
                                            style="background: linear-gradient(135deg, #f59e0b, #eab308); box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);">
                                            <i class="fas fa-coins fa-2x text-white"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-white mb-0 fw-bold">
                                                <i class="fas fa-flag me-2" style="color: #60a5fa;"></i>Annual Fees -
                                                {{ $currentCountryName }}
                                            </h4>
                                            <small class="text-white-50">
                                                @if ($isNestedSubApp)
                                                    {{ __('Separate fees for this sub-application — follows main patent, uses this designation’s filing/grant dates') }}
                                                @else
                                                    {{ __('Track renewal fees for this country designation') }}
                                                @endif
                                            </small>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('patent.official-fees.index') }}?country_id={{ $countryDetails->country_id }}"
                                            class="btn btn-outline-light btn-sm rounded-pill px-3"
                                            title="{{ __('Manage Official Fee Rules') }}">
                                            <i class="fas fa-cog me-1"></i> {{ __('Fee Rules') }}
                                        </a>
                                        <a href="{{ route('patent.annual-fees-management.index') }}?patent_id={{ $application->id }}&country_id={{ $countryDetails->country_id }}&country_detail_id={{ $countryDetails->id }}"
                                            class="btn btn-outline-light btn-sm rounded-pill px-3">
                                            <i class="fas fa-list me-1"></i> {{ __('All Fees') }}
                                        </a>
                                        <a href="{{ route('patent.annual-fees-management.dashboard') }}"
                                            class="btn btn-light btn-sm rounded-pill px-3">
                                            <i class="fas fa-tachometer-alt me-1"></i> {{ __('Dashboard') }}
                                        </a>
                                    </div>
                                </div>

                                <!-- 20-Year Visual Timeline -->
                                <div class="mb-4 p-3 rounded-3" style="background: rgba(255,255,255,0.05);">
                                    <div class="d-flex justify-content-between align-items-center mb-3">
                                        <span class="text-white fw-semibold"><i
                                                class="fas fa-calendar-alt me-2"></i>20-Year Renewal Timeline</span>
                                        <div class="d-flex gap-2">
                                            <span class="badge" style="background: #10b981;">{{ count($paidYears) }}
                                                Paid</span>
                                            <span class="badge" style="background: #f59e0b;">{{ count($pendingYears) }}
                                                Pending</span>
                                            @if ($overdueCount > 0)
                                                <span class="badge"
                                                    style="background: #ef4444; animation: pulse-badge 1.5s infinite;">{{ $overdueCount }}
                                                    Overdue!</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2 flex-wrap justify-content-center" id="yearTimeline">
                                        @for ($year = 1; $year <= 20; $year++)
                                            @php
                                                $feeRecord = $annualFees->firstWhere('fee_year', $year);
                                                $isPaid = in_array($year, $paidYears);
                                                $isPending = in_array($year, $pendingYears);
                                                $isOverdue = $feeRecord && $feeRecord->status === 'overdue';

                                                if ($isPaid) {
                                                    $bgStyle =
                                                        'background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);';
                                                    $icon = '✓';
                                                } elseif ($isOverdue) {
                                                    $bgStyle =
                                                        'background: linear-gradient(135deg, #ef4444, #dc2626); box-shadow: 0 4px 15px rgba(239, 68, 68, 0.4); animation: pulse-year 1.5s infinite;';
                                                    $icon = '!';
                                                } elseif ($isPending) {
                                                    $bgStyle =
                                                        'background: linear-gradient(135deg, #f59e0b, #d97706); box-shadow: 0 4px 15px rgba(245, 158, 11, 0.3);';
                                                    $icon = '⏳';
                                                } else {
                                                    $bgStyle =
                                                        'background: rgba(255,255,255,0.1); border: 2px dashed rgba(255,255,255,0.2);';
                                                    $icon = '';
                                                }

                                                $tooltip = $isPaid
                                                    ? "Year $year: PAID ✓"
                                                    : ($isOverdue
                                                        ? "Year $year: OVERDUE!"
                                                        : ($isPending
                                                            ? "Year $year: Pending Payment"
                                                            : "Year $year: Not yet due"));
                                                if ($feeRecord) {
                                                    $tooltip .= " | $" . number_format($feeRecord->total_amount_due, 0);
                                                }
                                            @endphp
                                            <div class="year-block position-relative" data-year="{{ $year }}"
                                                data-bs-toggle="tooltip" data-bs-placement="top"
                                                title="{{ $tooltip }}"
                                                style="width: 48px; height: 48px; {{ $bgStyle }} border-radius: 12px; display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: pointer; transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);"
                                                onclick="handleYearClick({{ $year }}, {{ $feeRecord ? $feeRecord->id : 'null' }})">
                                                <span class="text-white fw-bold"
                                                    style="font-size: 14px;">{{ $year }}</span>
                                                @if ($icon)
                                                    <span
                                                        style="font-size: 10px; margin-top: -2px;">{{ $icon }}</span>
                                                @endif
                                            </div>
                                        @endfor
                                    </div>

                                    <!-- Legend -->
                                    <div class="d-flex gap-4 justify-content-center mt-3 flex-wrap">
                                        <small class="text-white-50 d-flex align-items-center gap-1">
                                            <span
                                                style="display:inline-block;width:14px;height:14px;background:linear-gradient(135deg, #10b981, #059669);border-radius:4px;"></span>
                                            {{ __('Paid') }}
                                        </small>
                                        <small class="text-white-50 d-flex align-items-center gap-1">
                                            <span
                                                style="display:inline-block;width:14px;height:14px;background:linear-gradient(135deg, #f59e0b, #d97706);border-radius:4px;"></span>
                                            {{ __('Pending') }}
                                        </small>
                                        <small class="text-white-50 d-flex align-items-center gap-1">
                                            <span
                                                style="display:inline-block;width:14px;height:14px;background:linear-gradient(135deg, #ef4444, #dc2626);border-radius:4px;"></span>
                                            {{ __('Overdue') }}
                                        </small>
                                        <small class="text-white-50 d-flex align-items-center gap-1">
                                            <span
                                                style="display:inline-block;width:14px;height:14px;background:rgba(255,255,255,0.1);border:2px dashed rgba(255,255,255,0.3);border-radius:4px;"></span>
                                            {{ __('Future') }}
                                        </small>
                                    </div>
                                </div>

                                <!-- Stats Cards -->
                                <div class="row g-3 mb-4">
                                    <div class="col-6 col-md-3">
                                        <div class="h-100 p-3 rounded-3 text-center"
                                            style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(5, 150, 105, 0.1)); border: 1px solid rgba(16, 185, 129, 0.3);">
                                            <i class="fas fa-check-double fa-2x mb-2" style="color: #10b981;"></i>
                                            <h4 class="text-white mb-0 fw-bold">${{ number_format($totalPaid, 0) }}</h4>
                                            <small class="text-white-50">{{ __('Total Paid') }}</small>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="h-100 p-3 rounded-3 text-center"
                                            style="background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(217, 119, 6, 0.1)); border: 1px solid rgba(245, 158, 11, 0.3);">
                                            <i class="fas fa-hourglass-half fa-2x mb-2" style="color: #f59e0b;"></i>
                                            <h4 class="text-white mb-0 fw-bold">${{ number_format($totalPending, 0) }}
                                            </h4>
                                            <small class="text-white-50">{{ __('Pending') }}</small>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="h-100 p-3 rounded-3 text-center"
                                            style="background: linear-gradient(135deg, rgba(96, 165, 250, 0.2), rgba(59, 130, 246, 0.1)); border: 1px solid rgba(96, 165, 250, 0.3);">
                                            <i class="fas fa-trophy fa-2x mb-2" style="color: #60a5fa;"></i>
                                            <h4 class="text-white mb-0 fw-bold">Year
                                                {{ $maxPaidYear > 0 ? $maxPaidYear : '-' }}</h4>
                                            <small class="text-white-50">{{ __('Last Paid') }}</small>
                                        </div>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <div class="h-100 p-3 rounded-3 text-center"
                                            style="background: linear-gradient(135deg, rgba(167, 139, 250, 0.2), rgba(139, 92, 246, 0.1)); border: 1px solid rgba(167, 139, 250, 0.3);">
                                            <i class="fas fa-layer-group fa-2x mb-2" style="color: #a78bfa;"></i>
                                            <h4 class="text-white mb-0 fw-bold">{{ $annualFees->count() }}</h4>
                                            <small class="text-white-50">{{ __('Total Records') }}</small>
                                        </div>
                                    </div>
                                </div>

                                {{-- Auto due-date readiness --}}
                                @php
                                    $hasFiling = !empty($countryDetails->filing_date);
                                    $hasPct = !empty($countryDetails->pct_date);
                                    $hasGrant = !empty($countryDetails->grant_date);
                                    $hasPriority = !empty($countryDetails->priority_date);
                                    $hasPub = !empty($countryDetails->publication_date);
                                    $hasAnyBaseDate = $hasFiling || $hasPct || $hasGrant || $hasPriority || $hasPub;
                                @endphp
                                <div class="alert mb-4 {{ $hasAnyBaseDate ? 'alert-success' : 'alert-warning' }}"
                                    style="{{ $hasAnyBaseDate
                                        ? 'background: rgba(16,185,129,0.15); border-color: rgba(16,185,129,0.35); color: #6ee7b7;'
                                        : 'background: rgba(245,158,11,0.15); border-color: rgba(245,158,11,0.4); color: #fcd34d;' }}">
                                    @if ($hasAnyBaseDate)
                                        <i class="fas fa-magic me-2"></i>
                                        <strong>{{ __('Automatic due dates enabled') }}:</strong>
                                        {{ __('Due dates are calculated from Official Fee Rules using the dates below (no manual Base Due Date).') }}
                                        <div class="small mt-1 opacity-75">
                                            {{ __('Filing') }}: {{ $hasFiling ? \Carbon\Carbon::parse($countryDetails->filing_date)->format('Y-m-d') : '—' }}
                                            · PCT: {{ $hasPct ? \Carbon\Carbon::parse($countryDetails->pct_date)->format('Y-m-d') : '—' }}
                                            · {{ __('Grant') }}: {{ $hasGrant ? \Carbon\Carbon::parse($countryDetails->grant_date)->format('Y-m-d') : '—' }}
                                            · {{ __('Priority') }}: {{ $hasPriority ? \Carbon\Carbon::parse($countryDetails->priority_date)->format('Y-m-d') : '—' }}
                                        </div>
                                    @else
                                        <i class="fas fa-exclamation-triangle me-2"></i>
                                        <strong>{{ __('Cannot auto-calculate due dates yet') }}:</strong>
                                        {{ __('Save at least one of: Filing Date, PCT Date, Grant Date, Priority Date, or Publication Date (above), then reload. Official Fee Rules will then fill due dates automatically.') }}
                                    @endif
                                </div>

                                <!-- Quick Add Form -->
                                <div class="p-4 rounded-3 mb-4"
                                    style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.1);">
                                    <h6 class="text-white mb-3 fw-bold">
                                        <i class="fas fa-plus-circle me-2" style="color: #f59e0b;"></i>{{ __('Quick Add Annual Fee') }}
                                    </h6>
                                    <div class="row g-3 align-items-end">
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Applicant Type') }}</label>
                                            <select id="quickApplicantType" class="form-select form-select-sm"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;"
                                                onchange="loadOfficialFeeForQuick()">
                                                <option value="">-- Select --</option>
                                                <option value="corporate" style="background: #1e293b;" @selected($designationApplicantType === 'corporate')>{{ __('Corporate') }}</option>
                                                <option value="individual" style="background: #1e293b;" @selected($designationApplicantType === 'individual')>{{ __('Individual') }}
                                                </option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Fee Year') }}</label>
                                            <select id="quickFeeYear" class="form-select form-select-sm"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;"
                                                onchange="loadOfficialFeeForQuick()">
                                                @for ($y = 1; $y <= 20; $y++)
                                                    @php
                                                        $status = in_array($y, $paidYears)
                                                            ? ' ✓'
                                                            : (in_array($y, $pendingYears)
                                                                ? ' ⏳'
                                                                : '');
                                                    @endphp
                                                    <option value="{{ $y }}"
                                                        {{ $y == $maxPaidYear + 1 ? 'selected' : '' }}
                                                        style="background: #1e293b;">
                                                        Year {{ $y }}{{ $status }}
                                                    </option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Due Date') }} <small class="text-info">(auto)</small></label>
                                            <input type="date" id="quickDueDate" class="form-control form-control-sm" readonly
                                                style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15); color: #93c5fd;"
                                                title="{{ __('Filled automatically from Official Fee Rules') }}">
                                            <div class="form-text text-white-50" style="font-size:0.7rem;" id="quickDueDateHint">{{ __('Select type + year') }}</div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Official Fee') }} <i
                                                    class="fas fa-magic text-warning"
                                                    title="Auto-filled from rules (editable)"></i></label>
                                            <input type="number" id="quickOfficialFee"
                                                class="form-control form-control-sm" placeholder="0.00" step="0.01"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;">
                                            <input type="hidden" id="quickLateFees" value="0">
                                            <div class="form-text text-warning" style="font-size:0.7rem; display:none;" id="quickPenaltyHint"></div>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Service Fee') }}</label>
                                            <input type="number" id="quickServiceFee"
                                                class="form-control form-control-sm" placeholder="0.00" step="0.01"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Status') }}</label>
                                            <select id="quickStatus" class="form-select form-select-sm"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;">
                                                <option value="pending" style="background: #1e293b;">⏳ Pending</option>
                                                <option value="paid" style="background: #1e293b;">✓ Paid</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div id="quickCalcMethod" class="mt-3 d-none"></div>
                                    <div class="mt-3">
                                        <div class="small text-white mb-1 fw-semibold">
                                            <i class="fas fa-clock me-1 text-info"></i>{{ __('Normal & penalty periods') }}
                                            <span class="text-white-50 fw-normal"> — {{ __('from Official Fee Rules for the selected year') }}</span>
                                        </div>
                                        <div id="quickDuePenaltyWindow"
                                            style="font-size:0.8rem; line-height:1.55; color:#cbd5e1; background:rgba(15,23,42,0.55); border:1px solid rgba(96,165,250,0.35); border-radius:8px; padding:0.7rem 0.85rem; min-height:2.5rem;">
                                            <span class="text-white-50">{{ __('Select Applicant Type + Year to show normal and penalty windows under Due Date') }}</span>
                                        </div>
                                    </div>
                                    <div class="row g-3 mt-2">
                                        <div class="col-md-12 text-end">
                                            <button type="button" class="btn btn-warning" onclick="quickAddAnnualFee()"
                                                style="font-weight: 600;">
                                                <i class="fas fa-plus me-1"></i> {{ __('Add Fee') }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Bulk Add Form -->
                                <div class="p-4 rounded-3 mb-4"
                                    style="background: rgba(139, 92, 246, 0.15); border: 1px solid rgba(139, 92, 246, 0.3);">
                                    <h6 class="text-white mb-3 fw-bold">
                                        <i class="fas fa-layer-group me-2" style="color: #a78bfa;"></i>{{ __('Bulk Add Multiple Annual Fees') }}
                                    </h6>
                                    <div class="row g-3 align-items-end">
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Applicant Type') }}</label>
                                            <select id="bulkApplicantType" class="form-select form-select-sm"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;"
                                                onchange="loadOfficialFeeForBulk()">
                                                <option value="">-- Select --</option>
                                                <option value="corporate" style="background: #1e293b;" @selected($designationApplicantType === 'corporate')>{{ __('Corporate') }}</option>
                                                <option value="individual" style="background: #1e293b;" @selected($designationApplicantType === 'individual')>{{ __('Individual') }}
                                                </option>
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Start Year') }}</label>
                                            <select id="bulkStartYear" class="form-select form-select-sm"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;"
                                                onchange="loadOfficialFeeForBulk()">
                                                @for ($y = 1; $y <= 20; $y++)
                                                    @php
                                                        $status = in_array($y, $paidYears)
                                                            ? ' ✓'
                                                            : (in_array($y, $pendingYears)
                                                                ? ' ⏳'
                                                                : '');
                                                    @endphp
                                                    <option value="{{ $y }}"
                                                        {{ $y == $maxPaidYear + 1 ? 'selected' : '' }}
                                                        style="background: #1e293b;">
                                                        Year {{ $y }}{{ $status }}
                                                    </option>
                                                @endfor
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Number of Fees') }}</label>
                                            <div class="input-group input-group-sm">
                                                <button type="button" class="btn btn-outline-light"
                                                    onclick="decrementCount()"
                                                    style="border-color: rgba(255,255,255,0.2);">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <input type="number" id="bulkCount" class="form-control text-center"
                                                    value="1" min="1" max="20"
                                                    style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;">
                                                <button type="button" class="btn btn-outline-light"
                                                    onclick="incrementCount()"
                                                    style="border-color: rgba(255,255,255,0.2);">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="text-white-50 small mb-1">{{ __('Due Dates') }} <small class="text-info">(auto per year)</small></label>
                                            <div class="form-control form-control-sm d-flex align-items-center"
                                                style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15); color: #93c5fd; min-height: 31px;">
                                                <i class="fas fa-magic me-2"></i>
                                                <span id="bulkDueDateStatus">{{ __('From Official Fee Rules') }}</span>
                                            </div>
                                            <div id="bulkDuePenaltyWindow" class="mt-2 d-none"
                                                style="font-size:0.75rem; line-height:1.45; color:#cbd5e1; background:rgba(15,23,42,0.45); border:1px solid rgba(148,163,184,0.25); border-radius:8px; padding:0.55rem 0.7rem;">
                                            </div>
                                            {{-- hidden: optional legacy fallback only if API returns no due_date --}}
                                            <input type="hidden" id="bulkDueDate" value="">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="text-white-50 small mb-1">{{ __('Total Official') }} <small class="text-info">(auto)</small></label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" id="bulkOfficialFee"
                                                    class="form-control form-control-sm" placeholder="0.00" step="0.01" readonly
                                                    style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.15); color: #93c5fd;">
                                                <span class="input-group-text" id="bulkCurrencyLabel"
                                                    style="background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); color: #a78bfa; font-weight:600;">{{ __('USD') }}</span>
                                            </div>
                                            <input type="hidden" id="bulkCurrency" value="USD">
                                        </div>
                                    </div>
                                    <div class="row g-3 mt-2 align-items-end">
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Service Fee') }}</label>
                                            <input type="number" id="bulkServiceFee"
                                                class="form-control form-control-sm" placeholder="0.00" step="0.01"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;">
                                        </div>
                                        <div class="col-md-2">
                                            <label class="text-white-50 small mb-1">{{ __('Status') }}</label>
                                            <select id="bulkStatus" class="form-select form-select-sm"
                                                style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white;">
                                                <option value="pending" style="background: #1e293b;">⏳ Pending</option>
                                                <option value="paid" style="background: #1e293b;">✓ Paid</option>
                                            </select>
                                        </div>
                                        <div class="col-md-8">
                                            <p class="text-white-50 small mb-0 mt-2">
                                                <i class="fas fa-info-circle text-info me-1"></i>
                                                {{ __('Select Applicant Type, Start Year, and Number of Fees — amounts and due dates load automatically from Official Fee Rules for each year. No manual base due date needed.') }}
                                            </p>
                                        </div>
                                    </div>
                                    <div class="row g-3 mt-2">
                                        <div class="col-md-12">
                                            <div class="alert alert-info mb-0"
                                                style="background: rgba(96, 165, 250, 0.2); border-color: rgba(96, 165, 250, 0.3); color: #93c5fd;">
                                                <i class="fas fa-info-circle me-2"></i>
                                                <span id="bulkPreview">Will create <strong>1</strong> fee(s) starting from
                                                    Year <strong
                                                        id="previewStartYear">{{ $maxPaidYear + 1 }}</strong></span>
                                            </div>
                                            <div id="bulkCalcMethod" class="mt-2 d-none"></div>
                                            <div id="bulkDistributeAlert" class="alert alert-warning mb-0 mt-2 d-none"
                                                style="background: rgba(251, 191, 36, 0.15); border-color: rgba(251, 191, 36, 0.4); color: #fcd34d;">
                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                <span id="bulkDistributeAlertText"></span>
                                            </div>
                                            <div id="bulkRulesLoading" class="text-white-50 small mt-2 d-none">
                                                <i class="fas fa-spinner fa-spin me-1"></i> Loading official fee rules...
                                            </div>
                                            <div id="bulkRulesPreview" class="mt-3 d-none">
                                                <div class="row g-2 mb-3" id="bulkFeeSummaryCards">
                                                    <div class="col-6 col-md-3">
                                                        <div class="bulk-fee-stat-card">
                                                            <small class="text-white-50">{{ __('Currency') }}</small>
                                                            <div class="fw-bold text-white" id="bulkSummaryCurrency">{{ __('USD') }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-6 col-md-3">
                                                        <div class="bulk-fee-stat-card">
                                                            <small class="text-white-50">{{ __('Base Official') }}</small>
                                                            <div class="fw-bold text-info" id="bulkSummaryOfficial">0.00</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-6 col-md-3">
                                                        <div class="bulk-fee-stat-card">
                                                            <small class="text-white-50">{{ __('Penalties') }}</small>
                                                            <div class="fw-bold text-warning" id="bulkSummaryPenalty">0.00</div>
                                                        </div>
                                                    </div>
                                                    <div class="col-6 col-md-3">
                                                        <div class="bulk-fee-stat-card bulk-fee-stat-card-total">
                                                            <small class="text-white-50">{{ __('Grand Total') }}</small>
                                                            <div class="fw-bold text-success" id="bulkSummaryGrand">0.00</div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                                    <span class="text-white-50 small me-1"><i class="fas fa-pen me-1"></i>Edit per year:</span>
                                                    <button type="button" class="btn btn-xs btn-outline-light btn-sm" onclick="applyBulkFeeMode('same', 'bulkRulesPreviewBody')">
                                                        <i class="fas fa-undo me-1"></i>{{ __('Reset from rules') }}
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-light btn-sm" onclick="applyServiceToAllYears('bulkRulesPreviewBody')">
                                                        <i class="fas fa-sync me-1"></i>{{ __('Apply service to all') }}
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-warning btn-sm" onclick="clearAllPenalties('bulkRulesPreviewBody')">
                                                        <i class="fas fa-eraser me-1"></i>{{ __('Clear penalties') }}
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-success btn-sm" onclick="applyBulkFeeMode('even', 'bulkRulesPreviewBody')">
                                                        <i class="fas fa-divide me-1"></i>{{ __('Split evenly') }}
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-info btn-sm" onclick="loadOfficialFeeForBulk()">
                                                        <i class="fas fa-redo me-1"></i>{{ __('Reload rules') }}
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-primary btn-sm ms-auto" onclick="openBulkReviewModal()">
                                                        <i class="fas fa-expand me-1"></i>{{ __('Full-screen review') }}
                                                    </button>
                                                </div>
                                                <div class="table-responsive rounded-3 bulk-fee-editor-wrap">
                                                    <table class="table table-sm bulk-fee-editor-table mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>{{ __('Year') }}</th>
                                                                <th style="min-width:140px">{{ __('Due Date') }}</th>
                                                                <th style="min-width:110px">{{ __('Official') }}</th>
                                                                <th style="min-width:110px">{{ __('Penalty') }}</th>
                                                                <th style="min-width:110px">{{ __('Service') }}</th>
                                                                <th class="text-end">{{ __('Total') }}</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody id="bulkRulesPreviewBody"></tbody>
                                                    </table>
                                                </div>
                                                <p class="text-white-50 small mt-2 mb-0" id="bulkRulesPreviewMeta"></p>
                                            </div>
                                        </div>
                                        <div class="col-md-12 text-end">
                                            <button type="button" class="btn btn-primary" id="bulkAddFeesBtn"
                                                onclick="bulkAddAnnualFees(event)"
                                                style="font-weight: 600; background: linear-gradient(135deg, #8b5cf6, #7c3aed); border: none;">
                                                <i class="fas fa-layer-group me-1"></i> {{ __('Create Fees') }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Records Table -->
                                @if ($annualFees->count() > 0)
                                    <div class="table-responsive rounded-3" style="background: rgba(255,255,255,0.03);">
                                        <table class="table table-sm align-middle mb-0" style="color: white;">
                                            <thead>
                                                <tr style="background: rgba(255,255,255,0.08);">
                                                    <th class="text-black-50 ps-3">{{ __('Year') }}</th>
                                                    <th class="text-black-50">{{ __('Due Date') }}</th>
                                                    <th class="text-black-50">{{ __('Amount') }}</th>
                                                    <th class="text-black-50">{{ __('Status') }}</th>
                                                    <th class="text-black-50">{{ __('Confirmation') }}</th>
                                                    <th class="text-black-50 text-end pe-3">{{ __('Actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($annualFees->sortByDesc('fee_year') as $fee)
                                                    @php
                                                        $daysUntil =
                                                            (int) \Carbon\Carbon::parse($fee->due_date)->diffInDays(
                                                                \Carbon\Carbon::today(),
                                                                false,
                                                            ) * -1;
                                                        $ruleForYear = $officialFeeRulesByYear->get($fee->fee_year)
                                                            ?? $officialFeeRulesByYear->get((int) $fee->fee_year);
                                                        $storedGrace = ! empty($fee->grace_period_end)
                                                            ? \Carbon\Carbon::parse($fee->grace_period_end)
                                                            : null;
                                                        $windows = \Modules\Patent\Support\OfficialFeePenaltyCalculator::paymentWindows(
                                                            \Carbon\Carbon::parse($fee->due_date),
                                                            $ruleForYear->due_date_rules ?? null,
                                                            $ruleForYear->penalty_rules ?? null,
                                                            $storedGrace,
                                                            $feeDateContext
                                                        );
                                                        $normalStart = $windows['normal_period_start'] ?? null;
                                                        $normalEnd = $windows['normal_period_end'] ?? null;
                                                        $graceEnd = $windows['grace_period_end'] ?? null;
                                                    @endphp
                                                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                                        <td class="ps-3">
                                                            <span class="badge rounded-pill"
                                                                style="background: rgba(96, 165, 250, 0.2); color: #60a5fa; min-width: 60px;">
                                                                Year {{ $fee->fee_year }}
                                                            </span>
                                                        </td>
                                                        <td style="min-width: 170px;">
                                                            <span
                                                                class="{{ $daysUntil < 0 ? 'text-danger fw-bold' : ($daysUntil <= 30 ? 'text-warning' : '') }}">
                                                                {{ \Carbon\Carbon::parse($fee->due_date)->format('M d, Y') }}
                                                            </span>
                                                            @if ($normalEnd)
                                                                <small class="d-block" style="color:#047857; font-size:0.72rem; line-height:1.35; font-weight:600;">
                                                                    {{ __('Basic period') }}:
                                                                    {{ ($normalStart ?? \Carbon\Carbon::parse($fee->due_date))->format('M d') }}
                                                                    → {{ $normalEnd->format('M d, Y') }}
                                                                </small>
                                                            @endif
                                                            @if ($graceEnd)
                                                                <small class="d-block" style="color:#0369a1; font-size:0.72rem; line-height:1.35; font-weight:600;">
                                                                    {{ __('Grace period') }}:
                                                                    {{ $graceEnd->format('M d, Y') }}
                                                                </small>
                                                            @endif
                                                            @if ($daysUntil < 0 && $fee->status != 'paid')
                                                                <small class="d-block text-danger">{{ abs($daysUntil) }}
                                                                    days overdue!</small>
                                                            @elseif($daysUntil <= 30 && $fee->status != 'paid')
                                                                <small class="d-block text-warning">{{ $daysUntil }}
                                                                    days left</small>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <span class="fw-bold"
                                                                style="color: #00d4ff;">{{ number_format($fee->total_amount_due, 2) }} {{ $fee->currency ?? 'USD' }}</span>
                                                            <small
                                                                class="d-block text-black-50"></small>
                                                        </td>
                                                        <td>
                                                            @if ($fee->status == 'paid')
                                                                <span class="badge"
                                                                    style="background: linear-gradient(135deg, #10b981, #059669);">
                                                                    <i class="fas fa-check me-1"></i>{{ __('Paid') }}
                                                                </span>
                                                            @elseif($fee->status == 'overdue')
                                                                <span class="badge"
                                                                    style="background: linear-gradient(135deg, #ef4444, #dc2626); animation: pulse-badge 1.5s infinite;">
                                                                    <i class="fas fa-exclamation-triangle me-1"></i>{{ __('Overdue') }}
                                                                </span>
                                                            @else
                                                                <span class="badge"
                                                                    style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                                                                    <i class="fas fa-clock me-1"></i>{{ __('Pending') }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @php $confStatus = $fee->client_confirmation_status ?? 'pending'; @endphp
                                                            <span class="badge"
                                                                style="background: {{ $confStatus == 'confirmed' ? 'rgba(16,185,129,0.2)' : 'rgba(148,163,184,0.2)' }}; color: {{ $confStatus == 'confirmed' ? '#10b981' : '#94a3b8' }};">
                                                                {{ ucfirst($confStatus) }}
                                                            </span>
                                                        </td>
                                                        <td class="text-end pe-3">
                                                            <a href="{{ route('patent.annual-fees-management.show', $fee->id) }}"
                                                                class="btn btn-sm btn-outline-light rounded-pill px-3"
                                                                title="{{ __('View Details') }}">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center py-5"
                                        style="background: rgba(255,255,255,0.03); border-radius: 12px;">
                                        <i class="fas fa-calendar-plus fa-4x mb-3"
                                            style="color: rgba(255,255,255,0.2);"></i>
                                        <h5 class="text-white-50 mb-2">{{ __('No Annual Fees Recorded') }}</h5>
                                        <p class="text-white-50 small mb-0">{{ __('Use the form above to add the first annual fee for this country') }}</p>
                                    </div>
                                @endif

                                {{-- Upcoming years from Official Fee Rules (not created yet) --}}
                                @if ($upcomingFeeProjections->count() > 0)
                                    <div class="mt-4">
                                        <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                            <h6 class="text-white mb-0 fw-bold">
                                                <i class="fas fa-magic me-2" style="color:#38bdf8;"></i>
                                                {{ __('Upcoming annual fees') }}
                                                <span class="badge ms-2" style="background:rgba(56,189,248,0.25); color:#7dd3fc;">
                                                    {{ $upcomingFeeProjections->count() }}
                                                </span>
                                            </h6>
                                            <small class="text-white-50">
                                                {{ __('From Official Fee Rules — not created yet') }}
                                            </small>
                                        </div>
                                        <div class="table-responsive rounded-3" style="background: rgba(255,255,255,0.03);">
                                            <table class="table table-sm align-middle mb-0" style="color: white;">
                                                <thead>
                                                    <tr style="background: rgba(56,189,248,0.12);">
                                                        <th class="text-black-50 ps-3">{{ __('Year') }}</th>
                                                        <th class="text-black-50">{{ __('Due Date') }}</th>
                                                        <th class="text-black-50">{{ __('Amount') }}</th>
                                                        <th class="text-black-50">{{ __('Status') }}</th>
                                                        <th class="text-black-50 text-end pe-3">{{ __('Actions') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($upcomingFeeProjections as $proj)
                                                        @php
                                                            $daysUntil = $proj->due_date
                                                                ? (int) $proj->due_date->copy()->startOfDay()->diffInDays(\Carbon\Carbon::today(), false) * -1
                                                                : null;
                                                        @endphp
                                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                                            <td class="ps-3">
                                                                <span class="badge rounded-pill"
                                                                    style="background: rgba(56, 189, 248, 0.2); color: #38bdf8; min-width: 60px;">
                                                                    Year {{ $proj->fee_year }}
                                                                </span>
                                                                @if ($proj->applicant_type)
                                                                    <small class="d-block text-white-50" style="font-size:0.65rem;">
                                                                        {{ ucfirst($proj->applicant_type) }}
                                                                    </small>
                                                                @endif
                                                            </td>
                                                            <td style="min-width: 170px;">
                                                                <span class="{{ $daysUntil !== null && $daysUntil < 0 ? 'text-danger fw-bold' : ($daysUntil !== null && $daysUntil <= 90 ? 'text-warning' : '') }}">
                                                                    {{ $proj->due_date->format('M d, Y') }}
                                                                </span>
                                                                @if ($proj->case_label)
                                                                    <small class="d-block" style="color:#a78bfa; font-size:0.68rem;" title="{{ __('Due-date case from Official Fee Rules') }}">
                                                                        <i class="fas fa-random me-1"></i>{{ $proj->case_label }}
                                                                    </small>
                                                                @endif
                                                                @if ($proj->normal_period_end)
                                                                    <small class="d-block" style="color:#047857; font-size:0.72rem; line-height:1.35; font-weight:600;">
                                                                        {{ __('Basic period') }}:
                                                                        {{ ($proj->normal_period_start ?? $proj->due_date)->format('M d') }}
                                                                        → {{ $proj->normal_period_end->format('M d, Y') }}
                                                                    </small>
                                                                @endif
                                                                @if ($proj->grace_period_end)
                                                                    <small class="d-block" style="color:#0369a1; font-size:0.72rem; line-height:1.35; font-weight:600;">
                                                                        {{ __('Grace period') }}:
                                                                        {{ $proj->grace_period_end->format('M d, Y') }}
                                                                    </small>
                                                                @endif
                                                                @if ($daysUntil !== null && $daysUntil < 0)
                                                                    <small class="d-block text-danger">{{ abs($daysUntil) }} days past due date</small>
                                                                @elseif ($daysUntil !== null && $daysUntil <= 90)
                                                                    <small class="d-block text-warning">{{ $daysUntil }} days left</small>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <span class="fw-bold" style="color: #7dd3fc;">
                                                                    {{ number_format($proj->official_fee, 2) }} {{ $proj->currency }}
                                                                </span>
                                                                <small class="d-block text-white-50" style="font-size:0.65rem;">
                                                                    {{ __('Estimated from rules') }}
                                                                </small>
                                                            </td>
                                                            <td>
                                                                <span class="badge"
                                                                    style="background: rgba(56,189,248,0.2); color: #7dd3fc; border: 1px dashed rgba(56,189,248,0.45);">
                                                                    <i class="fas fa-hourglass-half me-1"></i>{{ __('Not created') }}
                                                                </span>
                                                            </td>
                                                            <td class="text-end pe-3">
                                                                @if ($proj->rule_id)
                                                                    <a href="{{ route('patent.official-fees.edit', $proj->rule_id) }}"
                                                                        class="btn btn-sm btn-outline-info rounded-pill px-3"
                                                                        title="{{ __('View Official Fee Rule') }}">
                                                                        <i class="fas fa-cog"></i>
                                                                    </a>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <style>
                            @keyframes pulse-year {

                                0%,
                                100% {
                                    transform: scale(1);
                                }

                                50% {
                                    transform: scale(1.08);
                                }
                            }

                            @keyframes pulse-badge {

                                0%,
                                100% {
                                    opacity: 1;
                                }

                                50% {
                                    opacity: 0.7;
                                }
                            }

                            .year-block:hover {
                                transform: scale(1.15) translateY(-5px) !important;
                                z-index: 10;
                            }

                            #quickFeeYear option,
                            #quickStatus option {
                                background: #1e293b !important;
                            }

                            .bulk-fee-stat-card {
                                background: rgba(255, 255, 255, 0.06);
                                border: 1px solid rgba(255, 255, 255, 0.1);
                                border-radius: 10px;
                                padding: 0.65rem 0.85rem;
                                height: 100%;
                            }

                            .bulk-fee-stat-card-total {
                                background: rgba(16, 185, 129, 0.12);
                                border-color: rgba(16, 185, 129, 0.25);
                            }

                            .bulk-fee-editor-wrap {
                                background: rgba(15, 23, 42, 0.55);
                                border: 1px solid rgba(139, 92, 246, 0.35);
                            }

                            .bulk-fee-editor-table {
                                --bs-table-bg: transparent;
                                --bs-table-color: #e2e8f0;
                                --bs-table-striped-bg: transparent;
                                --bs-table-hover-bg: rgba(139, 92, 246, 0.08);
                                color: #e2e8f0;
                                margin-bottom: 0;
                                background: transparent;
                            }

                            .bulk-fee-editor-table > :not(caption) > * > * {
                                background-color: transparent;
                                color: inherit;
                                border-color: rgba(255, 255, 255, 0.06);
                            }

                            .bulk-fee-editor-table thead th {
                                background: rgba(139, 92, 246, 0.2) !important;
                                color: #c4b5fd !important;
                                font-size: 0.75rem;
                                text-transform: uppercase;
                                letter-spacing: 0.04em;
                                border: none;
                                padding: 0.65rem 0.5rem;
                            }

                            .bulk-fee-editor-table tbody tr {
                                border-bottom: 1px solid rgba(255, 255, 255, 0.06);
                                transition: background 0.15s;
                            }

                            .bulk-fee-editor-table tbody tr:hover {
                                background: rgba(139, 92, 246, 0.08);
                            }

                            .bulk-fee-editor-table tbody td {
                                vertical-align: middle;
                                padding: 0.5rem;
                                border: none;
                            }

                            /* Inputs: dark text on light field — readable even if Bootstrap forces white cells */
                            .bulk-fee-editor-table .bulk-fee-input {
                                background: #ffffff !important;
                                border: 1px solid #cbd5e1 !important;
                                color: #0f172a !important;
                                border-radius: 6px;
                                font-size: 0.875rem;
                                padding: 0.35rem 0.5rem;
                                width: 100%;
                                -webkit-text-fill-color: #0f172a;
                            }

                            .bulk-fee-editor-table .bulk-fee-input:focus {
                                background: #ffffff !important;
                                border-color: #7c3aed !important;
                                color: #0f172a !important;
                                -webkit-text-fill-color: #0f172a;
                                box-shadow: 0 0 0 2px rgba(124, 58, 237, 0.25);
                                outline: none;
                            }

                            .bulk-fee-editor-table .bulk-fee-input[readonly] {
                                opacity: 0.9;
                                background: #f1f5f9 !important;
                            }

                            .bulk-fee-editor-table input[type="date"].bulk-fee-input,
                            .bulk-fee-editor-table input[type="number"].bulk-fee-input {
                                color-scheme: light;
                            }

                            .bulk-fee-year-badge {
                                display: inline-flex;
                                align-items: center;
                                gap: 0.35rem;
                                padding: 0.25rem 0.6rem;
                                border-radius: 999px;
                                font-weight: 600;
                                font-size: 0.8rem;
                                background: linear-gradient(135deg, rgba(96, 165, 250, 0.25), rgba(59, 130, 246, 0.15));
                                color: #93c5fd;
                                border: 1px solid rgba(96, 165, 250, 0.3);
                            }

                            .bulk-fee-year-badge.exists {
                                background: rgba(100, 116, 139, 0.3);
                                color: #94a3b8;
                                border-color: rgba(148, 163, 184, 0.3);
                            }

                            .bulk-fee-penalty-hint {
                                font-size: 0.7rem;
                                color: #fbbf24;
                                margin-top: 0.15rem;
                                line-height: 1.2;
                            }

                            .bulk-fee-row-total {
                                font-weight: 700;
                                color: #34d399;
                                font-variant-numeric: tabular-nums;
                            }

                            #bulkFeeDistributeModal .bulk-fee-editor-wrap {
                                background: #f8fafc;
                                border-color: #e2e8f0;
                            }

                            #bulkFeeDistributeModal .bulk-fee-editor-table,
                            #bulkFeeDistributeModal .bulk-fee-editor-table > :not(caption) > * > * {
                                color: #1e293b;
                            }

                            #bulkFeeDistributeModal .bulk-fee-editor-table thead th {
                                background: #e2e8f0 !important;
                                color: #334155 !important;
                            }

                            #bulkFeeDistributeModal .bulk-fee-row-total {
                                color: #059669;
                            }

                            #bulkFeeDistributeModal .bulk-fee-penalty-hint {
                                color: #b45309;
                            }

                            #bulkFeeDistributeModal .bulk-fee-year-badge {
                                color: #1d4ed8;
                                background: #dbeafe;
                                border-color: #93c5fd;
                            }
                        </style>

                        <script>
                            const bulkFeeContext = {
                                countryId: {{ $countryDetails->country_id }},
                                countryDetailId: {{ (int) $countryDetails->id }},
                                filingDate: @json($countryDetails->filing_date),
                                pctDate: @json($countryDetails->pct_date),
                                priorityDate: @json($countryDetails->priority_date),
                                grantDate: @json($countryDetails->grant_date ?? null),
                                publicationDate: @json($countryDetails->publication_date ?? null),
                                nationalPhaseEntryDate: @json($countryDetails->national_phase_entry_date ?? null),
                                existingYears: @json($annualFees->pluck('fee_year')->values()),
                            };

                                function appendBulkFeeDates(params) {
                                params.set('country_detail_id', bulkFeeContext.countryDetailId);
                                if (bulkFeeContext.filingDate) params.set('filing_date', bulkFeeContext.filingDate);
                                if (bulkFeeContext.pctDate) params.set('pct_date', bulkFeeContext.pctDate);
                                if (bulkFeeContext.priorityDate) params.set('priority_date', bulkFeeContext.priorityDate);
                                if (bulkFeeContext.grantDate) params.set('grant_date', bulkFeeContext.grantDate);
                                if (bulkFeeContext.publicationDate) params.set('publication_date', bulkFeeContext.publicationDate);
                                if (bulkFeeContext.nationalPhaseEntryDate) params.set('national_phase_entry_date', bulkFeeContext.nationalPhaseEntryDate);
                            }

                            /** Calendar date range for a tier period index (1-based), when due_date is known. */
                            function tierCalendarRange(dueDateStr, fromPeriod, toPeriod, calcMode) {
                                if (!dueDateStr || !fromPeriod) return null;
                                const due = new Date(dueDateStr + 'T00:00:00');
                                if (Number.isNaN(due.getTime())) return null;

                                const inclusive = calcMode === 'calendar_months_inclusive'
                                    || calcMode === 'calendar_months';

                                const startOfMonth = (d) => new Date(d.getFullYear(), d.getMonth(), 1);
                                const endOfMonth = (d) => new Date(d.getFullYear(), d.getMonth() + 1, 0);
                                const addMonths = (d, n) => {
                                    const lastDay = new Date(d.getFullYear(), d.getMonth() + n + 1, 0).getDate();
                                    return new Date(d.getFullYear(), d.getMonth() + n, Math.min(d.getDate(), lastDay));
                                };
                                const fmt = (d) => {
                                    const y = d.getFullYear();
                                    const m = String(d.getMonth() + 1).padStart(2, '0');
                                    const day = String(d.getDate()).padStart(2, '0');
                                    return `${y}-${m}-${day}`;
                                };

                                let start;
                                let end;
                                if (inclusive) {
                                    // Period 1 = due month (from due day); period N = Nth calendar month
                                    start = fromPeriod === 1
                                        ? due
                                        : startOfMonth(addMonths(startOfMonth(due), fromPeriod - 1));
                                    if (toPeriod == null) {
                                        end = null;
                                    } else {
                                        end = endOfMonth(addMonths(startOfMonth(due), toPeriod - 1));
                                    }
                                } else {
                                    // thirty_day_buckets, same as the server: due day = day 0, period N = days 30(N-1)+1 … 30N
                                    const addDays = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
                                    start = fromPeriod === 1 ? due : addDays(due, 30 * (fromPeriod - 1) + 1);
                                    end = toPeriod == null ? null : addDays(due, 30 * toPeriod);
                                }

                                return end ? `${fmt(start)} → ${fmt(end)}` : `${fmt(start)} → …`;
                            }

                            /** Show due date + normal / penalty periods from an Official Fee Rule payload. */
                            function renderDuePenaltyWindow(boxId, rule) {
                                const box = document.getElementById(boxId);
                                if (!box) return;

                                const placeholder = `{{ __('Select Applicant Type + Year to show normal and penalty windows under Due Date') }}`;

                                if (!rule || rule.found === false) {
                                    if (boxId === 'quickDuePenaltyWindow') {
                                        box.classList.remove('d-none');
                                        box.innerHTML = `<span class="text-white-50">${placeholder}</span>`;
                                    } else {
                                        box.classList.add('d-none');
                                        box.innerHTML = '';
                                    }
                                    return;
                                }

                                const unit = (rule.penalty_rules?.period_unit === 'days') ? 'day' : 'month';
                                const calcMode = rule.penalty_rules?.period_calculation || '';
                                const tiers = rule.penalty_rules?.tiers || [];
                                const normalTiers = [];
                                const penaltyTiers = [];

                                tiers.forEach(t => {
                                    const isNormal = t.type === 'multiplier' && Number(t.value) === 1;
                                    const range = t.to != null ? `${t.from}–${t.to}` : `${t.from}+`;
                                    const label = (t.label && String(t.label).trim())
                                        ? t.label
                                        : (isNormal
                                            ? `{{ __('Normal payment window') }}`
                                            : `{{ __('Penalty period') }}`);
                                    const periodOrigin = (rule.penalty_rules?.count_from === 'grace_period_end' && rule.grace_period_end)
                                        ? rule.grace_period_end
                                        : rule.due_date;
                                    const cal = (unit === 'month' && periodOrigin)
                                        ? tierCalendarRange(periodOrigin, t.from, t.to, calcMode)
                                        : null;
                                    const line = cal
                                        ? `<strong>${cal}</strong> <span class="text-white-50">(${unit}s ${range})</span> — ${label}`
                                        : `<strong>${unit}s ${range}</strong>: ${label}`;
                                    if (isNormal) normalTiers.push(line);
                                    else penaltyTiers.push(line);
                                });

                                const dueBits = [];
                                if (rule.fee_year != null) {
                                    dueBits.push(`{{ __('Year') }} ${rule.fee_year}`);
                                }
                                if (rule.due_date) {
                                    dueBits.push(`{{ __('Due date') }}: <strong>${rule.due_date}</strong>`);
                                }
                                if (rule.due_date_explanation || rule.due_date_summary) {
                                    dueBits.push(rule.due_date_explanation || rule.due_date_summary);
                                }
                                if (rule.grace_period_end) {
                                    dueBits.push(`{{ __('Grace until') }}: <strong>${rule.grace_period_end}</strong>`);
                                }

                                let html = '';
                                if (dueBits.length) {
                                    html += `<div class="mb-1"><i class="fas fa-calendar-day text-info me-1"></i>${dueBits.join(' · ')}</div>`;
                                }
                                if (normalTiers.length) {
                                    html += `<div class="mb-1" style="color:#86efac;"><i class="fas fa-check-circle me-1"></i>{{ __('Normal period (no penalty)') }} — ${normalTiers.join('; ')}</div>`;
                                }
                                if (penaltyTiers.length) {
                                    html += `<div style="color:#fbbf24;"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('Penalty periods') }} — ${penaltyTiers.join('; ')}</div>`;
                                } else if (rule.penalty_enabled === false || !tiers.length) {
                                    html += `<div class="text-white-50"><i class="fas fa-info-circle me-1"></i>{{ __('No late-payment penalty rules on this fee year') }}</div>`;
                                } else if (rule.penalty_summary) {
                                    html += `<div style="color:#fbbf24;"><i class="fas fa-exclamation-triangle me-1"></i>${rule.penalty_summary}</div>`;
                                }

                                if (!html) {
                                    if (boxId === 'quickDuePenaltyWindow') {
                                        box.innerHTML = `<span class="text-white-50">${placeholder}</span>`;
                                        box.classList.remove('d-none');
                                    } else {
                                        box.classList.add('d-none');
                                        box.innerHTML = '';
                                    }
                                    return;
                                }

                                box.innerHTML = html;
                                box.classList.remove('d-none');
                            }

                            @php
                                $calcMethodI18n = [
                                'title' => __('How the due dates will be calculated'),
                                'application' => __('Application data'),
                                'route' => __('Route'),
                                'routeNotSet' => __('not set'),
                                'main' => __('Main application'),
                                'divisional' => __('Divisional (uses its own dates)'),
                                'applicantType' => __('Applicant type'),
                                'applicantNotSet' => __('not set on this designation'),
                                'corporate' => __('Corporate'),
                                'individual' => __('Individual'),
                                'dates' => __('Dates'),
                                'noDates' => __('none'),
                                'year' => __('Year'),
                                'years' => __('Years'),
                                'case' => __('Case'),
                                'defaultCalc' => __('Default calculation'),
                                'from' => __('from'),
                                'fallback' => __('fallback'),
                                'preferredMissing' => __('preferred base missing'),
                                'due' => __('due'),
                                'noRule' => __('No official fee rule for this year'),
                                'noDatesError' => __('Due dates cannot be calculated: this application has no Filing / PCT / Priority / Grant dates. Save them above, then reload.'),
                                'calcError' => __('Calculation error'),
                                'mismatch' => __('The selected applicant type differs from the one saved on this designation.'),
                                'notSetHint' => __('Set the applicant type on this designation (above) so the right schedule is always used.'),
                                'fallbackHint' => __('Some years use a fallback base date because the preferred date is missing — check the dates above.'),
                                'routeHint' => __('Route is not set — cases that depend on the route will not match.'),
                                'confirmTitle' => __('Please confirm the calculation method'),
                                'ok' => __('All due dates come from this application\'s own dates.'),
                                ];
                            @endphp
                            const calcMethodI18n = @json($calcMethodI18n);

                            function escapeCalcHtml(value) {
                                return String(value ?? '').replace(/[&<>"']/g, c => ({
                                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                                }[c]));
                            }

                            function applicantTypeLabel(type) {
                                if (type === 'corporate') return calcMethodI18n.corporate;
                                if (type === 'individual') return calcMethodI18n.individual;
                                return null;
                            }

                            /** Method for one year: which case/default, which base date, fallback, errors. */
                            function describeYearMethod(y) {
                                const source = y.due_date_source || (y.found === false ? 'no_rule' : 'no_dates');
                                if (source === 'no_rule' || y.found === false) {
                                    return { key: 'no_rule', level: 'warning', text: calcMethodI18n.noRule };
                                }
                                if (source === 'no_dates') {
                                    return { key: 'no_dates', level: 'danger', text: calcMethodI18n.noDatesError };
                                }
                                if (source === 'error') {
                                    const msg = (y.due_date_warnings || []).join(' ');
                                    return { key: 'error:' + msg, level: 'danger', text: `${calcMethodI18n.calcError}: ${msg}` };
                                }
                                const method = y.due_date_case_index != null
                                    ? `${calcMethodI18n.case} “${y.due_date_case}”`
                                    : calcMethodI18n.defaultCalc;
                                let base = y.due_date_base_used_label
                                    ? `${calcMethodI18n.from} ${y.due_date_base_used_label} (${y.due_date_base_value})`
                                    : '';
                                if (y.due_date_base_fallback) {
                                    base += ` — ${calcMethodI18n.fallback}: ${calcMethodI18n.preferredMissing} (${y.due_date_base_preferred_label})`;
                                }
                                const reasons = (y.due_date_case_reasons || []).join(', ');
                                return {
                                    key: [method, y.due_date_base_used, y.due_date_base_fallback ? 1 : 0].join('|'),
                                    level: y.due_date_base_fallback ? 'warning' : 'ok',
                                    method,
                                    base,
                                    reasons,
                                    fallback: !!y.due_date_base_fallback,
                                };
                            }

                            /** Group consecutive years that share the same method so bulk alerts stay short. */
                            function groupYearMethods(years) {
                                const groups = [];
                                (years || []).forEach(y => {
                                    const m = describeYearMethod(y);
                                    const last = groups[groups.length - 1];
                                    if (last && last.m.key === m.key) {
                                        last.to = y.fee_year;
                                        last.dues.push(y.due_date);
                                    } else {
                                        groups.push({ from: y.fee_year, to: y.fee_year, m, dues: [y.due_date] });
                                    }
                                });
                                return groups;
                            }

                            function yearRangeLabel(g) {
                                return g.from === g.to
                                    ? `${calcMethodI18n.year} ${g.from}`
                                    : `${calcMethodI18n.years} ${g.from}–${g.to}`;
                            }

                            function calcMethodIssues(designation, years) {
                                const d = designation || {};
                                const issues = { danger: [], warning: [] };
                                const methods = (years || []).map(describeYearMethod);

                                if (methods.some(m => m.key === 'no_dates') || d.has_dates === false) {
                                    issues.danger.push(calcMethodI18n.noDatesError);
                                }
                                methods.filter(m => m.key.startsWith('error:')).forEach(m => issues.danger.push(m.text));
                                if (d.applicant_type_mismatch) issues.warning.push(calcMethodI18n.mismatch);
                                if (!d.applicant_type) issues.warning.push(calcMethodI18n.notSetHint);
                                if (methods.some(m => m.fallback)) issues.warning.push(calcMethodI18n.fallbackHint);
                                if (!d.route) issues.warning.push(calcMethodI18n.routeHint);
                                const missing = (years || []).filter(y => y.found === false).map(y => y.fee_year);
                                if (missing.length) issues.warning.push(`${calcMethodI18n.noRule}: ${missing.join(', ')}`);
                                return issues;
                            }

                            function renderCalcMethodAlert(boxId, designation, years) {
                                const box = document.getElementById(boxId);
                                if (!box) return;
                                if (!designation && !(years || []).length) {
                                    box.classList.add('d-none');
                                    box.innerHTML = '';
                                    return;
                                }

                                const d = designation || {};
                                const issues = calcMethodIssues(d, years);
                                const level = issues.danger.length ? 'danger' : (issues.warning.length ? 'warning' : 'success');
                                const palette = {
                                    danger: ['rgba(239,68,68,0.15)', 'rgba(239,68,68,0.5)', '#fca5a5', 'fa-times-circle'],
                                    warning: ['rgba(251,191,36,0.12)', 'rgba(251,191,36,0.45)', '#fcd34d', 'fa-exclamation-triangle'],
                                    success: ['rgba(34,197,94,0.12)', 'rgba(34,197,94,0.45)', '#86efac', 'fa-check-circle'],
                                }[level];

                                const typeText = applicantTypeLabel(d.applicant_type)
                                    || `<em>${escapeCalcHtml(calcMethodI18n.applicantNotSet)}</em>`
                                        + (d.requested_applicant_type ? ` → ${escapeCalcHtml(applicantTypeLabel(d.requested_applicant_type))}` : '');
                                const datesText = (d.dates || []).length
                                    ? d.dates.map(x => `${escapeCalcHtml(x.label)}: <strong>${escapeCalcHtml(x.value)}</strong>`).join(' · ')
                                    : `<strong>${escapeCalcHtml(calcMethodI18n.noDates)}</strong>`;

                                const groups = groupYearMethods(years).filter(g => g.m.key !== 'no_dates' && g.m.key !== 'no_rule' && !g.m.key.startsWith('error:'));
                                const methodLines = groups.map(g => {
                                    const dues = g.dues.filter(Boolean);
                                    const dueText = dues.length
                                        ? ` → ${escapeCalcHtml(calcMethodI18n.due)} <strong>${escapeCalcHtml(dues[0])}</strong>${dues.length > 1 ? ' … ' + escapeCalcHtml(dues[dues.length - 1]) : ''}`
                                        : '';
                                    const reasons = g.m.reasons ? ` <span class="text-white-50">(${escapeCalcHtml(g.m.reasons)})</span>` : '';
                                    const fallbackIcon = g.m.fallback ? ' <i class="fas fa-exclamation-triangle text-warning"></i>' : '';
                                    return `<li><strong>${escapeCalcHtml(yearRangeLabel(g))}:</strong> ${escapeCalcHtml(g.m.method)}${reasons} — ${escapeCalcHtml(g.m.base)}${fallbackIcon}${dueText}</li>`;
                                }).join('');

                                const issueLines = [...issues.danger, ...issues.warning]
                                    .map(t => `<li>${escapeCalcHtml(t)}</li>`).join('');

                                box.innerHTML = `
                                    <div style="background:${palette[0]}; border:1px solid ${palette[1]}; color:${palette[2]}; border-radius:8px; padding:0.7rem 0.85rem; font-size:0.8rem; line-height:1.55;">
                                        <div class="fw-bold mb-1"><i class="fas ${palette[3]} me-1"></i>${escapeCalcHtml(calcMethodI18n.title)}</div>
                                        <div class="mb-1" style="color:#e2e8f0;">
                                            <i class="fas fa-file-alt me-1"></i>
                                            ${escapeCalcHtml(calcMethodI18n.route)}: <strong>${escapeCalcHtml(d.route || calcMethodI18n.routeNotSet)}</strong>
                                            · ${escapeCalcHtml(d.is_divisional ? calcMethodI18n.divisional : calcMethodI18n.main)}
                                            · ${escapeCalcHtml(calcMethodI18n.applicantType)}: ${typeText}
                                        </div>
                                        <div class="mb-1" style="color:#e2e8f0;"><i class="fas fa-calendar me-1"></i>${escapeCalcHtml(calcMethodI18n.dates)}: ${datesText}</div>
                                        ${methodLines ? `<ul class="mb-1 ps-3" style="color:#e2e8f0;">${methodLines}</ul>` : ''}
                                        ${issueLines ? `<ul class="mb-0 ps-3">${issueLines}</ul>` : `<div>${escapeCalcHtml(calcMethodI18n.ok)}</div>`}
                                    </div>`;
                                box.classList.remove('d-none');
                            }

                            /** Plain-text version for the confirm() dialog before saving. */
                            function calcMethodConfirmText(designation, years) {
                                const d = designation || {};
                                const lines = [calcMethodI18n.confirmTitle + ':'];
                                lines.push(`${calcMethodI18n.route}: ${d.route || calcMethodI18n.routeNotSet} · ${d.is_divisional ? calcMethodI18n.divisional : calcMethodI18n.main} · ${calcMethodI18n.applicantType}: ${applicantTypeLabel(d.applicant_type) || calcMethodI18n.applicantNotSet}${!d.applicant_type && d.requested_applicant_type ? ' → ' + applicantTypeLabel(d.requested_applicant_type) : ''}`);
                                lines.push(`${calcMethodI18n.dates}: ${(d.dates || []).map(x => `${x.label} ${x.value}`).join(', ') || calcMethodI18n.noDates}`);
                                groupYearMethods(years).forEach(g => {
                                    const text = g.m.method ? `${g.m.method}${g.m.reasons ? ' (' + g.m.reasons + ')' : ''} — ${g.m.base}` : g.m.text;
                                    lines.push(`• ${yearRangeLabel(g)}: ${text}`);
                                });
                                const issues = calcMethodIssues(d, years);
                                [...issues.danger, ...issues.warning].forEach(t => lines.push('⚠ ' + t));
                                return lines.join('\n');
                            }

                            let quickCalcState = { designation: null, rule: null };
                            let bulkDesignation = null;
                            let bulkOfficialFeeYears = [];
                            let bulkFeeDistributeContext = null;

                            // Load official fee for Quick Add form
                            function loadOfficialFeeForQuick() {
                                const countryId = bulkFeeContext.countryId;
                                const applicantType = document.getElementById('quickApplicantType').value;
                                const feeYear = document.getElementById('quickFeeYear').value;

                                if (!applicantType || !feeYear) {
                                    document.getElementById('quickOfficialFee').value = '';
                                    renderDuePenaltyWindow('quickDuePenaltyWindow', null);
                                    quickCalcState = { designation: null, rule: null };
                                    renderCalcMethodAlert('quickCalcMethod', null, []);
                                    return;
                                }

                                const params = new URLSearchParams({
                                    country_id: countryId,
                                    applicant_type: applicantType,
                                    fee_year: feeYear,
                                });
                                if (bulkFeeContext.filingDate) {
                                    params.set('filing_date', bulkFeeContext.filingDate);
                                }
                                appendBulkFeeDates(params);

                                fetch(`{{ route('patent.official-fees.api.by-country-type') }}?${params}`, {
                                        method: 'GET',
                                        headers: {
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                        }
                                    })
                                    .then(response => response.json())
                                    .then(result => {
                                        const quickYearRow = (result.rules && result.rules[0])
                                            || { fee_year: parseInt(feeYear, 10), found: false, due_date_source: 'no_rule' };
                                        quickCalcState = { designation: result.designation || null, rule: quickYearRow };
                                        renderCalcMethodAlert('quickCalcMethod', result.designation || null, [quickYearRow]);

                                        if (result.success && result.rules && result.rules.length > 0) {
                                            const rule = result.rules[0];
                                            document.getElementById('quickOfficialFee').value = rule.official_fee;
                                            const hint = document.getElementById('quickDueDateHint');
                                            const penaltyHint = document.getElementById('quickPenaltyHint');
                                            const lateFees = parseFloat(rule.penalty_amount) || 0;
                                            document.getElementById('quickLateFees').value = lateFees;
                                            if (penaltyHint) {
                                                if (lateFees > 0) {
                                                    penaltyHint.style.display = 'block';
                                                    penaltyHint.textContent = '+ ' + lateFees.toFixed(2) + ' late penalty'
                                                        + (rule.penalty_tier_label ? ' (' + rule.penalty_tier_label + ')' : '');
                                                } else if (rule.penalty_enabled) {
                                                    penaltyHint.style.display = 'block';
                                                    penaltyHint.textContent = 'Penalty rules on — none due yet';
                                                } else {
                                                    penaltyHint.style.display = 'none';
                                                    penaltyHint.textContent = '';
                                                }
                                            }

                                            if (rule.due_date) {
                                                document.getElementById('quickDueDate').value = rule.due_date;
                                                if (hint) {
                                                    hint.textContent = rule.due_date_summary
                                                        || rule.due_date_explanation
                                                        || 'Auto from Official Fee Rules';
                                                }
                                            } else {
                                                document.getElementById('quickDueDate').value = '';
                                                if (hint) {
                                                    hint.textContent = 'No due date — set Filing/PCT/Grant above + Official Fee Rules';
                                                }
                                            }
                                            renderDuePenaltyWindow('quickDuePenaltyWindow', rule);
                                        } else {
                                            document.getElementById('quickOfficialFee').value = '';
                                            document.getElementById('quickDueDate').value = '';
                                            document.getElementById('quickLateFees').value = '0';
                                            const hint = document.getElementById('quickDueDateHint');
                                            const penaltyHint = document.getElementById('quickPenaltyHint');
                                            if (hint) hint.textContent = 'No official fee rule for this year/type';
                                            if (penaltyHint) { penaltyHint.style.display = 'none'; penaltyHint.textContent = ''; }
                                            renderDuePenaltyWindow('quickDuePenaltyWindow', null);
                                        }
                                    })
                                    .catch(error => {
                                        console.error('Error loading official fee:', error);
                                        document.getElementById('quickOfficialFee').value = '';
                                        document.getElementById('quickLateFees').value = '0';
                                        renderDuePenaltyWindow('quickDuePenaltyWindow', null);
                                        quickCalcState = { designation: null, rule: null };
                                        renderCalcMethodAlert('quickCalcMethod', null, []);
                                    });
                            }

                            function quickAddAnnualFee() {
                                const officialFee = parseFloat(document.getElementById('quickOfficialFee').value) || 0;
                                const serviceFee = parseFloat(document.getElementById('quickServiceFee').value) || 0;
                                const lateFees = parseFloat(document.getElementById('quickLateFees').value) || 0;
                                const dueDate = document.getElementById('quickDueDate').value;

                                if (!document.getElementById('quickApplicantType').value) {
                                    alert('❌ Please select Applicant Type');
                                    return;
                                }

                                if (!dueDate) {
                                    alert('❌ Due date could not be calculated automatically. Save Filing/PCT/Grant date above and ensure Official Fee Rules exist for this country.');
                                    return;
                                }

                                const quickRule = quickCalcState.rule;
                                if (!quickRule || quickRule.found === false || quickRule.due_date_source !== 'application_dates') {
                                    alert('❌ ' + calcMethodConfirmText(quickCalcState.designation, quickRule ? [quickRule] : []));
                                    return;
                                }

                                const quickCurrency = quickRule.currency || 'USD';
                                const quickTotal = officialFee + serviceFee + lateFees;
                                if (!confirm(
                                    `Add Year ${quickRule.fee_year} annual fee?\n\n`
                                    + calcMethodConfirmText(quickCalcState.designation, [quickRule])
                                    + `\n\nDue date: ${dueDate}`
                                    + (quickRule.grace_period_end ? `\nGrace until: ${quickRule.grace_period_end}` : '')
                                    + `\nTotal: ${quickTotal.toFixed(2)} ${quickCurrency}`
                                )) {
                                    return;
                                }

                                const data = {
                                    patent_id: {{ $application->id }},
                                    country_id: {{ $countryDetails->country_id }},
                                    country_detail_id: {{ $countryDetails->id }},
                                    fee_year: document.getElementById('quickFeeYear').value,
                                    due_date: dueDate,
                                    official_fee: officialFee,
                                    service_fee: serviceFee,
                                    late_fees: lateFees,
                                    total_amount_due: officialFee + serviceFee + lateFees,
                                    status: document.getElementById('quickStatus').value,
                                    currency: quickCurrency,
                                    _token: '{{ csrf_token() }}'
                                };

                                fetch('{{ route('patent.annual-fees-management.store') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                            'Accept': 'application/json'
                                        },
                                        body: JSON.stringify(data)
                                    })
                                    .then(response => response.json())
                                    .then(result => {
                                        if (result.success || result.id) {
                                            alert('✅ Annual fee added successfully!');
                                            location.reload();
                                        } else {
                                            alert('❌ Error: ' + (result.message || 'Failed to add annual fee'));
                                        }
                                    })
                                    .catch(error => {
                                        alert('❌ Error: ' + error.message);
                                    });
                            }

                            function incrementCount() {
                                const countInput = document.getElementById('bulkCount');
                                let currentValue = parseInt(countInput.value) || 1;
                                if (currentValue < 20) {
                                    countInput.value = currentValue + 1;
                                    updateBulkPreview();
                                    loadOfficialFeeForBulk();
                                }
                            }

                            function decrementCount() {
                                const countInput = document.getElementById('bulkCount');
                                let currentValue = parseInt(countInput.value) || 1;
                                if (currentValue > 1) {
                                    countInput.value = currentValue - 1;
                                    updateBulkPreview();
                                    loadOfficialFeeForBulk();
                                }
                            }

                            function getBulkYearRule(feeYear, yearsSource) {
                                const years = yearsSource || bulkOfficialFeeYears || [];
                                return years.find(y => Number(y.fee_year) === Number(feeYear)) || null;
                            }

                            function fetchBulkOfficialFees(startYear, count) {
                                const applicantType = document.getElementById('bulkApplicantType').value;
                                if (!applicantType || !startYear || !count) {
                                    return Promise.resolve([]);
                                }

                                const params = new URLSearchParams({
                                    country_id: bulkFeeContext.countryId,
                                    applicant_type: applicantType,
                                    start_year: startYear,
                                    count: count,
                                });
                                if (bulkFeeContext.filingDate) {
                                    params.set('filing_date', bulkFeeContext.filingDate);
                                }
                                appendBulkFeeDates(params);

                                return fetch(`{{ route('patent.official-fees.api.by-country-type') }}?${params}`, {
                                        method: 'GET',
                                        headers: {
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                        }
                                    })
                                    .then(response => response.json())
                                    .then(result => {
                                        if (result.success && Array.isArray(result.years)) {
                                            bulkOfficialFeeYears = result.years;
                                            bulkDesignation = result.designation || null;
                                            if (result.currency) {
                                                document.getElementById('bulkCurrency').value = result.currency;
                                                document.getElementById('bulkCurrencyLabel').textContent = result.currency;
                                                document.getElementById('bulkSummaryCurrency').textContent = result.currency;
                                            }
                                            renderBulkRulesPreview();
                                            applyBulkYearDataToForm();
                                            updateBulkPreview();
                                            return result.years;
                                        }
                                        bulkOfficialFeeYears = [];
                                        bulkDesignation = null;
                                        renderCalcMethodAlert('bulkCalcMethod', null, []);
                                        return [];
                                    })
                                    .catch(error => {
                                        console.error('Error loading official fees:', error);
                                        bulkOfficialFeeYears = [];
                                        bulkDesignation = null;
                                        renderCalcMethodAlert('bulkCalcMethod', null, []);
                                        return [];
                                    });
                            }

                            function buildBulkFeeRowHtml(yearData, serviceFee) {
                                const feeYear = yearData.fee_year;
                                const exists = bulkFeeContext.existingYears.includes(feeYear);
                                const official = yearData.official_fee != null ? parseFloat(yearData.official_fee) || 0 : 0;
                                const penalty = parseFloat(yearData.penalty_amount) || 0;
                                const dueDate = yearData.due_date || '';
                                const dueMissingAttrs = dueDate
                                    ? ''
                                    : ` style="border-color:#ef4444;" title="${escapeCalcHtml(calcMethodI18n.noDatesError)}"`;
                                const penaltyHint = (yearData.penalty_tier_label || yearData.penalty_detail || '').replace(/"/g, '&quot;');
                                const overdueBadge = yearData.is_overdue
                                    ? '<span class="badge bg-danger ms-1" style="font-size:0.65rem">overdue</span>' : '';

                                return `
                                    <tr class="bulk-fee-row" data-fee-year="${feeYear}" data-rule-id="${yearData.id || ''}">
                                        <td>
                                            <span class="bulk-fee-year-badge ${exists ? 'exists' : ''}">Year ${feeYear}</span>
                                            ${exists ? '<small class="d-block text-warning mt-1" style="font-size:0.65rem">already exists</small>' : ''}
                                            ${overdueBadge}
                                        </td>
                                        <td><input type="date" class="bulk-fee-input bulk-fee-due" value="${dueDate}"${dueMissingAttrs}></td>
                                        <td><input type="number" class="bulk-fee-input bulk-fee-official" value="${official.toFixed(2)}" min="0" step="0.01" placeholder="0.00"></td>
                                        <td>
                                            <input type="number" class="bulk-fee-input bulk-fee-penalty" value="${penalty.toFixed(2)}" min="0" step="0.01" placeholder="0.00">
                                            ${penaltyHint ? `<div class="bulk-fee-penalty-hint" title="${penaltyHint}">${penaltyHint}</div>` : ''}
                                        </td>
                                        <td><input type="number" class="bulk-fee-input bulk-fee-service" value="${serviceFee.toFixed(2)}" min="0" step="0.01" placeholder="0.00"></td>
                                        <td class="text-end bulk-fee-row-total">0.00</td>
                                    </tr>
                                `;
                            }

                            function attachBulkFeeEditorListeners(tbody) {
                                tbody.querySelectorAll('.bulk-fee-official, .bulk-fee-penalty, .bulk-fee-service, .bulk-fee-due').forEach(input => {
                                    input.addEventListener('input', () => updateBulkFeeEditorTotals(tbody.id));
                                });
                            }

                            function updateBulkFeeEditorTotals(tbodyId) {
                                const tbody = document.getElementById(tbodyId);
                                if (!tbody) return;

                                let totalOfficial = 0;
                                let totalPenalty = 0;
                                let grand = 0;
                                const currency = document.getElementById('bulkCurrency').value || 'USD';

                                tbody.querySelectorAll('tr.bulk-fee-row').forEach(row => {
                                    const official = parseFloat(row.querySelector('.bulk-fee-official')?.value) || 0;
                                    const penalty = parseFloat(row.querySelector('.bulk-fee-penalty')?.value) || 0;
                                    const service = parseFloat(row.querySelector('.bulk-fee-service')?.value) || 0;
                                    const rowTotal = official + penalty + service;
                                    row.querySelector('.bulk-fee-row-total').textContent = rowTotal.toFixed(2);
                                    totalOfficial += official;
                                    totalPenalty += penalty;
                                    grand += rowTotal;
                                });

                                if (tbodyId === 'bulkRulesPreviewBody') {
                                    document.getElementById('bulkSummaryOfficial').textContent = totalOfficial.toFixed(2);
                                    document.getElementById('bulkSummaryPenalty').textContent = totalPenalty.toFixed(2);
                                    document.getElementById('bulkSummaryGrand').textContent = grand.toFixed(2);
                                    document.getElementById('bulkSummaryCurrency').textContent = currency;
                                    document.getElementById('bulkCurrencyLabel').textContent = currency;
                                    document.getElementById('bulkOfficialFee').value = totalOfficial.toFixed(2);
                                    const rowCount = tbody.querySelectorAll('tr.bulk-fee-row').length;
                                    document.getElementById('bulkRulesPreviewMeta').textContent =
                                        rowCount + ' year(s) editable below — adjust due dates, fees, or penalties, then create.';
                                }

                                if (tbodyId === 'bulkFeeDistributeRows') {
                                    const grandEl = document.getElementById('bulkFeeDistributeGrandTotal');
                                    if (grandEl) grandEl.textContent = grand.toFixed(2);
                                    const mOfficial = document.getElementById('bulkModalSummaryOfficial');
                                    const mPenalty = document.getElementById('bulkModalSummaryPenalty');
                                    const mGrand = document.getElementById('bulkModalSummaryGrand');
                                    if (mOfficial) mOfficial.textContent = totalOfficial.toFixed(2);
                                    if (mPenalty) mPenalty.textContent = totalPenalty.toFixed(2);
                                    if (mGrand) mGrand.textContent = grand.toFixed(2);
                                }

                                updateBulkDistributeAlert();
                            }

                            function renderBulkFeeEditor(tbodyId, years) {
                                const tbody = document.getElementById(tbodyId);
                                const previewBox = document.getElementById('bulkRulesPreview');
                                const serviceFee = parseFloat(document.getElementById('bulkServiceFee').value) || 0;

                                if (!years.length) {
                                    if (tbodyId === 'bulkRulesPreviewBody') previewBox.classList.add('d-none');
                                    tbody.innerHTML = '';
                                    return;
                                }

                                tbody.innerHTML = years.map(y => buildBulkFeeRowHtml(y, serviceFee)).join('');
                                attachBulkFeeEditorListeners(tbody);
                                updateBulkFeeEditorTotals(tbodyId);

                                if (tbodyId === 'bulkRulesPreviewBody') {
                                    previewBox.classList.remove('d-none');
                                }
                            }

                            function renderBulkRulesPreview() {
                                renderBulkFeeEditor('bulkRulesPreviewBody', bulkOfficialFeeYears);
                            }

                            function getFeesFromEditor(tbodyId) {
                                const fees = [];
                                const tbody = document.getElementById(tbodyId);
                                if (!tbody) return fees;

                                tbody.querySelectorAll('tr.bulk-fee-row').forEach(row => {
                                    fees.push({
                                        fee_year: parseInt(row.dataset.feeYear, 10),
                                        official_fee: parseFloat(row.querySelector('.bulk-fee-official').value) || 0,
                                        late_fees: parseFloat(row.querySelector('.bulk-fee-penalty').value) || 0,
                                        service_fee: parseFloat(row.querySelector('.bulk-fee-service').value) || 0,
                                        due_date: row.querySelector('.bulk-fee-due').value || null,
                                    });
                                });
                                return fees;
                            }

                            function getEditorYearsFromTable(tbodyId) {
                                return getFeesFromEditor(tbodyId).map(f => {
                                    const rule = getBulkYearRule(f.fee_year) || {};
                                    return {
                                        ...rule,
                                        fee_year: f.fee_year,
                                        official_fee: f.official_fee,
                                        penalty_amount: f.late_fees,
                                        due_date: f.due_date,
                                    };
                                });
                            }

                            function applyServiceToAllYears(tbodyId) {
                                const serviceFee = parseFloat(document.getElementById('bulkServiceFee').value) || 0;
                                document.getElementById(tbodyId).querySelectorAll('.bulk-fee-service').forEach(inp => {
                                    inp.value = serviceFee.toFixed(2);
                                });
                                updateBulkFeeEditorTotals(tbodyId);
                            }

                            function clearAllPenalties(tbodyId) {
                                document.getElementById(tbodyId).querySelectorAll('.bulk-fee-penalty').forEach(inp => {
                                    inp.value = '0.00';
                                });
                                updateBulkFeeEditorTotals(tbodyId);
                            }

                            function applyBulkFeeMode(mode, tbodyId) {
                                tbodyId = tbodyId || 'bulkRulesPreviewBody';
                                const serviceFee = parseFloat(document.getElementById('bulkServiceFee').value) || 0;

                                if (mode === 'same') {
                                    renderBulkFeeEditor(tbodyId, bulkOfficialFeeYears);
                                    return;
                                }

                                const rows = document.getElementById(tbodyId).querySelectorAll('tr.bulk-fee-row');
                                const count = rows.length;
                                if (!count) return;

                                const totalOfficial = bulkOfficialFeeYears.reduce((s, y) => s + (parseFloat(y.official_fee) || 0), 0);
                                const totalPenalty = bulkOfficialFeeYears.reduce((s, y) => s + (parseFloat(y.penalty_amount) || 0), 0);

                                rows.forEach((row, index) => {
                                    let official = Math.round((totalOfficial / count) * 100) / 100;
                                    let penalty = Math.round((totalPenalty / count) * 100) / 100;
                                    let service = Math.round((serviceFee / count) * 100) / 100;

                                    if (index === count - 1) {
                                        official = Math.round((totalOfficial - official * (count - 1)) * 100) / 100;
                                        penalty = Math.round((totalPenalty - penalty * (count - 1)) * 100) / 100;
                                        service = Math.round((serviceFee - service * (count - 1)) * 100) / 100;
                                    }

                                    row.querySelector('.bulk-fee-official').value = official.toFixed(2);
                                    row.querySelector('.bulk-fee-penalty').value = penalty.toFixed(2);
                                    row.querySelector('.bulk-fee-service').value = service.toFixed(2);
                                });

                                updateBulkFeeEditorTotals(tbodyId);
                            }

                            function openBulkReviewModal() {
                                const inlineRows = document.querySelectorAll('#bulkRulesPreviewBody tr.bulk-fee-row').length;
                                if (!inlineRows) {
                                    loadOfficialFeeForBulk();
                                    return;
                                }

                                const mergedYears = getEditorYearsFromTable('bulkRulesPreviewBody');
                                renderBulkFeeEditor('bulkFeeDistributeRows', mergedYears);
                                renderCalcMethodAlert('bulkModalCalcMethod', bulkDesignation, bulkOfficialFeeYears);

                                const currency = document.getElementById('bulkCurrency').value || 'USD';
                                document.getElementById('bulkModalCurrency').textContent = currency;

                                const hint = document.getElementById('bulkFeeDistributeHint');
                                hint.innerHTML = '<i class="fas fa-pen me-1"></i> All fields are editable. Changes here sync when you confirm.';

                                bulkFeeDistributeContext = buildBulkSubmitContext();
                                new bootstrap.Modal(document.getElementById('bulkFeeDistributeModal')).show();
                            }

                            function buildBulkSubmitContext(event) {
                                const startYear = parseInt(document.getElementById('bulkStartYear').value, 10);
                                const count = parseInt(document.getElementById('bulkCount').value, 10);
                                const serviceFee = parseFloat(document.getElementById('bulkServiceFee').value) || 0;
                                const fees = getFeesFromEditor('bulkRulesPreviewBody');
                                const totalOfficial = fees.reduce((s, f) => s + f.official_fee, 0);
                                const totalPenalty = fees.reduce((s, f) => s + f.late_fees, 0);
                                const firstDue = fees.find(f => f.due_date)?.due_date
                                    || document.getElementById('bulkDueDate')?.value
                                    || null;

                                return {
                                    startYear,
                                    count,
                                    dueDate: firstDue,
                                    status: document.getElementById('bulkStatus').value,
                                    officialFee: totalOfficial,
                                    serviceFee,
                                    enteredOfficial: totalOfficial,
                                    enteredService: serviceFee,
                                    enteredPenalty: totalPenalty,
                                    years: bulkOfficialFeeYears,
                                    triggerEvent: event || null,
                                };
                            }

                            function confirmBulkFeeDistribution() {
                                if (!bulkFeeDistributeContext) return;

                                const modalFees = getFeesFromEditor('bulkFeeDistributeRows');
                                const modalYears = bulkOfficialFeeYears.filter(y => modalFees.some(f => f.fee_year === Number(y.fee_year)));
                                if (modalYears.some(y => ['no_dates', 'error'].includes(y.due_date_source)) || modalFees.some(f => !f.due_date)) {
                                    alert('❌ ' + calcMethodConfirmText(bulkDesignation, modalYears));
                                    return;
                                }
                                if (!confirm(calcMethodConfirmText(bulkDesignation, modalYears))) {
                                    return;
                                }
                                renderBulkFeeEditor('bulkRulesPreviewBody', modalFees.map(f => ({
                                    fee_year: f.fee_year,
                                    official_fee: f.official_fee,
                                    penalty_amount: f.late_fees,
                                    due_date: f.due_date,
                                    is_overdue: getBulkYearRule(f.fee_year)?.is_overdue,
                                    penalty_tier_label: getBulkYearRule(f.fee_year)?.penalty_tier_label,
                                    penalty_detail: getBulkYearRule(f.fee_year)?.penalty_detail,
                                })));

                                bootstrap.Modal.getInstance(document.getElementById('bulkFeeDistributeModal')).hide();
                                submitBulkAnnualFees(bulkFeeDistributeContext, modalFees);
                            }

                            function updateBulkDuePenaltyWindow() {
                                const startYear = parseInt(document.getElementById('bulkStartYear')?.value, 10);
                                const withRule = getBulkYearRule(startYear)
                                    || (bulkOfficialFeeYears || []).find(y => y.found && (y.penalty_rules || y.due_date));
                                renderDuePenaltyWindow('bulkDuePenaltyWindow', withRule || null);
                            }

                            function applyBulkYearDataToForm() {
                                const count = parseInt(document.getElementById('bulkCount').value) || 1;
                                const startYear = parseInt(document.getElementById('bulkStartYear').value, 10);
                                const firstYear = getBulkYearRule(startYear);

                                const totalOfficial = bulkOfficialFeeYears
                                    .filter(y => y.official_fee != null)
                                    .reduce((sum, y) => sum + (parseFloat(y.official_fee) || 0), 0);

                                document.getElementById('bulkOfficialFee').value = totalOfficial > 0 ? totalOfficial.toFixed(2) : '';

                                if (firstYear?.due_date) {
                                    document.getElementById('bulkDueDate').value = firstYear.due_date;
                                    const statusEl = document.getElementById('bulkDueDateStatus');
                                    if (statusEl) {
                                        const withDates = bulkOfficialFeeYears.filter(y => y.due_date).length;
                                        statusEl.textContent = `${withDates}/${bulkOfficialFeeYears.length} years auto · e.g. ${firstYear.due_date}`;
                                    }
                                } else {
                                    document.getElementById('bulkDueDate').value = '';
                                    const statusEl = document.getElementById('bulkDueDateStatus');
                                    if (statusEl) {
                                        statusEl.textContent = '{{ __("Missing dates — set Filing/PCT/Grant above") }}';
                                    }
                                }

                                updateBulkDuePenaltyWindow();
                                updateBulkDistributeAlert();
                                renderCalcMethodAlert('bulkCalcMethod', bulkDesignation, bulkOfficialFeeYears);
                            }

                            function updateBulkPreview() {
                                const startYear = parseInt(document.getElementById('bulkStartYear').value, 10);
                                const count = parseInt(document.getElementById('bulkCount').value) || 1;
                                const endYear = Math.min(startYear + count - 1, 20);
                                const previewStartYear = document.getElementById('previewStartYear');
                                const bulkPreview = document.getElementById('bulkPreview');

                                previewStartYear.textContent = startYear;
                                bulkPreview.innerHTML =
                                    `Will create <strong>${count}</strong> fee(s) for Years <strong>${startYear}</strong>` +
                                    (count > 1 ? `–<strong>${endYear}</strong>` : '') +
                                    (bulkOfficialFeeYears.length ? ' — fees loaded from official rules' : '');

                                updateBulkDistributeAlert();
                            }

                            function updateBulkDistributeAlert() {
                                const count = parseInt(document.getElementById('bulkCount').value) || 1;
                                const alertBox = document.getElementById('bulkDistributeAlert');
                                const alertText = document.getElementById('bulkDistributeAlertText');
                                const currency = document.getElementById('bulkCurrency').value || 'USD';

                                if (count <= 1) {
                                    alertBox.classList.add('d-none');
                                    return;
                                }

                                const fees = getFeesFromEditor('bulkRulesPreviewBody');
                                const officialFee = fees.length
                                    ? fees.reduce((s, f) => s + f.official_fee, 0)
                                    : parseFloat(document.getElementById('bulkOfficialFee').value) || 0;
                                const totalPenalty = fees.length
                                    ? fees.reduce((s, f) => s + f.late_fees, 0)
                                    : bulkOfficialFeeYears.reduce((s, y) => s + (parseFloat(y.penalty_amount) || 0), 0);
                                const serviceTotal = fees.length
                                    ? fees.reduce((s, f) => s + f.service_fee, 0)
                                    : (parseFloat(document.getElementById('bulkServiceFee').value) || 0) * count;
                                const grand = officialFee + totalPenalty + serviceTotal;

                                alertBox.classList.remove('d-none');

                                if (fees.length || officialFee > 0) {
                                    alertText.innerHTML =
                                        `<strong>${count}</strong> fees ready — edit the table below, then click <strong>Add Multiple Fees</strong>. ` +
                                        `Grand total <strong>${grand.toFixed(2)} ${currency}</strong> ` +
                                        `(official ${officialFee.toFixed(2)}` +
                                        (totalPenalty > 0 ? ` + penalty ${totalPenalty.toFixed(2)}` : '') +
                                        ` + service ${serviceTotal.toFixed(2)}).`;
                                } else {
                                    alertText.innerHTML =
                                        `Select Applicant Type to load editable per-year fees from official rules.`;
                                }
                            }

                            async function bulkAddAnnualFees(event) {
                                const startYear = parseInt(document.getElementById('bulkStartYear').value, 10);
                                const count = parseInt(document.getElementById('bulkCount').value, 10);
                                const btn = event?.target || document.getElementById('bulkAddFeesBtn');

                                if (!document.getElementById('bulkApplicantType').value) {
                                    alert('❌ Please select Applicant Type');
                                    return;
                                }

                                if (count < 1 || count > 20) {
                                    alert('❌ Number of fees must be between 1 and 20');
                                    return;
                                }

                                const originalText = btn.innerHTML;
                                btn.disabled = true;
                                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Loading...';

                                let fees = getFeesFromEditor('bulkRulesPreviewBody');
                                if (fees.length !== count) {
                                    const years = await fetchBulkOfficialFees(startYear, count);
                                    btn.disabled = false;
                                    btn.innerHTML = originalText;
                                    if (!years.length) {
                                        alert('❌ No official fee rules found. Configure under Patents → Official Fees.');
                                        return;
                                    }
                                    fees = getFeesFromEditor('bulkRulesPreviewBody');
                                } else {
                                    btn.disabled = false;
                                    btn.innerHTML = originalText;
                                }

                                if (!fees.length) {
                                    alert('❌ No fee rows to create.');
                                    return;
                                }

                                const requestedYears = fees.map(f => f.fee_year);
                                const methodYears = bulkOfficialFeeYears.filter(y => requestedYears.includes(Number(y.fee_year)));
                                const blocked = methodYears.some(y => ['no_dates', 'error'].includes(y.due_date_source));
                                if (blocked) {
                                    alert('❌ ' + calcMethodConfirmText(bulkDesignation, methodYears));
                                    return;
                                }

                                const missingDue = fees.some(f => !f.due_date);
                                if (missingDue) {
                                    alert('❌ {{ __("Some years have no due date. Save Filing/PCT/Grant date on this country page and configure Official Fee Rules (due-date calculation). Base Due Date is no longer used.") }}');
                                    return;
                                }

                                const currency = document.getElementById('bulkCurrency').value || 'USD';
                                const grand = fees.reduce((s, f) => s + f.official_fee + f.late_fees + f.service_fee, 0);
                                const lines = fees.map(f =>
                                    `Year ${f.fee_year}: ${f.official_fee.toFixed(2)} + ${f.late_fees.toFixed(2)} penalty + ${f.service_fee.toFixed(2)} service = ${(f.official_fee + f.late_fees + f.service_fee).toFixed(2)}`
                                ).join('\n');

                                if (!confirm(`Create ${count} annual fee(s)?\n\n${calcMethodConfirmText(bulkDesignation, methodYears)}\n\n${lines}\n\nGrand total: ${grand.toFixed(2)} ${currency}`)) {
                                    return;
                                }

                                const context = buildBulkSubmitContext(event);
                                context.count = count;
                                submitBulkAnnualFees(context, fees);
                            }

                            function submitBulkAnnualFees(context, fees) {
                                const data = {
                                    patent_id: {{ $application->id }},
                                    country_id: {{ $countryDetails->country_id }},
                                    country_detail_id: {{ $countryDetails->id }},
                                    start_year: context.startYear,
                                    count: context.count,
                                    fees: fees,
                                    status: context.status,
                                    currency: document.getElementById('bulkCurrency').value || 'USD',
                                    _token: '{{ csrf_token() }}'
                                };
                                // Optional: only send due_date_base if somehow needed as last resort
                                if (context.dueDate) {
                                    data.due_date_base = context.dueDate;
                                }

                                const btn = context.triggerEvent?.target || document.getElementById('bulkAddFeesBtn');
                                const originalText = btn.innerHTML;
                                btn.disabled = true;
                                btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Creating...';

                                fetch('{{ route('patent.annual-fees-management.bulk-store') }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                            'Accept': 'application/json'
                                        },
                                        body: JSON.stringify(data)
                                    })
                                    .then(response => response.json())
                                    .then(result => {
                                        if (result.success) {
                                            let message = `✅ ${result.message}`;
                                            if (result.created_count > 0) {
                                                message += `\n\nCreated ${result.created_count} fee(s):`;
                                                result.created.forEach(fee => {
                                                    const amt = fee.amount != null ? ` — ${parseFloat(fee.amount).toFixed(2)}` : '';
                                                    message += `\n- Year ${fee.year} (Due: ${fee.due_date})${amt}`;
                                                });
                                            }
                                            if (result.skipped_count > 0) {
                                                message += `\n\n⚠️ Skipped ${result.skipped_count} existing fee(s)`;
                                            }
                                            alert(message);
                                            location.reload();
                                        } else {
                                            alert('❌ Error: ' + (result.message || 'Failed to add annual fees'));
                                        }
                                    })
                                    .catch(error => {
                                        alert('❌ Error: ' + error.message);
                                    })
                                    .finally(() => {
                                        btn.disabled = false;
                                        btn.innerHTML = originalText;
                                    });
                            }

                            function loadOfficialFeeForBulk() {
                                const startYear = parseInt(document.getElementById('bulkStartYear').value, 10);
                                const count = parseInt(document.getElementById('bulkCount').value) || 1;
                                const loadingEl = document.getElementById('bulkRulesLoading');

                                if (!document.getElementById('bulkApplicantType').value || !startYear || !count) {
                                    bulkOfficialFeeYears = [];
                                    bulkDesignation = null;
                                    renderCalcMethodAlert('bulkCalcMethod', null, []);
                                    document.getElementById('bulkOfficialFee').value = '';
                                    document.getElementById('bulkRulesPreview').classList.add('d-none');
                                    updateBulkPreview();
                                    updateBulkDistributeAlert();
                                    return;
                                }

                                loadingEl.classList.remove('d-none');

                                fetchBulkOfficialFees(startYear, count)
                                    .finally(() => {
                                        loadingEl.classList.add('d-none');
                                        updateBulkDistributeAlert();
                                    });
                            }

                            // Update preview when inputs change
                            document.addEventListener('DOMContentLoaded', function() {
                                document.getElementById('bulkStartYear').addEventListener('change', function() {
                                    updateBulkPreview();
                                    loadOfficialFeeForBulk();
                                });
                                document.getElementById('bulkCount').addEventListener('input', function() {
                                    updateBulkPreview();
                                    loadOfficialFeeForBulk();
                                });
                                document.getElementById('bulkCount').addEventListener('change', function() {
                                    updateBulkPreview();
                                    loadOfficialFeeForBulk();
                                });
                                document.getElementById('bulkApplicantType').addEventListener('change', loadOfficialFeeForBulk);
                                document.getElementById('bulkServiceFee').addEventListener('input', function() {
                                    applyServiceToAllYears('bulkRulesPreviewBody');
                                    updateBulkDistributeAlert();
                                });
                                updateBulkPreview();
                            });

                            function handleYearClick(year, feeId) {
                                if (feeId) {
                                    window.open('{{ route('patent.annual-fees-management.show', '__ID__') }}'.replace('__ID__', feeId), '_blank');
                                } else {
                                    document.getElementById('quickFeeYear').value = year;
                                    document.getElementById('quickFeeYear').scrollIntoView({
                                        behavior: 'smooth',
                                        block: 'center'
                                    });
                                    document.getElementById('quickOfficialFee').focus();
                                }
                            }

                            // Initialize tooltips
                            document.addEventListener('DOMContentLoaded', function() {
                                var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                                tooltipTriggerList.map(function(el) {
                                    return new bootstrap.Tooltip(el);
                                });
                            });
                        </script>
                        @else
                        <div class="alert alert-secondary mt-4">
                            <i class="fas fa-unlink me-1"></i>
                            {{ __('Transactions and Annual Fees are unavailable until this designation is linked to a valid main patent application.') }}
                        </div>
                        @endif

                    </div>
                    <div class="card-footer text-end mt-3">
                        @if (Auth::user()->department_id == 1 || Auth::user()->role_id == 1)
                            <button class="btn btn-success">{{ __('Update') }}</button>
                        @endif
                    </div>
            </form>
        </div>
    </div>

    <!-- Sub-Applications Section (Recursive) -->
    <div class="container mt-4">
        <div class="card shadow rounded-3">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-sitemap me-2"></i>{{ __('Sub-Applications') }}
                    <span class="badge bg-light text-dark ms-2">{{ $subApplications->count() ?? 0 }}</span>
                </h5>
                @if (Auth::user()->department_id == 1 || Auth::user()->role_id == 1)
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal"
                        data-bs-target="#createSubAppModal">
                        <i class="fas fa-plus me-1"></i> {{ __('Add Sub-Application') }}
                    </button>
                @endif
            </div>
            <div class="card-body">
                @if (isset($subApplications) && $subApplications->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('Country') }}</th>
                                    <th>{{ __('Filing No') }}</th>
                                    <th>{{ __('Filing Date') }}</th>
                                    <th>{{ __('AIPT Ref') }}</th>
                                    <th>{{ __('Route') }}</th>
                                    <th>{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($subApplications as $index => $subApp)
                                    <tr>
                                        <td>{{ $index + 1 }}</td>
                                        <td>
                                            <span class="badge bg-primary">{{ $subApp->country_name }}</span>
                                        </td>
                                        <td>{{ $subApp->filing_no ?? '-' }}</td>
                                        <td>{{ $subApp->filing_date ? \Carbon\Carbon::parse($subApp->filing_date)->format('Y-m-d') : '-' }}
                                        </td>
                                        <td>{{ $subApp->aipt_ref ?? '-' }}</td>
                                        <td>
                                            @php
                                                $subDetail = DB::table('pt_country_details_tkts')
                                                    ->where('id', $subApp->sub_id)
                                                    ->first();
                                            @endphp
                                            <span class="badge bg-secondary">{{ $subDetail->route ?? '-' }}</span>
                                        </td>
                                        <td>
                                            <a href="{{ route('patent.applications.country-details.edit', $subApp->sub_id) }}"
                                                class="btn btn-sm btn-warning">
                                                <i class="fas fa-edit"></i> {{ __('Edit') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>
                        No sub-applications found. Click "Add Sub-Application" to create one.
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Bulk Fee Distribution Modal -->
    <div class="modal fade" id="bulkFeeDistributeModal" tabindex="-1" aria-labelledby="bulkFeeDistributeModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);">
                    <h5 class="modal-title" id="bulkFeeDistributeModalLabel">
                        <i class="fas fa-table me-2"></i>{{ __('Review & edit fees across years') }}
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <div id="bulkModalCalcMethod" class="mb-3 d-none" style="background:#0f172a; border-radius:8px;"></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="border rounded p-2 text-center bg-light">
                                <small class="text-muted d-block">{{ __('Currency') }}</small>
                                <strong id="bulkModalCurrency">{{ __('USD') }}</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="border rounded p-2 text-center bg-light">
                                <small class="text-muted d-block">{{ __('Base Official') }}</small>
                                <strong class="text-primary" id="bulkModalSummaryOfficial">0.00</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="border rounded p-2 text-center bg-light">
                                <small class="text-muted d-block">{{ __('Penalties') }}</small>
                                <strong class="text-warning" id="bulkModalSummaryPenalty">0.00</strong>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="border rounded p-2 text-center" style="background:#ecfdf5;border-color:#a7f3d0!important">
                                <small class="text-muted d-block">{{ __('Grand Total') }}</small>
                                <strong class="text-success" id="bulkModalSummaryGrand">0.00</strong>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="applyBulkFeeMode('same', 'bulkFeeDistributeRows')">
                            <i class="fas fa-undo me-1"></i> {{ __('Reset from rules') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="applyServiceToAllYears('bulkFeeDistributeRows')">
                            <i class="fas fa-sync me-1"></i> {{ __('Apply service to all') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning" onclick="clearAllPenalties('bulkFeeDistributeRows')">
                            <i class="fas fa-eraser me-1"></i> {{ __('Clear penalties') }}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="applyBulkFeeMode('even', 'bulkFeeDistributeRows')">
                            <i class="fas fa-divide me-1"></i> {{ __('Split evenly') }}
                        </button>
                    </div>
                    <div class="table-responsive rounded-3 bulk-fee-editor-wrap">
                        <table class="table table-sm bulk-fee-editor-table mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Year') }}</th>
                                    <th style="min-width:140px">{{ __('Due Date') }}</th>
                                    <th style="min-width:110px">{{ __('Official') }}</th>
                                    <th style="min-width:110px">{{ __('Penalty') }}</th>
                                    <th style="min-width:110px">{{ __('Service') }}</th>
                                    <th class="text-end">{{ __('Total') }}</th>
                                </tr>
                            </thead>
                            <tbody id="bulkFeeDistributeRows"></tbody>
                            <tfoot>
                                <tr style="border-top:2px solid rgba(139,92,246,0.3)">
                                    <th colspan="5" class="text-end text-muted">{{ __('Grand Total') }}</th>
                                    <th class="text-end text-success fs-6" id="bulkFeeDistributeGrandTotal">0.00</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div id="bulkFeeDistributeHint" class="alert alert-info small mb-0 mt-3 py-2"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary" id="bulkFeeDistributeConfirmBtn"
                        onclick="confirmBulkFeeDistribution()"
                        style="background: linear-gradient(135deg, #8b5cf6, #7c3aed); border: none;">
                        <i class="fas fa-check me-1"></i> {{ __('Confirm & create fees') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Sub-Application Modal -->
    @if (Auth::user()->department_id == 1 || Auth::user()->role_id == 1)
        <div class="modal fade" id="createSubAppModal" tabindex="-1" aria-labelledby="createSubAppModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-info text-white">
                        <h5 class="modal-title" id="createSubAppModalLabel">
                            <i class="fas fa-plus-circle me-2"></i>{{ __('Create Sub-Application') }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="{{ __('Close') }}"></button>
                    </div>
                    <form action="{{ route('patent.applications.country-details.create-sub', $countryDetails->id) }}"
                        method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Country') }} <span class="text-danger">*</span></label>
                                    <select name="country_id" class="form-select select2" required>
                                        <option value="">{{ __('-- Select Country --') }}</option>
                                        @foreach ($countries as $country)
                                     <option value="{{ $country->id }}" {{ $countryDetails->country_id == $country->id ? 'selected' : '' }} >{{ $country->name }}</option>

                                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                        <div class="col-md-4 mt-3"> <label for="route" class="form-label">{{ __('Route') }}</label>
                        <select name="route" id="sub_route" class="form-control">
                            <option value="">{{ __('-- Select Route --') }}</option>
                            @foreach ($designationRouteOptions as $routeValue => $routeLabel)
                                <option value="{{ $routeValue }}" @selected($countryDetails->route === $routeValue)>{{ $routeLabel }}</option>
                            @endforeach
                        </select>
                    </div>


                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Filing No') }}</label>
                                    <input type="text" name="filing_no" class="form-control">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Filing Date') }}</label>
                                    <input type="date" name="filing_date" class="form-control">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Priority No') }}</label>
                                    <input type="text" name="priority_no" class="form-control"  value="{{ $countryDetails->priority_no }}">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Priority Date') }}</label>
                                    <input type="date" name="priority_date" class="form-control" value="{{ $countryDetails->priority_date }}">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('PCT No') }}</label>
                                    <input type="text" name="pct_no" class="form-control" value="{{ $countryDetails->pct_no }}">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('PCT Date') }}</label>
                                    <input type="date" name="pct_date" class="form-control" value="{{ $countryDetails->pct_date }}">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Associate') }}</label>
                                    <select name="associate_id" class="form-select select2">
                                        <option value="">{{ __('-- Select Associate --') }}</option>
                                        @foreach ($associates as $associate)
                                        <option value="{{ $associate->id }}" {{ $countryDetails->associate_id == $associate->id ? 'selected' : '' }}>{{ $associate->associate_name }}</option>
                                            <option value="{{ $associate->id }}">{{ $associate->associate_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Procedure (Method)</label>
                                    <select name="methode_id" class="form-select select2">
                                        <option value="">{{ __('-- Select Procedure --') }}</option>
                                        @foreach ($methods as $method)
                                            <option value="{{ $method->id }}">{{ $method->methode_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">{{ __('Status') }}</label>
                                    <select name="procedure_id" class="form-select select2">
                                        <option value="">{{ __('-- Select Status --') }}</option>
                                        @foreach ($procedures as $procedure)
                                            <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-info">
                                <i class="fas fa-save me-1"></i> {{ __('Create Sub-Application') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @push('scripts')
        {{-- Select2 --}}
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            $(function() {
                $('.select2').select2({
                    width: '100%'
                });

                $('#methode_select').on('change', function() {
                    $('#dateTypeWrapper').toggle($(this).find(':selected').data('deadline') == 1);
                });
            });

            function addAttachment() {
                const keyInput = document.getElementById('newAttachmentKey');
                const key = keyInput.value.trim().toLowerCase();

                if (!key) {
                    alert("برجاء إدخال اسم المرفق");
                    return;
                }

                // لو العنصر مكرر
                if (document.querySelector('[data-key="' + key + '"]')) {
                    alert("هذا المرفق موجود بالفعل");
                    return;
                }

                const container = document.getElementById('attachmentContainer');

                const div = document.createElement('div');
                div.className = 'attachment-item';
                div.setAttribute('data-key', key);
                div.style = 'background-color: #dc3545; padding: 10px 15px; border-radius: 8px; min-width: 160px;';

                div.innerHTML = `
            <label style="color: white; font-weight: bold; display: flex; align-items: center;">
                <input type="checkbox" name="attachment[${key}]" value="1" checked style="margin-right: 8px;">
                ${key.toUpperCase()}
            </label>
            <button type="button" onclick="removeAttachment(this)" style="margin-top: 5px; background-color: transparent; border: none; color: white; font-size: 18px;">
                ❌
            </button>
        `;

                container.appendChild(div);
                keyInput.value = '';
            }

            function removeAttachment(btn) {
                const div = btn.closest('.attachment-item');
                div.remove();
            }
            let currentMethodeId = "{{ $countryDetails->methode_id }}";

            $(document).ready(function() {
                $('.select2').select2({
                    width: '100%'
                });

                let currentMethodeId = "{{ $countryDetails->methode_id }}"; // الميثود الحالية
                var deadlines = @json($has_deadline);

                $('#methode_select').on('change', function() {
                    var selectedOption = $(this).find('option:selected');
                    var selectedId = selectedOption.val();
                    var hasDeadline = selectedOption.data('deadline');

                    // If same method AND deadlines already exist → HIDE (no need to re-select date type)
                    if (selectedId == currentMethodeId && deadlines[0] != null) {
                        $('#dateTypeWrapper').hide();
                        $('#manualDateInput').hide();
                        $('#yourButtonWrapper').hide();
                        return;
                    }

                    // Show if method has deadline flag = 1 (regardless of existing deadlines for different method)
                    if (hasDeadline == 1) {
                        $('#dateTypeWrapper').show();
                        $('#yourButtonWrapper').show();
                    } else {
                        $('#dateTypeWrapper').hide();
                        $('#manualDateInput').hide();
                        $('#yourButtonWrapper').hide();
                    }
                });

                $('#date_type_select').on('change', function() {
                    if ($(this).val() === 'manual') {
                        $('#manualDateInput').show();
                    } else {
                        $('#manualDateInput').hide();
                    }
                });
            });


            $(document).on('change', '.mark-done-checkbox', function() {
                const checkbox = $(this);
                const id = checkbox.data('id');

                $.ajax({
                    url: `/patents/country-details/${id}/done`,
                    method: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        _method: 'PUT', // Laravel يحتاج هذا حتى لو الميثود POST
                        is_done: checkbox.is(':checked') ? 1 : 0
                    },
                    success: function(res) {
                        console.log('تم التحديث بنجاح');
                        checkbox.prop('disabled', true); // اختياري: تمنع التعديل بعد التحديث
                    },
                    error: function() {
                        alert('حدث خطأ أثناء التحديث');
                        checkbox.prop('checked', !checkbox.is(':checked'));
                    }
                });
            });


            $(document).ready(function() {
                let priorityIndex = {{ isset($extraPriorities) ? count($extraPriorities) : 0 }};

                $('#addPriorityBtn').click(function() {
                    const newRow = `
            <div class="row mb-2 priority-row">
                <div class="col-md-5">
                    <input type="text" name="priority_extra[${priorityIndex}][no]" class="form-control" placeholder="Priority No">
                </div>
                <div class="col-md-5">
                    <input type="date" name="priority_extra[${priorityIndex}][date]" class="form-control">
                </div>
                <div class="col-md-2 text-center">
                    <button type="button" class="btn btn-danger remove-priority">🗑</button>
                </div>
            </div>
        `;
                    $('#extraPrioritiesContainer').append(newRow);
                    priorityIndex++;
                });

                $(document).on('click', '.remove-priority', function() {
                    $(this).closest('.priority-row').remove();
                });
            });
        </script>

        <script>
            $(document).ready(function() {
                $('#methode_select').change(function() {
                    var method_id = $(this).val();

                    // بناء رابط الـ route ديناميكياً
                    let url = "{{ route('patent.procedures.by_method', ':id') }}";
                    url = url.replace(':id', method_id);

                    if (method_id) {
                        $.ajax({
                            url: url,
                            type: 'GET',
                            success: function(data) {
                                var procedureSelect = $('#procedure_select');
                                procedureSelect.empty(); // تنظيف الاختيارات
                                procedureSelect.append('<option value="">Select</option>');
                                $.each(data, function(key, procedure) {
                                    procedureSelect.append('<option value="' + procedure
                                        .id + '">' + procedure.procedure_name +
                                        '</option>');
                                });
                                procedureSelect.trigger('change'); // لتحديث Select2
                            },
                            error: function() {
                                alert('حدث خطأ أثناء جلب الإجراءات.');
                            }
                        });
                    } else {
                        $('#procedure_select').empty().append('<option value="">Select</option>');
                    }
                });
            });
        </script>
    @endpush
@endsection
