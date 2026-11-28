@extends('patent::layouts.master')

@section('content')
<div class="container mt-4">
    <h4 class="mb-4">{{ __('Advanced Patent Ticket Search') }}</h4>
<form method="GET" action="{{ route('patent.search') }}" class="mb-4 select2-search-form">

    {{-- المعلومات الأساسية --}}
    <div class="row g-3 border rounded p-3 mb-4 bg-light">
        <div class="col-md-3">
            <label>{{ __('Client') }}</label>
            <select name="client_id" class="form-control select2">
                <option value="">{{ __('Select') }}</option>
                @foreach($clients as $client)
                    <option value="{{ $client->id }}" {{ request('client_id') == $client->id ? 'selected' : '' }}>
                        {{ $client->client_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>{{ __('Applicant') }}</label>
            <select name="applicant_id" class="form-control select2">
                <option value="">{{ __('Select') }}</option>
                @foreach($applicants as $applicant)
                    <option value="{{ $applicant->id }}" {{ request('applicant_id') == $applicant->id ? 'selected' : '' }}>
                        {{ $applicant->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>{{ __('Associate') }}</label>
            <select name="associate_id" class="form-control select2">
                <option value="">{{ __('Select') }}</option>
                @foreach($associates as $associate)
                    <option value="{{ $associate->id }}" {{ request('associate_id') == $associate->id ? 'selected' : '' }}>
                        {{ $associate->associate_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>{{ __('Procedure') }}</label>
            <select name="procedure_id" class="form-control select2">
                <option value="">{{ __('Select') }}</option>
                @foreach($procedures as $procedure)
                    <option value="{{ $procedure->id }}" {{ request('procedure_id') == $procedure->id ? 'selected' : '' }}>
                        {{ $procedure->procedure_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>{{ __('Status') }}</label>
            <select name="method_id" class="form-control select2">
                <option value="">{{ __('Select') }}</option>
                @foreach($methods as $method)
                    <option value="{{ $method->id }}" {{ request('method_id') == $method->id ? 'selected' : '' }}>
                        {{ $method->methode_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>{{ __('Country') }}</label>
            <select name="country_id" class="form-control select2">
                <option value="">{{ __('Select') }}</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}" {{ request('country_id') == $country->id ? 'selected' : '' }}>
                        {{ $country->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>{{ __('Added By') }}</label>
            <select name="added_by" class="form-control select2">
                <option value="">{{ __('Select') }}</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('added_by') == $user->id ? 'selected' : '' }}>
                        {{ $user->name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- بيانات الوثائق --}}
    <div class="row g-3 border rounded p-3 mb-4 bg-light">
       <div class="col-md-3">
            <label>{{ __('AIPT Ref') }}</label>
            <input type="text" name="aipt_ref" class="form-control" value="{{ request('aipt_ref') }}">
        </div>          
        <div class="col-md-3">
            <label>{{ __('Client Ref') }}</label>
            <input type="text" name="client_ref" class="form-control" value="{{ request('client_ref') }}">
        </div>
       
        <div class="col-md-3">
            <label>{{ __('Priority No') }}</label>
            <input type="text" name="priority" class="form-control" value="{{ request('priority') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('PCT No') }}</label>
            <input type="text" name="pct" class="form-control" value="{{ request('pct') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('Filing No') }}</label>
            <input type="text" name="filing" class="form-control" value="{{ request('filing') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('PCT From') }}</label>
            <input type="date" name="pct_from_date" class="form-control" value="{{ request('pct_from_date') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('PCT To') }}</label>
            <input type="date" name="pct_to_date" class="form-control" value="{{ request('pct_to_date') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('Priority From') }}</label>
            <input type="date" name="priority_from_date" class="form-control" value="{{ request('priority_from_date') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('Priority To') }}</label>
            <input type="date" name="priority_to_date" class="form-control" value="{{ request('priority_to_date') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('Filing From') }}</label>
            <input type="date" name="filing_from_date" class="form-control" value="{{ request('filing_from_date') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('Filing To') }}</label>
            <input type="date" name="filing_to_date" class="form-control" value="{{ request('filing_to_date') }}">
        </div>
    </div>

    {{-- تواريخ الإنشاء --}}
    <div class="row g-3 border rounded p-3 mb-4 bg-light">
        <div class="col-md-3">
            <label>{{ __('Created From') }}</label>
            <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
        </div>

        <div class="col-md-3">
            <label>{{ __('Created To') }}</label>
            <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
        </div>
    </div>
        <div class="row g-3 border rounded p-3 mb-4 bg-light">

<div class="col-md-10">
            <label>{{ __('Search') }}</label>
            <input type="text" name="search" class="form-control" value="{{ request('search') }}">
        </div>
        </div>
    {{-- أزرار البحث --}}
    <div class="row g-3">
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100">{{ __('Search') }}</button>
        </div>

        <div class="col-md-3 d-flex align-items-end">
            <a href="{{ route('patent.search') }}" class="btn btn-outline-secondary w-100">{{ __('Reset') }}</a>
        </div>

        @isset($results)
        <div class="col-md-3 d-flex align-items-end">
            <a href="{{ route('patent.search.export.pdf', request()->query()) }}" class="btn btn-danger w-100">{{ __('Download PDF') }}</a>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <a href="{{ route('patent.search.export.excel', request()->query()) }}" class="btn btn-success w-100">{{ __('Download Excel') }}</a>
        </div>
        @endisset
    </div>
</form>

@isset($results)

    {{-- Results --}}
    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark text-center">
                <tr>
                    <th>{{ __('Filing No') }}</th>
                    <th>{{ __('AIPT Ref') }}</th>
                    <th>{{ __('Client') }}</th>
                    <th>{{ __('Associate') }}</th>
                    <th>{{ __('Applicant') }}</th>
                    <th>{{ __('Country') }}</th>
                    <th>{{ __('Procedure') }}</th>
                    <th>{{ __('Status') }}</th>
                    <th>{{ __('Priority') }}</th>
                    <th>{{ __('PCT') }}</th>
                    <th>{{ __('Deadline') }}</th>
                    <th>{{ __('Created At') }}</th>
                    <th>{{ __('Added By') }}</th>
                    <th>{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>

                @forelse($results as $index => $row)


                <tr>
                    <td>{{ $row->filing_no ?? '-' }}</td>
                    <td>{{ $row->aipt_ref ?? '-' }}</td>
                    <td>{{ $row->client_name ?? '-' }}</td>
                    <td>{{ $row->associate_name ?? '-' }}</td>
                    <td>{{ $row->applicant_name ?? '-' }}</td>
                    <td>{{ $row->country_name ?? '-' }}</td>
                    <td>{{ $row->procedure_name ?? '-' }}</td>
                    <td>{{ $row->method_name ?? '-' }}</td>
                    <td>{{ $row->priority_no ?? '-' }}</td>
                    <td>{{ $row->pct_no ?? '-' }}</td>
                    <td>{{ $row->deadline_add ?? '-' }}</td>

                    <td>{{ $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('Y-m-d') : '-' }}</td>
                    <td>{{ $row->added_by_name ?? '-' }}</td>
                    <td class="text-center">
                        <a href="{{ route('patent.applications.edit', $row->id) }}"
                            class="btn btn-sm btn-outline-warning me-1" title="{{ __('Edit') }}">
                            <i class="fas fa-edit"></i>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" class="text-center text-muted">No results found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    <div class="d-flex justify-content-end mt-3">
        {{ $results->withQueryString()->links() }}
    </div>
    @endisset

</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('form.select2-search-form select, form[action*="/patents/search"] select').addClass('select2').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true,
            placeholder: @json(__('Select')),
        });
    });
</script>
@endpush