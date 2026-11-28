@extends('poa::layouts.master')
@section('title', 'Country POA types')
@section('content')
<div class="poa-hero">
    <h2 class="mb-1"><i class="bi bi-signpost-split"></i> Country POA type</h2>
    <p class="mb-0 opacity-75">Each country uses one POA type. Leave a country on Automatic to use its Draft POA when one exists, otherwise Legalized for a GCC or Egypt profile, otherwise Signed. A multi-country request sends every country down that route.</p>
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="poa-card p-3 mb-3">
    <input type="search" id="countryFilter" class="form-control" placeholder="Find a country">
</div>

<form method="POST" action="{{ route('poa.admin.country-routes.update') }}">
    @csrf
    @method('PUT')
    <div class="poa-card p-0 overflow-hidden">
        <div class="table-responsive" style="max-height:70vh">
            <table class="table table-hover mb-0" id="countryRouteTable">
                <thead class="sticky-top bg-white">
                    <tr>
                        <th>Country</th>
                        <th style="width:280px">POA type</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($countries as $country)
                    <tr data-name="{{ strtolower($country->country_name) }}">
                        <td>{{ $country->country_name }}</td>
                        <td>
                            <select name="routes[{{ $country->id }}]" class="form-select form-select-sm">
                                <option value="">Automatic</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" @selected((string) ($routes[$country->id] ?? '') === (string) $type->id)>
                                        {{ $type->name_en }} — {{ $type->name_ar }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @canany(['poa-template-edit', 'poa-admin-manage'])
    <div class="mt-3">
        <button type="submit" class="btn btn-poa rounded-pill px-4">Save country types</button>
    </div>
    @endcanany
</form>
@endsection
@section('scripts')
<script>
$(function () {
    $('#countryFilter').on('input', function () {
        var term = $(this).val().toLowerCase();
        $('#countryRouteTable tbody tr').each(function () {
            $(this).toggle(($(this).data('name') || '').indexOf(term) !== -1);
        });
    });
});
</script>
@endsection
