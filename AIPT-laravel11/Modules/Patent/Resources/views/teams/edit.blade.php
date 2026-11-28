@extends('patent::layouts.master')

@section('title', __('Edit Team'))

@section('content')
<div class="container mt-4">
    <form action="{{ route('patent.teams.update', $team->id) }}" method="POST">
        @csrf
        @method('PUT')

        <div class="card shadow">
            <div class="card-header bg-warning">
                <h4>{{ __('Edit Team') }}</h4>
            </div>

            <div class="card-body">
                <div class="mb-3">
                    <label>{{ __('Team Name') }}</label>
                    <input type="text" name="name" class="form-control" value="{{ $team->name }}" required>
                </div>

<div class="mb-3">
    <label class="form-label">{{ __('Table Type') }}</label>
    <select name="table_type" id="table_type" class="form-select" required>
        <option value="">{{ __('-- Select Table --') }}</option>
        <option value="pt_patent_tkts" {{ $team->table_type == 'pt_patent_tkts' ? 'selected' : '' }}>{{ __('Patents') }}</option>
        <option value="pt_copyright_tkts" {{ $team->table_type == 'pt_copyright_tkts' ? 'selected' : '' }}>{{ __('Copyrights') }}</option>
        <option value="pt_utility_model_tkts" {{ $team->table_type == 'pt_utility_model_tkts' ? 'selected' : '' }}>{{ __('Utility Models') }}</option>
        <option value="pt_design_tkts" {{ $team->table_type == 'pt_design_tkts' ? 'selected' : '' }}>{{ __('Designs') }}</option>
    </select>
</div>      <div class="mb-3">
                    <label>{{ __('Team Users') }}</label>
                    <select name="users[]" class="form-select select2" multiple>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ in_array($user->id, $selectedUsers) ? 'selected' : '' }}>
                                {{ $user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <label>{{ __('Methods') }}</label>
                        <select name="method_ids[]" class="form-select select2" multiple>
                            @foreach($methods as $method)
                                <option value="{{ $method->id }}"
                                    @if($selectedFilters->contains('method_id', $method->id)) selected @endif>
                                    {{ $method->methode_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label>{{ __('Countries') }}</label>
                        <select name="country_ids[]" class="form-select select2" multiple>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}"
                                    @if($selectedFilters->contains('country_id', $country->id)) selected @endif>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="card-footer text-end">
                <button type="submit" class="btn btn-success">{{ __('Update Team') }}</button>
            </div>
        </div>
    </form>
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
