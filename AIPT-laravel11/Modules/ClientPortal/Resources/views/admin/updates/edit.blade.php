@extends('clientportal::layouts.admin-master')

@section('title', 'Edit Client Update')

@section('styles')
<link href="{{ asset('plugins/select2/css/select2.min.css') }}" rel="stylesheet">
<style>
    .select2-container--default .select2-selection--single {
        height: calc(2.25rem + 2px);
        padding: 0.375rem 0.75rem;
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 1.5;
        padding-left: 0;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: calc(2.25rem + 2px);
    }
    .select2-container--default .select2-selection--multiple {
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
        min-height: calc(2.25rem + 2px);
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <a href="{{ route('admin.client-portal.updates.show', $update) }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
        <a href="{{ route('admin.client-portal.updates.pdf', $update) }}" class="btn btn-outline-danger">
            <i class="fas fa-file-pdf me-2"></i>Download PDF
        </a>
    </div>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Edit client update</h5>
        </div>
        <div class="card-body">
            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form method="POST" action="{{ route('admin.client-portal.updates.update', $update) }}">
                @csrf
                @method('PUT')
                @include('clientportal::admin.updates._form')
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <a href="{{ route('admin.client-portal.updates.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
<script>
    jQuery(function () {
        jQuery('#countryId').select2({
            width: '100%',
            placeholder: 'Search country',
            allowClear: true
        });
        if (document.getElementById('audienceSelected') && document.getElementById('audienceSelected').checked) {
            jQuery('#clientIds').select2({
                width: '100%',
                placeholder: 'Search clients',
                closeOnSelect: false
            });
        }
    });
</script>
@endsection
