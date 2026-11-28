@php
    use Modules\TradeMarks\Support\TrademarkReportColumns;

    $reportColumns = TrademarkReportColumns::definitions();
    $selectedRaw = request('selected_columns');
    $selectedKeys = [];
    if (is_string($selectedRaw) && $selectedRaw !== '') {
        $selectedKeys = array_values(array_filter(explode(',', $selectedRaw)));
    }
    $defaultChecked = empty($selectedKeys);
@endphp

<div class="main-card">
    <div class="section-divider">
        <div class="section-badge">
            <i class="fas fa-columns"></i>
            COLUMNS
        </div>
        <h2 class="section-heading">Customize Columns &amp; Order</h2>
    </div>

    <div class="card" style="border-radius: 16px; border: 2px solid #e9ecef;">
        <div class="card-body" style="max-height: 360px; overflow-y: auto;">
            <div class="d-flex mb-3" style="gap: 0.5rem; flex-wrap: wrap;">
                <button type="button" class="btn btn-sm btn-success" id="selectAllColumns">
                    Select All
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllColumns">
                    Clear All
                </button>
                <small class="text-muted align-self-center">
                    Drag to reorder. Selected columns will appear in the results.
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
                                @if ($defaultChecked)
                                    {{ in_array($key, TrademarkReportColumns::defaultSelected()) ? 'checked' : '' }}
                                @else
                                    {{ in_array($key, $selectedKeys) ? 'checked' : '' }}
                                @endif>
                            <label class="custom-control-label" for="col_{{ $key }}">{{ $label }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.min.css">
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
