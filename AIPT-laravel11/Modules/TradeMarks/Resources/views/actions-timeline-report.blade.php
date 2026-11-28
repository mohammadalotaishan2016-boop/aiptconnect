@extends('trademarks::layouts.master')

@section('content')
<div class="container-fluid" style="padding: 1.5rem 0;">
    <div class="card">
        <div class="card-header" style="font-weight: 700;">
            <i class="fas fa-stream mr-2"></i>
            Procedures / Actions Timeline Report
        </div>
        <div class="card-body">
            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif
            <div class="alert alert-info">
                This page filters trademarks by the audit <strong>Action Date</strong> (the date entered when changing Status/Procedure),
                and can include the full actions timeline in the results.
            </div>

            <form action="{{ route('trademarkstkts.actions_timeline_result') }}" method="GET">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label><strong>Countries</strong></label>
                        <select class="form-control select2" name="countries">
                            <option value="0">All Countries</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label><strong>Clients</strong></label>
                        <select class="form-control select2" name="clients">
                            <option value="0">All Clients</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->client_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label><strong>Associates</strong></label>
                        <select class="form-control select2" name="associates">
                            <option value="0">All Associates</option>
                            @foreach ($associates as $associate)
                                <option value="{{ $associate->id }}">{{ $associate->associate_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label><strong>Status</strong></label>
                        <select class="form-control select2" name="methodes">
                            <option value="0">All Status</option>
                            @foreach ($methodes as $methode)
                                <option value="{{ $methode->id }}">{{ $methode->_methode_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label><strong>Procedures</strong></label>
                        <select class="form-control select2" name="procedures">
                            <option value="0">All Procedures</option>
                            @foreach ($procedures as $procedure)
                                <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label><strong>Applicants</strong></label>
                        <select class="form-control select2" name="applicant">
                            <option value="0">All Applicants</option>
                            @foreach ($applicants as $applicant)
                                <option value="{{ $applicant->id }}">{{ $applicant->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 form-group">
                        <label><strong>Actions From (Action Date)</strong></label>
                        <input type="date" class="form-control" name="actions_from" value="{{ request('actions_from') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label><strong>Actions To (Action Date)</strong></label>
                        <input type="date" class="form-control" name="actions_to" value="{{ request('actions_to') }}">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-12">
                        <div class="mb-3">
                            @include('trademarks::partials.actions-timeline-filter', ['mode' => 'checkbox'])
                        </div>
                    </div>
                </div>

                @php
                    // Keys supported by the Actions Timeline results page
                    $reportColumns = [
                        // Action columns
                        'action_date' => 'Action Date',
                        'entered_at' => 'Entered At',
                        'type' => 'Action Type',
                        'from' => 'From',
                        'to' => 'To',
                        'changed_by' => 'By',

                        // Ticket columns (context)
                        'reference' => 'Reference',
                        'procedure' => 'Procedure',
                        'applicant' => "Applicant's Name",
                        'associate' => 'Associate Name',
                        'trademark_name' => 'Trademark Name',
                        'logo' => 'Logo',
                        'class' => 'Class',
                        'filing_no' => 'Filing No.',
                        'filing_date' => 'Filing Date',
                        'renewal_date' => 'Renewal Date',
                        'client' => 'Client',
                        'status' => 'Status',
                        'show' => 'Show',
                    ];
                @endphp

                <div class="row mt-3">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header" style="font-weight: 700;">
                                <i class="fas fa-columns mr-2"></i>
                                Customize Columns & Order
                            </div>
                            <div class="card-body" style="max-height: 320px; overflow-y: auto;">
                                <div class="d-flex mb-2" style="gap: 0.5rem; flex-wrap: wrap;">
                                    <button type="button" class="btn btn-sm btn-success" id="selectAllColumns">
                                        Select All
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllColumns">
                                        Clear All
                                    </button>
                                    <small class="text-muted align-self-center">
                                        Drag to reorder. Selected columns will be used in results.
                                    </small>
                                </div>

                                <div id="sortableColumns" class="list-group">
                                    @foreach ($reportColumns as $key => $label)
                                        <div class="list-group-item column-item d-flex align-items-center"
                                            data-column="{{ $key }}" style="cursor: grab;">
                                            <span class="drag-handle mr-2"><i class="fas fa-grip-vertical text-muted"></i></span>
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input column-checkbox"
                                                    id="col_{{ $key }}" value="{{ $key }}"
                                                    {{ request('selected_columns') ? (in_array($key, explode(',', request('selected_columns'))) ? 'checked' : '') : 'checked' }}>
                                                <label class="custom-control-label" for="col_{{ $key }}">{{ $label }}</label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex" style="gap: 0.75rem;">
                    <button class="btn btn-primary" type="submit">
                        <i class="fas fa-search mr-2"></i>Generate Report
                    </button>
                    <a class="btn btn-secondary" href="{{ route('trademarkstkts.actions_timeline_report') }}">
                        Reset
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(function() {
        $('.select2').select2({ width: '100%' });
    });
</script>

<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<style>
    .sortable-placeholder {
        background: #f0f0f0;
        border: 2px dashed #ccc;
        height: 40px;
        margin-bottom: 5px;
        border-radius: 6px;
    }
</style>
<script>
    $(function() {
        // Make list sortable (order matters)
        if ($('#sortableColumns').length && $.fn.sortable) {
            $('#sortableColumns').sortable({
                handle: '.drag-handle',
                placeholder: 'sortable-placeholder',
            });
        }

        $('#selectAllColumns').on('click', function() {
            $('.column-checkbox').prop('checked', true);
        });
        $('#deselectAllColumns').on('click', function() {
            $('.column-checkbox').prop('checked', false);
        });

        // Submit selected columns as comma-separated list in current order
        $('form[action="{{ route('trademarkstkts.actions_timeline_result') }}"]').on('submit', function() {
            const selected = [];
            $('#sortableColumns .column-item').each(function() {
                const cb = $(this).find('.column-checkbox');
                if (cb.is(':checked')) selected.push(cb.val());
            });

            $(this).find('input[name="selected_columns"]').remove();
            $('<input>').attr({
                type: 'hidden',
                name: 'selected_columns',
                value: selected.join(',')
            }).appendTo(this);
        });
    });
</script>
@endsection

