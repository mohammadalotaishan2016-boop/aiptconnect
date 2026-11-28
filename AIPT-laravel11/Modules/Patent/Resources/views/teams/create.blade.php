@extends('patent::layouts.master')

@section('title', __('Create Team'))

@section('content')
<div class="container mt-4">
    <div class="card shadow rounded-3">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">{{ __('Create New Team') }}</h4>
        </div>

        <div class="card-body">
            <form action="{{ route('patent.teams.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label">{{ __('Team Name') }}</label>
                    <input type="text" name="name" id="name" class="form-control" required>
                </div>

    <div class="mb-3">
        <label class="form-label">{{ __('Table Type') }}</label>
        <select name="table_type" id="table_type" class="form-select" required>
            <option value="">{{ __('-- Select Table --') }}</option>
            <option value="pt_patent_tkts">{{ __('Patents') }}</option>
            <option value="pt_copyright_tkts">{{ __('Copyrights') }}</option>
            <option value="pt_utility_model_tkts">{{ __('Utility Models') }}</option>
            <option value="pt_design_tkts">{{ __('Designs') }}</option>
        </select>
    </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Select Team Members') }}</label>
                    <select name="users[]" class="form-control select2" multiple required>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                </div>

                <hr>

                <h5>Filters (Method + Country)</h5>
                <div id="filters-wrapper">
                    <div class="row filter-row mb-3">
                        <div class="col-md-5">
                            <select name="filters[0][method_id]" class="form-control" >
                                <option value="">{{ __('Select Method') }}</option>
                                @foreach($methods as $method)
                                    <option value="{{ $method->id }}">{{ $method->methode_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <select name="filters[0][country_id]" class="form-control" >
                                <option value="">{{ __('Select Country') }}</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-danger btn-sm remove-filter d-none">{{ __('Remove') }}</button>
                        </div>
                    </div>
                </div>

                <button type="button" id="add-filter" class="btn btn-outline-secondary btn-sm mb-3">+ Add Filter</button>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">{{ __('Create Team') }}</button>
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
    let filterIndex = 1;

    $('#add-filter').on('click', function () {
        let filterRow = `
            <div class="row filter-row mb-3">
                <div class="col-md-5">
                    <select name="filters[${filterIndex}][method_id]" class="form-control" required>
                        <option value="">Select Method</option>
                        @foreach($methods as $method)
                            <option value="{{ $method->id }}">{{ $method->methode_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <select name="filters[${filterIndex}][country_id]" class="form-control" required>
                        <option value="">Select Country</option>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger btn-sm remove-filter">Remove</button>
                </div>
            </div>
        `;
        $('#filters-wrapper').append(filterRow);
        filterIndex++;
    });

    $(document).on('click', '.remove-filter', function () {
        $(this).closest('.filter-row').remove();
    });

    $(document).ready(function () {
        $('.select2').select2();
    });
</script>
@endpush
