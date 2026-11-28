@extends('patent::layouts.master')

@section('title', __('Create Patent Application'))

@section('content')
    <div class="container mt-4">
        <div class="card shadow rounded-3">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">{{ __('Create Patent Application') }}</h4>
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

                <form action="{{ route('patent.applications.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        {{-- <div class="col-md-6 mt-3">
                        <label for="client_ref" class="form-label">{{ __('Client Ref') }}</label>
                        <input type="text" name="client_ref" class="form-control" value="{{ old('client_ref') }}">
                    </div> --}}
                        {{-- 
                    <div class="col-md-6 mt-3">
                        <label for="aipt_ref" class="form-label">{{ __('AIPT Ref') }}</label>
                        <input type="text" name="aipt_ref" class="form-control" value="{{ old('aipt_ref') }}">
                    </div> --}}

                        <div class="col-md-6 mt-3">
                            <label for="services_fk" class="form-label">{{ __('Services') }}</label>
                            <select name="services_fk[]" class="form-control select2" multiple>
                                @foreach ($service_types as $service)
                                    <option value="{{ $service->id }}" @if (collect(old('services_fk'))->contains($service->id)) selected @endif>
                                        {{ $service->service_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>


            <div class="col-md-6 mt-3">
                            <label for="clients_fk" class="form-label">{{ __('Client') }}</label>
                            <select name="clients_fk[]" class="form-control select2" multiple>
                                @foreach ($clients as $client)
                                    <option value="{{ $client->id }}" @if (collect(old('clients_fk'))->contains($client->id)) selected @endif>
                                        {{ $client->client_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mt-3">
                            <label for="applicants_fk" class="form-label">{{ __('Applicants') }}</label>
                            <select name="applicants_fk[]" class="form-control select2" multiple>
                                @foreach ($applicants as $applicant)
                                    <option value="{{ $applicant->id }}" @if (collect(old('applicants_fk'))->contains($applicant->id)) selected @endif>
                                        {{ $applicant->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>


                       
        <div class="col-md-6 mt-3">
                            <label for="countries_fk" class="form-label">{{ __('Countries') }}</label>
                            <select name="countries_fk[]" class="form-control select2" multiple>
                                @foreach ($countries as $country)
                                    <option value="{{ $country->id }}" @if (collect(old('countries_fk'))->contains($country->id)) selected @endif>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
            
                        <div class="col-md-12 mt-3">
                            <label for="route" class="form-label">{{ __('Route') }}</label>
                            <select name="route" id="route" class="form-control">
                                <option value="">{{ __('-- Select Route --') }}</option>
                                <option value="PCT" {{ old('route') == 'PCT' ? 'selected' : '' }}>{{ __('PCT') }}</option>
                                <option value="Paris" {{ old('route') == 'Paris' ? 'selected' : '' }}>{{ __('Paris Route') }}</option>
                              
                                <option value="National" {{ old('route') == 'National' ? 'selected' : '' }}>{{ __('National Phase') }}
                                </option>
                                   <option value="validation" {{ old('route') == 'validation' ? 'selected' : '' }}>{{ __('Validation') }}
                                </option>
                                <option value="UtilityModel" {{ old('route') == 'UtilityModel' ? 'selected' : '' }}>{{ __('Utility Model') }}</option>
                            </select>
                        </div>


                        <div class="col-md-6 mt-3">
                            <label for="priority_no" class="form-label">{{ __('Priority No') }}</label>
                            <input type="text" name="priority_no" class="form-control" value="{{ old('priority_no') }}">
                        </div>

                        <div class="col-md-6 mt-3">
                            <label for="priority_date" class="form-label">{{ __('Priority Date') }}</label>
                            <input type="date" name="priority_date" class="form-control"
                                value="{{ old('priority_date') }}">
                        </div>


                        <div class="col-md-6 mt-3">
                            <label for="pct_no" class="form-label">{{ __('PCT No') }}</label>
                            <input type="text" name="pct_no" class="form-control" value="{{ old('pct_no') }}">
                        </div>

                        <div class="col-md-6 mt-3">
                            <label for="pct_date" class="form-label">{{ __('PCT Date') }}</label>
                            <input type="date" name="pct_date" class="form-control" value="{{ old('pct_date') }}">
                        </div>
{{-- EP Fields Validation  --}}

                          <div class="col-md-6 mt-3">
                            <label for="ep_publication_number_priority_no" class="form-label">{{ __('EP Publication Number') }}</label>
                            <input type="text" name="ep_publication_number_priority_no" class="form-control" value="{{ old('ep_publication_number_priority_no') }}">
                        </div>

                        <div class="col-md-6 mt-3">
                            <label for="ep_publication_date_priority" class="form-label">{{ __('EP Publication Date') }}</label>
                            <input type="date" name="ep_publication_date_priority" class="form-control"
                                value="{{ old('ep_publication_date_priority') }}">
                        </div>
                        <div class="col-md-6 mt-3">
                            <label for="ep_filing_number_pct_no" class="form-label">{{ __('EP Filing Number') }}</label>
                            <input type="text" name="ep_filing_number_pct_no" class="form-control" value="{{ old('ep_filing_number_pct_no') }}">
                        </div>

                        <div class="col-md-6 mt-3">
                            <label for="ep_filing_date_pct_date" class="form-label">{{ __('EP Filing Date') }}</label>
                            <input type="date" name="ep_filing_date_pct_date" class="form-control" value="{{ old('ep_filing_date_pct_date') }}">
                        </div>


                        <div class="col-md-12 mt-3">
                            <label for="application_title" class="form-label">{{ __('Application Title') }}</label>
                            <input type="text" name="application_title" class="form-control"
                                value="{{ old('application_title') }}">
                        </div>

              



                        <div class="col-md-6 mt-3">
                            <label for="methode_id" class="form-label">{{ __('Status') }}</label>
                            <select name="methode_id" class="form-control select2">
                                <option disabled selected>{{ __('-- Select Status --') }}</option>

                                @foreach ($methods as $status)
                                    <option value="{{ $status->id }}" @selected(old('methode_id') == $status->id)>
                                        {{ $status->methode_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>



                        {{-- <div class="col-md-6 mt-3">
                            <label for="associate_fk" class="form-label">{{ __('Associates') }}</label>
                            <select name="associate_fk[]" class="form-control select2" multiple>
                                @foreach ($associates as $associate)
                                    <option value="{{ $associate->id }}" @if (collect(old('associate_fk'))->contains($associate->id)) selected @endif>
                                        {{ $associate->associate_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div> --}}

                


                        @if (Auth::user()->department_id == 1 || Auth::user()->role_id == 1)
                            <div class="col-md-12 mt-4">
                                <button type="submit" class="btn btn-success w-100">{{ __('Create Application') }}</button>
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
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        $(document).ready(function() {
            $('.select2').select2({
                width: '100%'
            });

            // عند تحميل الصفحة أو عند تغيير القيمة
            toggleFields();

            $('#route').on('change', function() {
                toggleFields();
            });

         function hideField(field) {
    const el = $('label[for="' + field + '"]').closest('.col-md-6');
    el.hide();
    el.find('input').val('');
}

function showField(field) {
    $('label[for="' + field + '"]').closest('.col-md-6').show();
}

function toggleFields() {
    const route = $('#route').val();

    // إخفاء الكل مبدئيًا
    [
        'priority_no',
        'priority_date',
        'pct_no',
        'pct_date',
        'ep_publication_number_priority_no',
        'ep_publication_date_priority',
        'ep_filing_number_pct_no',
        'ep_filing_date_pct_date'
    ].forEach(hideField);

    // ========= Routes Logic =========
    if (route === 'PCT') {

        showField('pct_no');
        showField('pct_date');

    } else if (route === 'validation') {

        showField('ep_publication_number_priority_no');
        showField('ep_publication_date_priority');
        showField('ep_filing_number_pct_no');
        showField('ep_filing_date_pct_date');

    } else if (route === 'Paris' || route === 'UtilityModel') {

        showField('priority_no');
        showField('priority_date');

    }
}

        });
    </script>
@endpush
