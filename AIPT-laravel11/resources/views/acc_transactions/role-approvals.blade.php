<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pending Transactions for {{ $roleName }}</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Preloader -->
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
    </div>

    <!-- Navbar -->
    @include('layouts.navbar')
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    @include(\App\Helpers\SidebarHelper::getSidebar())

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Pending Transactions for {{ $roleName }}</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Pending Approvals</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Search and Filter Section -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Filter Transactions</h3>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="{{ route('acc-transactions.pending-for-role') }}">
                            <div class="row g-3 mb-3">
                                <div class="col-md-3">
                                    <label for="search" class="form-label">Search</label>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="{{ request('search') }}" placeholder="Search by reference, procedure...">
                                </div>
                                <div class="col-md-3">
                                    <label for="country" class="form-label">Country</label>
                                    <select class="form-control select2" id="country" name="country">
                                        <option value="">All Countries</option>
                                        @php
                                            $countries = \App\Models\AccTransaction::whereNotNull('country')
                                                ->distinct()
                                                ->pluck('country')
                                                ->filter()
                                                ->sort();
                                        @endphp
                                        @foreach($countries as $country)
                                            <option value="{{ $country }}" {{ request('country') == $country ? 'selected' : '' }}>
                                                {{ $country }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="transaction_type" class="form-label">Transaction Type</label>
                                    <select class="form-control select2" id="transaction_type" name="transaction_type">
                                        <option value="">All Types</option>
                                        @php
                                            // Get transaction types for user's department
                                            $userDeptId = auth()->user()->department_id;
                                            $transactionTypes = \App\Models\ActionsTypeTransaction::where('department_id', $userDeptId)
                                                ->orderBy('name')
                                                ->get();
                                            
                                            // If no types found for user's department, show all types
                                            if ($transactionTypes->isEmpty()) {
                                                $transactionTypes = \App\Models\ActionsTypeTransaction::orderBy('name')->get();
                                            }
                                        @endphp
                                        @foreach($transactionTypes as $type)
                                            <option value="{{ $type->id }}" {{ request('transaction_type') == $type->id ? 'selected' : '' }}>
                                                {{ $type->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label for="department_id" class="form-label">Department</label>
                                    <select class="form-control" id="department_id" name="department_id">
                                        <option value="">All Departments</option>
                                        @foreach(\App\Models\Department::all() as $dept)
                                            <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                                                {{ $dept->department_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-3">
                                    <label for="created_from" class="form-label">Created From</label>
                                    <input type="date" class="form-control" id="created_from" name="created_from" 
                                           value="{{ request('created_from') }}">
                                </div>
                                <div class="col-md-3">
                                    <label for="created_to" class="form-label">Created To</label>
                                    <input type="date" class="form-control" id="created_to" name="created_to" 
                                           value="{{ request('created_to') }}">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">&nbsp;</label>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search"></i> Filter
                                        </button>
                                        <a href="{{ route('acc-transactions.pending-for-role') }}" class="btn btn-secondary">
                                            <i class="fas fa-redo"></i> Reset
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Transactions List -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            Transactions Pending Your Approval 
                            <span class="badge badge-warning">{{ $transactions->total() }}</span>
                        </h3>
                    </div>
                    <div class="card-body">
                        @if($transactions->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>ID</th>
                                            <th>Reference</th>
                                            <th>Type</th>
                                            <th>Country</th>
                                            @if(!empty($showTrademarkFilingColumns))
                                                <th>Filing Number</th>
                                                <th>Registration Number</th>
                                            @endif
                                            <th>Values</th>
                                            <th>Transaction Date</th>
                                            <th>Created At</th>
                                            <th>Filing Date.</th>
                                            <th>Deadline</th>
                                            <th>Approval Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($transactions as $transaction)
                                            <tr data-transaction-id="{{ $transaction->id }}" data-role-ranks="{{ e(json_encode($transaction->role_ranks)) }}">
                                                <td>{{ $transaction->id }}</td>
                                                <td class="editable-ref" data-field="aiptref" data-value="{{ $transaction->aiptref }}">
                                                    <strong class="ref-display">{{ $transaction->aiptref }}</strong>
                                                    @if($transaction->clientref)
                                                        <br><small class="text-muted">{{ $transaction->clientref }}</small>
                                                    @endif
                                                    <i class="fas fa-edit ml-1 text-muted small edit-trigger-ref" style="cursor:pointer" title="Edit reference"></i>
                                                </td>
                                                <td class="editable-type" data-field="type_transactions_id" data-value="{{ $transaction->type_transactions_id }}">
                                                    <span class="badge badge-info type-display">{{ $transaction->transaction_type_name }}</span>
                                                    <select class="form-control form-control-sm type-select d-none" style="width:auto;display:inline-block;max-width:160px">
                                                        @foreach($transactionTypes ?? [] as $t)
                                                            <option value="{{ $t->id }}" {{ $t->id == $transaction->type_transactions_id ? 'selected' : '' }}>{{ $t->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <i class="fas fa-edit ml-1 text-muted small edit-trigger-type" style="cursor:pointer" title="Edit type"></i>
                                                </td>
                                                <td>{{ $transaction->country }}</td>
                                                @if(!empty($showTrademarkFilingColumns))
                                                    <td>
                                                        @if(($transaction->related_table ?? '') === 'trade_mark_tickets')
                                                            {{ ($transaction->tm_filing_no ?? null) !== null && $transaction->tm_filing_no !== '' ? $transaction->tm_filing_no : 'N/A' }}
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(($transaction->related_table ?? '') === 'trade_mark_tickets')
                                                            {{ ($transaction->tm_register_no ?? null) !== null && $transaction->tm_register_no !== '' ? $transaction->tm_register_no : 'N/A' }}
                                                        @else
                                                            <span class="text-muted">—</span>
                                                        @endif
                                                    </td>
                                                @endif
                                                <td class="values-cell" data-transaction-id="{{ $transaction->id }}">
                                                    <strong class="value-usd-display">${{ number_format($transaction->value_usd ?? 0, 2) }}</strong>
                                                    @if(($transaction->value ?? null) !== null && ($transaction->exchangeRate ?? null) !== null)
                                                        @php
                                                            $txCurrency = $transaction->currency_code ?? $transaction->currency ?? null;
                                                            $hasPendingCurrencyRoute = \Illuminate\Support\Facades\Route::has('acc-transactions.pending-currency');
                                                        @endphp
                                                        <br><small class="text-muted values-original">
                                                            {{ number_format((float)$transaction->value, 2) }}
                                                            @if($hasPendingCurrencyRoute)
                                                                <select class="form-control form-control-sm currency-select-inline" style="width:auto;display:inline-block;min-width:80px;max-width:120px" data-rate="{{ $transaction->exchangeRate ?? '' }}" title="Currency">
                                                                    <option value="{{ $txCurrency ?: '' }}" selected>{{ $txCurrency ?: '—' }}</option>
                                                                    <option value="" disabled>Loading...</option>
                                                                </select>
                                                            @else
                                                                {{ $txCurrency ?: '—' }}
                                                            @endif
                                                            (Rate: <span class="rate-display">{{ $transaction->exchangeRate }}</span>)
                                                        </small>
                                                    @else
                                                        <br><small class="text-muted">—</small>
                                                    @endif
                                                </td>
                                                <td class="editable-date" data-field="transaction_date" data-value="{{ $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') : '' }}">
                                                    <span class="date-display {{ !$transaction->transaction_date ? 'text-muted' : '' }}">{{ $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('M d, Y') : 'N/A' }}</span>
                                                    <input type="date" class="form-control form-control-sm date-edit-input d-none" style="width:150px;display:inline-block">
                                                    <i class="fas fa-edit ml-1 text-muted small edit-trigger-date" style="cursor:pointer" title="Edit transaction date"></i>
                                                </td>
                                                <td>
                                                    @if($transaction->created_at)
                                                        {{ \Carbon\Carbon::parse($transaction->created_at)->format('M d, Y') }}
                                                        <br><small class="text-muted">{{ \Carbon\Carbon::parse($transaction->created_at)->format('H:i') }}</small>
                                                    @else
                                                        <span class="text-muted">N/A</span>
                                                    @endif
                                                </td>
                                                <td>{{ $transaction->filing_date ?? '—' }}</td>
                                                <td>
                                                    @if($transaction->deadline)
                                                        <span class="badge {{ \Carbon\Carbon::parse($transaction->deadline)->isPast() ? 'badge-danger' : 'badge-success' }}">
                                                            {{ \Carbon\Carbon::parse($transaction->deadline)->format('M d, Y') }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">No deadline</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="approval-sequence">
                                                        @foreach($transaction->approval_sequence ?? [] as $index => $role)
                                                            @php $isCurrent = $role['is_current'] ?? ($index === $transaction->approval_index); @endphp
                                                            <div class="d-flex align-items-center mb-1">
                                                                <span class="badge {{ ($role['status'] ?? '') == 'T' ? 'badge-success' : ($isCurrent ? 'badge-warning' : 'badge-secondary') }}">
                                                                    {{ $role['name'] ?? 'Step ' . ($index + 1) }}
                                                                </span>
                                                                <span class="ml-2 text-sm {{ $isCurrent ? 'text-warning font-weight-bold' : 'text-muted' }}">
                                                                    {{ $role['flavor'] ?? '' }}
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        @php
                                                            $canApprove = auth()->user()->canTransaction('transaction-approve');
                                                            $canReject = auth()->user()->canTransaction('transaction-reject');
                                                        @endphp
                                                        @if($canApprove)
                                                            <button type="button" class="btn btn-sm btn-success btn-approve" title="Approve"><i class="fas fa-check"></i> Approve</button>
                                                        @endif
                                                        @if($canReject)
                                                            <button type="button" class="btn btn-sm btn-danger btn-reject" title="Reject"><i class="fas fa-times"></i> Reject</button>
                                                        @endif
                                                        <a href="{{ route('acc-transactions.edit', $transaction->id) }}" class="btn btn-sm btn-primary" title="Review & Approve"><i class="fas fa-eye"></i> Review</a>
                                                        <a href="{{ route('acc-transactions.index', ['table' => $transaction->related_table, 'id' => $transaction->related_id]) }}" class="btn btn-sm btn-info" title="View Related Item"><i class="fas fa-external-link-alt"></i></a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <div class="pagination-info">
                                    Showing {{ $transactions->firstItem() }} to {{ $transactions->lastItem() }} 
                                    of {{ $transactions->total() }} results
                                </div>
                                <div class="pagination-links">
                                    {{ $transactions->links() }}
                                </div>
                            </div>
                        @else
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle fa-2x mb-3"></i>
                                <h4>No Pending Transactions</h4>
                                <p>There are no transactions currently pending your approval.</p>
                                <a href="{{ route('acc-transactions.waiting') }}" class="btn btn-outline-primary">
                                    View Waiting Transactions
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Approve / Reject Modal -->
    <div class="modal fade" id="decisionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="decisionModalTitle">Approve</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="decisionTransactionId" value="">
                    <input type="hidden" id="decisionValue" value="">
                    <input type="hidden" id="decisionRoleRanks" value="">
                    <div id="approval-note-group" class="form-group">
                        <label for="approval_note">Approval note</label>
                        <textarea id="approval_note" class="form-control" rows="3" placeholder="Optional"></textarea>
                    </div>
                    <div id="rejection-reason-group" class="form-group d-none">
                        <label for="rejection_reason">Rejection reason</label>
                        <textarea id="rejection_reason" class="form-control" rows="3" placeholder="Optional"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" id="decisionSubmitBtn">Submit</button>
                </div>
            </div>
        </div>
    </div>

    @include('layouts.footer')
</div>

@include('layouts.footerscript')

<style>
.approval-sequence {
    max-width: 200px;
}

.approval-sequence .badge {
    font-size: 0.75em;
}

.pagination-info {
    font-size: 0.9em;
    color: #6c757d;
}

.pagination-links .pagination {
    margin: 0;
}

.pagination-links .page-link {
    color: #007bff;
    border: 1px solid #dee2e6;
    margin: 0 2px;
    border-radius: 4px;
}

.pagination-links .page-link:hover {
    background-color: #007bff;
    border-color: #007bff;
    color: white;
}

.pagination-links .page-item.active .page-link {
    background-color: #007bff;
    border-color: #007bff;
}

.table th {
    background-color: #343a40;
    color: white;
    border-color: #454d55;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.1);
}
</style>

<script>
$(document).ready(function() {
    var csrf = $('meta[name="csrf-token"]').attr('content');
    if (!csrf) csrf = $('input[name="_token"]').val();

    var AJAX_DELAY_MS = 6000;

    $('.select2').select2({ theme: 'bootstrap4', allowClear: true });

    @php
        $pendingCurrencyUrlBase = \Illuminate\Support\Facades\Route::has('acc-transactions.pending-currency') ? route('acc-transactions.pending-currency', ['id' => 0]) : null;
    @endphp
    var pendingCurrencyUrlBase = {!! json_encode($pendingCurrencyUrlBase ?? null) !!};

    // Currency select in Values column (only when route exists)
    if (pendingCurrencyUrlBase) {
        window.currencyRates = {};
        $.get('{{ route("fetch-currencies") }}').done(function(res) {
            if (res.success && res.rates) {
                window.currencyRates = res.rates;
                var codes = Object.keys(res.rates).sort();
                $('.currency-select-inline').each(function() {
                    var sel = $(this);
                    var current = sel.val();
                    sel.find('option').remove();
                    sel.append($('<option value="">—</option>'));
                    codes.forEach(function(code) {
                        var rate = res.rates[code];
                        var opt = $('<option></option>').attr('value', code).attr('data-rate', rate).text(code + ' (Rate: ' + parseFloat(rate).toFixed(6) + ')');
                        if (code === current) opt.prop('selected', true);
                        sel.append(opt);
                    });
                });
            }
        }).fail(function() {
            $('.currency-select-inline').each(function() {
                $(this).find('option').filter(function() { return $(this).val() !== ''; }).text($(this).val() || '—');
                $(this).find('option[value=""]').remove();
            });
        });

        $('.currency-select-inline').on('change', function() {
            var sel = $(this);
            var cell = sel.closest('.values-cell');
            var id = cell.data('transaction-id');
            var code = sel.val();
            if (!code) return;
            var rate = parseFloat(sel.find('option:selected').data('rate')) || (window.currencyRates[code] ? parseFloat(window.currencyRates[code]) : null);
            var url = pendingCurrencyUrlBase.replace(/\/0$/, '/' + id);
            setTimeout(function() {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: { _token: csrf, _method: 'PATCH', currency_code: code, exchange_rate: rate },
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).done(function(r) {
                    cell.find('.rate-display').text(r.exchange_rate);
                    if (r.value_usd != null) cell.find('.value-usd-display').text('$' + parseFloat(r.value_usd).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                }).fail(function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || xhr.statusText || 'Failed to update currency';
                    alert(msg);
                });
            }, AJAX_DELAY_MS);
        });
    }

    // Approve / Reject modal
    function openDecisionModal(btn, decision) {
        var row = btn.closest('tr');
        $('#decisionTransactionId').val(row.data('transaction-id'));
        $('#decisionRoleRanks').val(row.data('role-ranks'));
        $('#decisionValue').val(decision);
        $('#approval_note').val('');
        $('#rejection_reason').val('');
        if (decision === 'approve') {
            $('#decisionModalTitle').text('Approve transaction');
            $('#approval-note-group').removeClass('d-none');
            $('#rejection-reason-group').addClass('d-none');
        } else {
            $('#decisionModalTitle').text('Reject transaction');
            $('#approval-note-group').addClass('d-none');
            $('#rejection-reason-group').removeClass('d-none');
        }
        $('#decisionModal').modal('show');
    }
    $('.btn-approve').on('click', function() { openDecisionModal($(this), 'approve'); });
    $('.btn-reject').on('click', function() { openDecisionModal($(this), 'reject'); });

    $('#decisionSubmitBtn').on('click', function() {
        var id = $('#decisionTransactionId').val();
        var decision = $('#decisionValue').val();
        var roleRanks = $('#decisionRoleRanks').val();
        var note = decision === 'approve' ? $('#approval_note').val() : $('#rejection_reason').val();
        var payload = {
            _token: csrf,
            _method: 'PUT',
            decision: decision,
            role_ranks: typeof roleRanks === 'string' ? roleRanks : JSON.stringify(roleRanks || [])
        };
        if (decision === 'approve') payload.approval_note = note;
        else payload.rejection_reason = note;
        var updateUrl = '{{ route("acc-transactions.update", ["id" => 0]) }}'.replace(/\/0$/, '/' + id);
        setTimeout(function() {
            $.ajax({
                url: updateUrl,
                type: 'POST',
                data: payload,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).done(function(res) {
                $('#decisionModal').modal('hide');
                if (res.success) window.location.reload();
            }).fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || xhr.statusText || 'Request failed';
                alert(msg);
            });
        }, AJAX_DELAY_MS);
    });

    // Inline edit Reference (AJAX)
    $('.edit-trigger-ref').on('click', function(e) {
        e.stopPropagation();
        var cell = $(this).closest('.editable-ref');
        var display = cell.find('.ref-display');
        if (cell.find('.ref-edit-input').length) return;
        var val = cell.data('value') || '';
        var input = $('<input type="text" class="form-control form-control-sm ref-edit-input" style="width:140px" value="' + (val || '').replace(/"/g, '&quot;') + '">');
        display.addClass('d-none');
        cell.find('.edit-trigger-ref').before(input);
        input.focus().on('blur', function() {
            var newVal = $(this).val();
            var id = cell.closest('tr').data('transaction-id');
            var pendingFieldUrl = '{{ route("acc-transactions.pending-field", ["id" => 0]) }}'.replace(/\/0$/, '/' + id);
            setTimeout(function() {
                $.ajax({
                    url: pendingFieldUrl,
                    type: 'POST',
                    data: { _token: csrf, _method: 'PATCH', field: 'aiptref', value: newVal },
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                }).done(function(r) {
                    cell.data('value', r.value);
                    display.text(r.display || newVal).removeClass('d-none');
                }).always(function() {
                    input.remove();
                    display.removeClass('d-none');
                });
            }, AJAX_DELAY_MS);
        });
    });

    // Inline edit Type (AJAX)
    $('.edit-trigger-type').on('click', function(e) {
        e.stopPropagation();
        var cell = $(this).closest('.editable-type');
        var display = cell.find('.type-display');
        var sel = cell.find('.type-select');
        if (sel.hasClass('d-none')) {
            display.addClass('d-none');
            sel.removeClass('d-none');
            sel.focus();
        }
    });
    $('.type-select').on('change', function() {
        var sel = $(this);
        var cell = sel.closest('.editable-type');
        var display = cell.find('.type-display');
        var id = cell.closest('tr').data('transaction-id');
        var val = sel.val();
        var pendingFieldUrl = '{{ route("acc-transactions.pending-field", ["id" => 0]) }}'.replace(/\/0$/, '/' + id);
        setTimeout(function() {
            $.ajax({
                url: pendingFieldUrl,
                type: 'POST',
                data: { _token: csrf, _method: 'PATCH', field: 'type_transactions_id', value: val },
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).done(function(r) {
                display.text(r.display).removeClass('d-none');
                cell.data('value', r.value);
            }).always(function() {
                sel.addClass('d-none');
                display.removeClass('d-none');
            });
        }, AJAX_DELAY_MS);
    });

    // Inline edit Transaction Date (AJAX)
    $('.edit-trigger-date').on('click', function(e) {
        e.stopPropagation();
        var cell = $(this).closest('.editable-date');
        var display = cell.find('.date-display');
        var input = cell.find('.date-edit-input');
        if (input.hasClass('d-none')) {
            input.val(cell.data('value') || '').removeClass('d-none');
            display.addClass('d-none');
            cell.find('.edit-trigger-date').addClass('d-none');
            input.focus();
        }
    });
    $('.date-edit-input').on('change', function() {
        var input = $(this);
        var cell = input.closest('.editable-date');
        var display = cell.find('.date-display');
        var id = cell.closest('tr').data('transaction-id');
        var val = input.val();
        var pendingFieldUrl = '{{ route("acc-transactions.pending-field", ["id" => 0]) }}'.replace(/\/0$/, '/' + id);
        setTimeout(function() {
            $.ajax({
                url: pendingFieldUrl,
                type: 'POST',
                data: { _token: csrf, _method: 'PATCH', field: 'transaction_date', value: val },
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            }).done(function(r) {
                cell.data('value', r.value || '');
                var text = r.display || 'N/A';
                display.text(text).toggleClass('text-muted', text === 'N/A').removeClass('d-none');
            }).fail(function(xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || xhr.statusText || 'Failed to save date';
                alert(msg);
            }).always(function() {
                input.addClass('d-none').val('');
                display.removeClass('d-none');
                cell.find('.edit-trigger-date').removeClass('d-none');
            });
        }, AJAX_DELAY_MS);
    });
    $('.date-edit-input').on('blur', function() {
        var input = $(this);
        if (input.hasClass('d-none')) return;
        var cell = input.closest('.editable-date');
        var display = cell.find('.date-display');
        input.addClass('d-none').val('');
        display.removeClass('d-none');
        cell.find('.edit-trigger-date').removeClass('d-none');
    });
});
</script>

</body>
</html> 
