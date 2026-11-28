@extends('patent::layouts.master')


@section('title', __('Add New Design Ticket'))

@section('content')
<div class="container mt-4">
    <div class="card shadow rounded-3">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">{{ __('Create Patent Design') }}</h4>
        </div>

        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">
                    <strong>{{ __('Validation Errors:') }}</strong>
                    <ul class="mb-0 mt-2">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('patent.design.store') }}" method="POST">
                @csrf

                <div class="row">
                    <div class="col-md-6 mt-3">
                        <label for="client_ref" class="form-label">{{ __('Client Ref') }}</label>
                        <input type="text" name="client_ref" class="form-control" value="{{ old('client_ref') }}">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="aipt_ref" class="form-label">{{ __('AIPT Ref') }}</label>
                        <input type="text" name="aipt_ref" class="form-control" value="{{ old('aipt_ref') }}">
                    </div>

                    <div class="col-md-12 mt-3">
                        <label for="design_title" class="form-label">{{ __('Design Title') }}</label>
                        <input type="text" name="design_title" class="form-control" value="{{ old('design_title') }}">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="pct_no" class="form-label">{{ __('Filing No') }}</label>
                        <input type="text" name="filing_no" class="form-control" value="{{ old('filing_no') }}">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="pct_date" class="form-label">{{ __('Filling Date') }}</label>
                        <input type="date" name="filing_date" class="form-control" value="{{ old('filing_date') }}">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="procedure_id" class="form-label">
                            {{ __('Procedure') }} 
                            <a href="{{ route('patent.procedures.index') }}" target="_blank" class="text-decoration-none" title="{{ __('Manage Procedures') }}">
                                <i class="fas fa-external-link-alt text-info"></i>
                            </a>
                        </label>
                        <select name="procedure_id" class="form-control select2" id="procedure_id">
                            <option value="">{{ __('-- Select Procedure --') }}</option>
                            @foreach ($procedures as $procedure)
                                <option value="{{ $procedure->id }}" @selected(old('procedure_id') == $procedure->id)>
                                    {{ $procedure->procedure_name }}
                                    @if($procedure->table_type != 'pt_design_tkts')
                                        ({{ str_replace('pt_', '', str_replace('_tkts', '', $procedure->table_type)) }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @php
                            $designProcedures = collect($procedures)->where('table_type', 'pt_design_tkts');
                        @endphp
                        @if($designProcedures->isEmpty() && $procedures->isNotEmpty())
                            <small class="text-warning">
                                <i class="fas fa-exclamation-triangle"></i> Showing all procedures. 
                                <a href="{{ route('patent.procedures.index') }}" target="_blank">{{ __('Add design-specific procedures') }}</a> for better organization.
                            </small>
                        @elseif($procedures->isEmpty())
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i> No procedures found. 
                                <a href="{{ route('patent.procedures.index') }}" target="_blank">{{ __('Add procedures') }}</a> with table type "Designs"
                            </small>
                        @endif
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="methode_id" class="form-label">
                            {{ __('Status') }}
                            <a href="{{ route('patent.methodes.index') }}" target="_blank" class="text-decoration-none" title="{{ __('Manage Statuses') }}">
                                <i class="fas fa-external-link-alt text-info"></i>
                            </a>
                        </label>
                        <select name="methode_id" class="form-control select2" id="methode_id">
                            <option value="">{{ __('-- Select Status --') }}</option>
                            @foreach ($methods as $status)
                                <option value="{{ $status->id }}" @selected(old('methode_id') == $status->id)>
                                    {{ $status->methode_name }}
                                    @if($status->table_type != 'pt_design_tkts')
                                        ({{ str_replace('pt_', '', str_replace('_tkts', '', $status->table_type)) }})
                                    @endif
                                </option>
                            @endforeach
                        </select>
                        @php
                            $designMethods = collect($methods)->where('table_type', 'pt_design_tkts');
                        @endphp
                        @if($designMethods->isEmpty() && $methods->isNotEmpty())
                            <small class="text-warning">
                                <i class="fas fa-exclamation-triangle"></i> Showing all statuses. 
                                <a href="{{ route('patent.methodes.index') }}" target="_blank">{{ __('Add design-specific statuses') }}</a> for better organization.
                            </small>
                        @elseif($methods->isEmpty())
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i> No statuses found. 
                                <a href="{{ route('patent.methodes.index') }}" target="_blank">{{ __('Add statuses') }}</a> with table type "Designs"
                            </small>
                        @endif
                    </div>


                    <div class="col-md-6 mt-3">
                        <label for="application_status" class="form-label">{{ __('Application Status') }}</label>
                        <select name="application_status" class="form-control select2">
                            <option value="">{{ __('-- Select Status --') }}</option>
                            <option value="Active" @selected(old('application_status') == 'Active')>{{ __('Active') }}</option>
                            <option value="Under filing" @selected(old('application_status') == 'Under filing')>{{ __('Under filing') }}</option>
                            <option value="Closed" @selected(old('application_status') == 'Closed')>{{ __('Closed') }}</option>
                            <option value="Transferred" @selected(old('application_status') == 'Transferred')>{{ __('Transferred') }}</option>
                            <option value="Rejected" @selected(old('application_status') == 'Rejected')>{{ __('Rejected') }}</option>
                            <option value="Inactive" @selected(old('application_status') == 'Inactive')>{{ __('Inactive') }}</option>
                            <option value="Abandon" @selected(old('application_status') == 'Abandon')>{{ __('Abandon') }}</option>
                            <option value="Inquiry" @selected(old('application_status') == 'Inquiry')>{{ __('Inquiry') }}</option>
                        </select>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="registration_no" class="form-label">{{ __('Registration No (Granting No.)') }}</label>
                        <input type="text" name="registration_no" class="form-control" value="{{ old('registration_no') }}">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="registration_date" class="form-label">{{ __('Registration Date (Granting Date)') }}</label>
                        <input type="date" name="registration_date" class="form-control" value="{{ old('registration_date') }}">
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="clients_fk" class="form-label">{{ __('Clients') }}</label>
                        <select name="clients_fk[]" class="form-control select2" multiple>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}" @if(collect(old('clients_fk'))->contains($client->id)) selected @endif>
                                    {{ $client->client_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="applicants_fk" class="form-label">{{ __('Applicants') }}</label>
                        <select name="applicants_fk[]" class="form-control select2" multiple>
                            @foreach ($applicants as $applicant)
                                <option value="{{ $applicant->id }}" @if(collect(old('applicants_fk'))->contains($applicant->id)) selected @endif>
                                    {{ $applicant->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="associate_fk" class="form-label">{{ __('Associates') }}</label>
                        <select name="associate_fk[]" class="form-control select2" multiple>
                            @foreach ($associates as $associate)
                                <option value="{{ $associate->id }}" @if(collect(old('associate_fk'))->contains($associate->id)) selected @endif>
                                    {{ $associate->associate_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="countries_fk" class="form-label">{{ __('Countries') }}</label>
                        <select name="countries_fk[]" class="form-control select2" multiple>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}" @if(collect(old('countries_fk'))->contains($country->id)) selected @endif>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="route" class="form-label">{{ __('Route') }}</label>
                        <select name="route" class="form-control select2">
                            <option value="">{{ __('-- Select Route --') }}</option>
                            <option value="PCT" @selected(old('route') == 'PCT')>{{ __('PCT') }}</option>
                            <option value="Regular" @selected(old('route') == 'Regular')>{{ __('Regular') }}</option>
                            <option value="Local" @selected(old('route') == 'Local')>{{ __('Local') }}</option>
                            <option value="***" @selected(old('route') == '***')>***</option>
                        </select>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label for="services_fk" class="form-label">{{ __('Services') }}</label>
                        <select name="services_fk[]" class="form-control select2" multiple>
                            @foreach ($service_types  as $service)
                                <option value="{{ $service->id }}" @if(collect(old('services_fk'))->contains($service->id)) selected @endif>
                                    {{ $service->service_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

   
     @if(Auth::user()->department_id==1 ||Auth::user()->role_id==1 )
                    <div class="col-md-12 mt-4">
                        <button type="submit" class="btn btn-success w-100">{{ __('Create Design') }}</button>
                    </div>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function () {
        // Initialize Select2 for all select boxes
        $('.select2').select2({
            placeholder: 'Select an option',
            allowClear: true,
            width: '100%'
        });
        
        // Debug: Log procedures and methods count
        console.log('Procedures loaded:', {{ $procedures->count() }});
        console.log('Methods loaded:', {{ $methods->count() }});
        
        // Ensure select boxes are visible and populated
        @if($procedures->isNotEmpty())
            console.log('Procedure select should have {{ $procedures->count() }} options');
        @endif
        
        @if($methods->isNotEmpty())
            console.log('Method select should have {{ $methods->count() }} options');
        @endif
    });
</script>
@endpush
