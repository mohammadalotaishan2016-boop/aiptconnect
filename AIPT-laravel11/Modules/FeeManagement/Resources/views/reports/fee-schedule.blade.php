@extends('feemanagement::layouts.master')

@section('title', 'Fee Schedule Preview')

@section('styles')
<style id="quotationTableStyles">
    @include('feemanagement::reports.partials.fee-schedule-table-styles')
</style>
<style>
    @media print {
        .sidebar, .no-print { display: none !important; }
        .card { box-shadow: none !important; border: 0 !important; }
        body { background: #fff !important; }
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Fee Schedule Preview</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('feemanagement.index') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('feemanagement.reports.index') }}">Reports</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Fee Schedule</li>
                </ol>
            </nav>
        </div>
    </div>

    {{-- Filters (GET so the selection stays in the query string) --}}
    <div class="card shadow mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('feemanagement.reports.fee-schedule') }}" id="scheduleFilterForm">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label for="country_id" class="form-label">Country <span class="text-danger">*</span></label>
                        <select name="country_id" id="country_id" class="form-select @error('country_id') is-invalid @enderror" required>
                            <option value="">Select country</option>
                            @foreach($countries as $c)
                                <option value="{{ $c->id }}" @selected((string) request('country_id') === (string) $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('country_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                        <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">Select category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) request('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="fee_type_ids" class="form-label">Procedures <small class="text-muted">(optional, default: all)</small></label>
                        <select name="fee_type_ids[]" id="fee_type_ids" class="form-select" multiple></select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search"></i> Show schedule
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @if($country && $category)
        <div class="card shadow mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0">{{ $country->name }} — {{ $category->name }}</h5>
                    <small class="text-muted">Current fees as of {{ now()->format('Y-m-d') }}</small>
                </div>
                @if($rows->isNotEmpty())
                    <div class="d-flex gap-2 no-print">
                        @can('feemanagement-reports-export')
                            <button type="button" class="btn btn-dark btn-sm" id="printSheet">
                                <i class="bi bi-printer"></i> Print
                            </button>
                            <form method="POST" action="{{ route('feemanagement.reports.fee-schedule.pdf') }}" id="schedulePdfForm">
                                @csrf
                                <input type="hidden" name="country_id" value="{{ $country->id }}">
                                <input type="hidden" name="category_id" value="{{ $category->id }}">
                                @foreach($rows as $i => $row)
                                    <input type="hidden" name="rows[{{ $i }}][fee_type_id]" value="{{ $row->feeType->id }}">
                                    <input type="hidden" name="rows[{{ $i }}][official_amount]" value="{{ $row->officialUsd }}">
                                    <input type="hidden" name="rows[{{ $i }}][total_amount]" value="" autocomplete="off">
                                @endforeach
                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="bi bi-file-earmark-pdf"></i> Download PDF
                                </button>
                            </form>
                        @endcan
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="resetSheet">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                        </button>
                    </div>
                @endif
            </div>
            <div class="card-body">
                @if($rows->isEmpty())
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-inbox" style="font-size: 2.5rem;"></i>
                        <p class="mt-3 mb-0">
                            No current official or attorney fees for {{ $country->name }} in {{ $category->name }}.
                        </p>
                    </div>
                @else
                    <div class="row mb-3 no-print">
                        <div class="col-md-4">
                            <label for="billing_unit" class="form-label">Billing unit</label>
                            {{-- Belongs to the PDF form, so the download always sends the value on screen. --}}
                            <input type="text" name="billing_unit" id="billing_unit" form="schedulePdfForm" class="form-control form-control-sm" value="{{ $billingUnit }}" maxlength="100" autocomplete="off">
                        </div>
                    </div>
                    @include('feemanagement::reports.partials.fee-schedule-table', ['editable' => true])
                @endif
            </div>
        </div>
    @else
        <div class="alert alert-info no-print">
            Choose a country and a category to build the quotation table.
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        const feeTypes = @json($feeTypes->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'category_id' => $t->category_id])->values());
        const selected = @json($selectedFeeTypeIds);
        const $procedures = $('#fee_type_ids');

        function fillProcedures(keepSelection) {
            const categoryId = parseInt($('#category_id').val(), 10);
            $procedures.empty();
            feeTypes
                .filter(t => t.category_id === categoryId)
                .forEach(t => {
                    const isSelected = keepSelection && selected.includes(t.id);
                    $procedures.append(new Option(t.name, t.id, isSelected, isSelected));
                });
            $procedures.trigger('change');
        }

        $procedures.select2({ theme: 'bootstrap-5', placeholder: 'All procedures in category', width: '100%' });
        fillProcedures(true);
        $('#category_id').on('change', () => fillProcedures(false));

        const $billingUnit = $('#billing_unit');

        function showBillingUnit() {
            const unit = ($billingUnit.val() || '').trim();
            $('.billing-unit').text(unit ? `"${unit}"` : '');
        }

        $billingUnit.on('input', showBillingUnit);
        showBillingUnit();

        // Same rule as FeeSchedulePreviewController::plainAmount. Anything else, including a note, has no amount.
        function attorneyAmount(text) {
            const match = /^(?:US\$|\$)?\s*(\d+(?:\.\d+|,\d{1,2})?)$/.exec(text.trim());
            return match ? parseFloat(match[1].replace(',', '.')) : null;
        }

        // Screen only: Total is official + attorney when both are amounts, otherwise blank.
        function updateTotal(input) {
            const $row = $(input).closest('tr');
            const official = $row.attr('data-official-usd');
            const attorney = attorneyAmount(input.value);
            const total = official === '' || attorney === null
                ? null
                : Number((parseFloat(official) + attorney).toFixed(2));

            $row.find('.total-cell').text(total === null ? '' : `US$ ${total}`);
            $(`input[name="rows[${$row.index()}][total_amount]"]`).val(total === null ? '' : total);
        }

        $('.attorney-input').on('input', function () {
            updateTotal(this);
        });

        // A bare number typed in an attorney cell gets its currency; any other text stays as typed.
        $('.attorney-input').on('change', function () {
            if (/^\d+([.,]\d+)?$/.test(this.value.trim())) {
                this.value = 'US$ ' + this.value.trim();
            }
            updateTotal(this);
        });

        // Prints a copy of the table in its own window, with attorney inputs as their current text.
        $('#printSheet').on('click', function () {
            const table = document.querySelector('.quotation-table');
            const printWindow = window.open('', '_blank');

            if (!printWindow) {
                alert('Allow pop-ups for this site to print the sheet.');
                return;
            }

            const sheet = table.cloneNode(true);
            const edited = table.querySelectorAll('.attorney-input');
            sheet.querySelectorAll('.attorney-input').forEach((input, i) => input.replaceWith(edited[i].value));

            const printDocument = printWindow.document;
            const styles = printDocument.createElement('style');
            styles.textContent = document.getElementById('quotationTableStyles').textContent
                + ' body { margin: 24px; font-family: Arial, Helvetica, sans-serif; }'
                + ' .quotation-table .attorney-cell { padding: 6px 8px; }';
            printDocument.title = document.title;
            printDocument.head.appendChild(styles);
            printDocument.body.appendChild(printDocument.importNode(sheet, true));

            printWindow.onafterprint = () => printWindow.close();
            printWindow.focus();
            printWindow.print();
        });

        $('#resetSheet').on('click', function () {
            $billingUnit.val($billingUnit.prop('defaultValue'));
            $('.attorney-input').each(function () {
                const $row = $(this).closest('tr');
                this.value = this.dataset.catalog;
                $row.find('.total-cell').text($row.attr('data-catalog-total'));
                $(`input[name="rows[${$row.index()}][total_amount]"]`).val('');
            });
            showBillingUnit();
        });
    });
</script>
@endsection
