@extends('patent::layouts.master')

@section('title', __('Procedures'))

@section('content')
<section class="content">
<div class="container">

    <div class="row justify-content-center">
        <div class="col-md-9">

            <div class="card shadow">
                <div class="card-header">
                    <h4 class="mb-1">{{ __('Consolidate Duplicate Procedures') }}</h4>
                    <p class="text-muted mb-0">
                        Select which procedure to keep and which ones will be merged into it.
                    </p>
                </div>

                <div class="card-body">

                    {{-- Errors --}}
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <strong>{{ __('Whoops!') }}</strong>
                            <ul class="mb-0 mt-2">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('patent.procedures.consolidate') }}"
                          method="POST"
                          id="consolidateForm">
                        @csrf

                        {{-- Target Procedure --}}
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                Target Procedure (Keep This One)
                                <span class="text-danger">*</span>
                            </label>

                            <select name="target_procedure_id"
                                    id="target_procedure_id"
                                    class="form-control select2"
                                    required>
                                <option value="">Select procedure to keep...</option>
                                @foreach($procedures as $procedure)
                                    <option value="{{ $procedure->id }}">
                                        {{ $procedure->procedure_name }} (ID: {{ $procedure->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Source Procedures --}}
                        <div class="mb-4">
                            <label class="form-label fw-bold">
                                Source Procedures (Will Be Removed)
                                <span class="text-danger">*</span>
                            </label>

                            <select name="source_procedure_ids[]"
                                    id="source_procedure_ids"
                                    class="form-control select2"
                                    multiple
                                    required>
                                @foreach($procedures as $procedure)
                                    <option value="{{ $procedure->id }}">
                                        {{ $procedure->procedure_name }} (ID: {{ $procedure->id }})
                                    </option>
                                @endforeach
                            </select>

                            <small class="text-muted">
                                You can select multiple procedures.
                            </small>
                        </div>

                        {{-- Warning --}}
                        <div class="alert alert-warning">
                            <strong>⚠️ Warning:</strong>
                            <ul class="mb-0 mt-2">
                                <li>{{ __('All related patent tickets will be updated') }}</li>
                                <li>{{ __('Selected source procedures will be permanently deleted') }}</li>
                                <li>{{ __('This action') }} <strong>{{ __('cannot') }}</strong> be undone</li>
                            </ul>
                        </div>

                        {{-- Impact Summary --}}
                        <div class="mb-4">
                            <label class="form-label fw-bold">{{ __('Impact Summary') }}</label>
                            <div id="impactSummary" class="border rounded p-3 bg-light">
                                <p class="text-muted mb-0">
                                    Select procedures above to preview the impact.
                                </p>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="d-flex justify-content-between">
                            <a href="{{ route('patent.procedures.index') }}"
                               class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> {{ __('Back') }}
                            </a>

                            <button type="submit"
                                    class="btn btn-danger"
                                    id="consolidateBtn"
                                    disabled>
                                <i class="fas fa-object-group"></i>
                                {{ __('Consolidate Procedures') }}
                            </button>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>
</section>
@endsection
@push('scripts')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function () {

    $('.select2').select2({
        width: '100%',
        placeholder: 'Select procedures',
        allowClear: true,
        closeOnSelect: false
    });

    function validateForm() {
        const targetId = $('#target_procedure_id').val();
        const sourceIds = $('#source_procedure_ids').val() || [];

        if (targetId && sourceIds.length && !sourceIds.includes(targetId)) {
            $('#consolidateBtn').prop('disabled', false);
        } else {
            $('#consolidateBtn').prop('disabled', true);
        }
    }

    function updateImpactSummary() {
        const targetId = $('#target_procedure_id').val();
        const sourceIds = $('#source_procedure_ids').val() || [];
        const summaryBox = $('#impactSummary');

        if (!targetId || !sourceIds.length) {
            summaryBox.html('<p class="text-muted mb-0">Select procedures above to preview the impact.</p>');
            return;
        }

        if (sourceIds.includes(targetId)) {
            summaryBox.html('<p class="text-danger mb-0">❌ Target procedure cannot be selected as a source.</p>');
            return;
        }

        let sourceList = '';
        sourceIds.forEach(id => {
            sourceList += `<li>${$('#source_procedure_ids option[value="'+id+'"]').text()}</li>`;
        });

        summaryBox.html(`
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-success">✅ Target (Will Keep)</h6>
                    <p><strong>${$('#target_procedure_id option:selected').text()}</strong></p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-danger">❌ Sources (Will Be Deleted)</h6>
                    <ul>${sourceList}</ul>
                </div>
            </div>
            <hr>
            <p class="text-info mb-0">
                All patent tickets referencing source procedures will be reassigned.
            </p>
        `);
    }

    $('#target_procedure_id, #source_procedure_ids').on('change', function () {
        validateForm();
        updateImpactSummary();
    });

    $('#consolidateForm').on('submit', function (e) {
        if (!confirm('Are you sure? This action cannot be undone.')) {
            e.preventDefault();
        }
    });

});
</script>
@endpush
