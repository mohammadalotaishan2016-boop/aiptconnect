@extends('accounting::layouts.app')

@section('title', 'Statement Lines')

@push('styles')
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
    <style>
        .statement-column-item { cursor: grab; border: 1px solid #dee2e6 !important; margin-bottom: 6px; border-radius: 6px; }
        .statement-column-item:hover { background: #f8f9fa; }
        .statement-sortable-placeholder { background: #f0f0f0; border: 2px dashed #ccc; height: 42px; margin-bottom: 6px; border-radius: 6px; }
        .statement-drag-handle { cursor: grab; margin-right: 10px; }
    </style>
@endpush

@section('header-buttons')
    <a href="{{ route('accounting.statements.statement_lines.create', $statement->id) }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Statement Line
    </a>
@endsection

@section('content')
    @php
        $exportCols = $statementExportColumns ?? [
            'line_no' => '#',
            'invoice_date' => 'Invoice Date',
            'invoice_no' => 'Invoice No.',
            'filing_no' => 'Filing No.',
            'particulars' => 'Particulars',
            'official_fees' => 'Official Fees',
            'attorney_fees' => 'Attorney Fees',
            'debit' => 'Debit',
            'credit' => 'Credit',
            'balance' => 'Balance',
            'official_fees_usd' => 'Official Fees (USD)',
            'attorney_fees_usd' => 'Attorney Fees (USD)',
            'debit_usd' => 'Debit (USD)',
            'credit_usd' => 'Credit (USD)',
            'client_ref' => 'Client Ref',
            'remarks' => 'Remarks',
        ];
    @endphp

    <div class="card shadow-sm mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-columns me-2"></i>Customize Columns &amp; Order</h5>
            <div>
                <button type="button" class="btn btn-success btn-sm me-1" id="statementSelectAllColumns"><i class="fas fa-check-double"></i> Select all</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="statementDeselectAllColumns"><i class="fas fa-times"></i> Clear all</button>
            </div>
        </div>
        <div class="card-body">
            <p class="text-muted small mb-2">Drag the handle to reorder. Uncheck columns to exclude them from Excel exports. PDF export uses the full layout.</p>
            <div id="sortableStatementColumns" class="list-group mb-3" style="max-height: 280px; overflow-y: auto;">
                @foreach($exportCols as $key => $label)
                    <div class="list-group-item statement-column-item d-flex align-items-center" data-column="{{ $key }}">
                        <span class="statement-drag-handle"><i class="fas fa-grip-vertical text-muted"></i></span>
                        <div class="form-check mb-0 flex-grow-1">
                            <input class="form-check-input statement-column-checkbox" type="checkbox" id="stmt_col_{{ $key }}" value="{{ $key }}" checked>
                            <label class="form-check-label" for="stmt_col_{{ $key }}">{{ $label }}</label>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="small text-muted mb-3"><span id="statementColumnCount">{{ count($exportCols) }}</span> columns selected</p>

            <form id="formStatementExportExcel" method="POST" action="{{ route('accounting.statements.export-excel', $statement) }}" class="d-inline">
                @csrf
                <input type="hidden" name="selected_columns" value="">
                <button type="submit" class="btn btn-warning me-2"><i class="fas fa-file-excel me-2"></i>Export to Excel</button>
            </form>
            <form id="formStatementExportAtb" method="POST" action="{{ route('accounting.statements.export-atb', $statement) }}" class="d-inline">
                @csrf
                <input type="hidden" name="selected_columns" value="">
                <button type="submit" class="btn btn-info me-2"><i class="fas fa-file-alt me-2"></i>Export Client Format</button>
            </form>
            <a href="{{ route('accounting.statements.export-atb-pdf', $statement) }}" class="btn btn-danger me-2">
                <i class="fas fa-file-pdf me-2"></i>Export Client PDF
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h5 class="mb-0">
                        <i class="fas fa-list me-2"></i>
                        Statement Lines for Statement #{{ str_pad($statement->id, 6, '0', STR_PAD_LEFT) }}
                    </h5>
                    <div class="mt-2">
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Client Reference:</strong> {{ $statement->client->reference ?? '-' }}
                            </div>
                            <div class="col-md-6">
                                <strong>Country:</strong> {{ $statement->country->country_name ?? '-' }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="input-group">
                        <input type="text" class="form-control" id="searchInput" placeholder="Search statement lines...">
                        <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card shadow-sm mt-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="fas fa-list me-2"></i>Statement Lines</h6>
                    <a href="{{ route('accounting.statements.statement_lines.create', $statement->id) }}"
                        class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Line
                    </a>
                </div>
            </div>

           <div class="card-body p-0">
    <div class="table-responsive">
        <table class="table table-hover table-bordered mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Invoice</th>
                    <th>Filing No.</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Debit (SAR)</th>
                    <th>Credit (SAR)</th>
                    <th>Balance (SAR)</th>
                    <th>Debit (USD)</th>
                    <th>Credit (USD)</th>
                    <th>Balance (USD)</th>
                    <th>Date</th>
                    <th>Client Ref</th>

                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @php $lineNumber = 1; $runningBalanceUsd = 0; $runningBalanceSar = 0; @endphp
                @forelse($statementLines as $line)
                    @php
                        // تحديد التاريخ المرجعي
                        $refDate = $line->invoice?->renewal_date ?? $line->invoice?->invoice_date ?? $line->date;

                        // اللون الافتراضي
                        $bgColor = '';
                        $fontColor = '#FFFFFF';

                        if ($refDate) {
                            $months = (int) \Carbon\Carbon::parse($refDate)->diffInMonths(now(), true);
                            if ($months >= 6) {
                                $bgColor = '#FF0000'; // أحمر
                            } elseif ($months >= 4) {
                                $bgColor = '#FF9900'; // برتقالي
                            } elseif ($months >= 3) {
                                $bgColor = '#FFFF00'; // أصفر
                                $fontColor = '#000000';
                            }
                        }

                        // التاريخ للعرض
                        $invoiceDate = $line->invoice?->invoice_date
                            ? $line->invoice->invoice_date->format('M d, Y')
                            : ($line->date ? $line->date->format('M d, Y') : 'N/A');

                        $amount = $line->total_fees ?? 0;
                        $clientRef = $line->invoice?->client_ref ?? $statement->client->reference ?? '-';
                        
                        // Calculate USD values and running balance
                        $debitUsd = (float) ($line->debit_usd ?? 0);
                        $creditUsd = (float) ($line->credit_usd ?? 0);
                        $debitSar = (float) ($line->total_fees ?? 0);
                        $creditSar = (float) ($line->payment_sar ?? 0);
                        $rate = (float) ($line->exchange_rate ?? 0);
                        if ($debitUsd == 0.0 && $rate > 0) {
                            $debitUsd = $debitSar / $rate;
                        }
                        if ($creditUsd == 0.0 && $rate > 0 && $creditSar > 0) {
                            $creditUsd = $creditSar / $rate;
                        }
                        $runningBalanceUsd += ($debitUsd - $creditUsd);
                        $runningBalanceSar += ($debitSar - $creditSar);
                    @endphp

                    <tr>
                        <!-- الرقم التسلسلي مع اللون -->
                        <td style="background-color: {{ $bgColor }}; color: {{ $fontColor }}; font-weight: bold;">
                            {{ $lineNumber }}
                        </td>

                        <td>
                            @if ($line->invoice)
                                <a href="{{ route('accounting.invoices.show', $line->invoice->id) }}">
                                    {{ $line->invoice->invoice_number }}
                                </a>
                            @else
                                N/A
                            @endif
                        </td>
                        <td>{{ $line->filing_no ?? '—' }}</td>
                        <td>{{ Str::limit($line->particulars ?? 'N/A', 50) }}</td>
                        <td>SAR {{ number_format($amount, 2) }}</td>
                        <td>SAR {{ number_format($debitSar, 2) }}</td>
                        <td>SAR {{ number_format($creditSar, 2) }}</td>
                        <td>SAR {{ number_format($runningBalanceSar, 2) }}</td>
                        <td>${{ number_format($debitUsd, 2) }}</td>
                        <td>${{ number_format($creditUsd, 2) }}</td>
                        <td>${{ number_format($runningBalanceUsd, 2) }}</td>
                        <td>{{ $invoiceDate }}</td>
                        <td>{{ $clientRef }}</td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="{{ route('accounting.statement_lines.show', $line->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('accounting.statement_lines.edit', $line->id) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('accounting.statement_lines.destroy', $line->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this statement line?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    @php $lineNumber++; @endphp
                @empty
                    <tr>
                        <td colspan="15" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-inbox fa-2x mb-3"></i>
                                <p>No statement lines found for this statement.</p>
                                <a href="{{ route('accounting.statements.statement_lines.create', $statement->id) }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add First Statement Line
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
        </div>
        @if ($statementLines->count() > 10)
            <div class="card-footer">
                <div class="d-flex justify-content-center">
                    <small class="text-muted">Showing {{ $statementLines->count() }} statement lines</small>
                </div>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const searchBtn = document.getElementById('searchBtn');
            const tableRows = document.querySelectorAll('tbody tr');

            function filterTable() {
                const searchTerm = searchInput.value.toLowerCase();

                tableRows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(searchTerm) ? '' : 'none';
                });
            }

            searchBtn.addEventListener('click', filterTable);
            searchInput.addEventListener('keyup', filterTable);
        });
    </script>
@endsection

@section('scripts')
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
    <script>
        $(function () {
            function updateStatementColumnCount() {
                var n = $('.statement-column-checkbox:checked').length;
                $('#statementColumnCount').text(n);
            }

            $('#statementSelectAllColumns').on('click', function () {
                $('.statement-column-checkbox').prop('checked', true);
                updateStatementColumnCount();
            });
            $('#statementDeselectAllColumns').on('click', function () {
                $('.statement-column-checkbox').prop('checked', false);
                updateStatementColumnCount();
            });
            $('.statement-column-checkbox').on('change', updateStatementColumnCount);

            $('#sortableStatementColumns').sortable({
                handle: '.statement-drag-handle',
                placeholder: 'statement-sortable-placeholder',
                tolerance: 'pointer'
            });

            function orderedSelectedKeys() {
                var keys = [];
                $('#sortableStatementColumns .statement-column-item').each(function () {
                    var $cb = $(this).find('.statement-column-checkbox');
                    if ($cb.is(':checked')) {
                        keys.push($cb.val());
                    }
                });
                return keys;
            }

            $('#formStatementExportExcel, #formStatementExportAtb').on('submit', function () {
                var keys = orderedSelectedKeys();
                if (keys.length === 0) {
                    alert('Please select at least one column to export.');
                    return false;
                }
                $(this).find('input[name="selected_columns"]').val(keys.join(','));
                return true;
            });

            updateStatementColumnCount();
        });
    </script>
@endsection
