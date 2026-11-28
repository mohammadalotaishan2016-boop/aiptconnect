@extends('patent::layouts.master')

@section('title', __('Transaction Details') . ' - ' . $transaction->reference_no)

@section('content')
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">{{ __('Transaction Details') }}</h5>
                        <small class="text-muted">{{ $transaction->reference_no }}</small>
                    </div>
                    <div>
                        <a href="{{ route('patent.transactions.edit', [$patent->id, $transaction->id]) }}"
                            class="btn btn-primary">
                            <i class="fas fa-edit"></i> {{ __('Edit') }}
                        </a>
                        <a href="{{ route('patent.transactions.index', $patent->id) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> {{ __('Back to Transactions') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Transaction Information -->
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">{{ __('Transaction Information') }}</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Reference No:</strong></td>
                                                    <td>{{ $transaction->reference_no }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>{{ __('Transaction Type:') }}</strong></td>
                                                    <td>{{ $transaction->transactionType->name ?? 'N/A' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>{{ __('AIPT Reference:') }}</strong></td>
                                                    <td>
                                                        <span
                                                            class="badge bg-primary">{{ $transaction->aipt_ref ?? 'N/A' }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td><strong>{{ __('Country:') }}</strong></td>
                                                    <td>{{ $transaction->country ?? 'N/A' }}</td>
                                                </tr>

                                                @if ($subApplication)
                                                <tr>
                                                    <td><strong>Filing no:</strong></td>


                                                    <td>
                                                        <span class="badge bg-success fs-6">


                                                            ({{ $transaction->countryDetails->filing_no ?? 'N/A' }})

                                                        </span>
                                                </tr>
                                                @endif
                                                <tr>
                                                    <td><strong>{{ __('Client:') }}</strong></td>
                                                    <td>
                                                        @if ($allClients && $allClients->count() > 0)
                                                        @php
                                                        $user = auth()->user();
                                                        $canEditClient = auth()->check() && $user->can('pt-transaction-edit-client');
                                                        @endphp

                                                        <select class="form-select"
                                                            id="transactionClientSelect"
                                                            style="max-width: 400px; {{ $canEditClient ? '' : 'cursor: not-allowed;' }}"
                                                            {{ $canEditClient ? '' : 'disabled' }}>

                                                            <option value="">-- Not Assigned --</option>

                                                            @foreach ($allClients as $appClient)
                                                            <option value="{{ $appClient->id }}"
                                                                {{ $client && $client->id == $appClient->id ? 'selected' : '' }}>
                                                                {{ $appClient->client_name }}
                                                            </option>
                                                            @endforeach

                                                        </select>

                                                        <small id="transactionClientStatus" class="text-muted d-block mt-1">
                                                            @if ($client)
                                                            <i class="fas fa-check-circle text-success"></i>
                                                            {{ $client->client_name }} is assigned to this transaction
                                                            @else
                                                            <i class="fas fa-info-circle"></i>
                                                            No client assigned to this transaction
                                                            @endif
                                                        </small>

                                                        @if ($canEditClient)
                                                        <small class="text-muted d-block">
                                                            <i class="fas fa-mouse-pointer"></i>
                                                            Change client to update assignment (auto-save).
                                                        </small>
                                                        @endif
                                                        @else
                                                        <span class="text-muted">No clients linked to this application</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                                @if ($associate)
                                                <tr>
                                                    <td><strong>Associate:</strong></td>
                                                    <td>
                                                        <span
                                                            class="badge bg-success fs-6">{{ $associate->name ?? 'N/A' }}</span>
                                                    </td>
                                                </tr>
                                                @endif
                                                @if ($subApplication)
                                                <tr>
                                                    <td><strong>Assigned Sub-Application:</strong></td>
                                                    <td>
                                                        <span class="badge bg-success fs-6">
                                                            {{ $subApplication->country_name ?? 'N/A' }}
                                                            @if ($subApplication->aipt_ref)
                                                            ({{ $subApplication->aipt_ref }})
                                                            @endif
                                                        </span>
                                                        @if ($allSubApplications && $allSubApplications->count() > 1)
                                                        <br><small
                                                            class="text-muted">({{ $allSubApplications->count() }}
                                                            sub-applications in application)</small>
                                                        @endif
                                                    </td>


                                                    </td>
                                                </tr>
                                                @endif






                                                <tr>
                                                    <td><strong>Amount:</strong></td>
                                                    <td>
                                                        <strong
                                                            class="text-primary">{{ $transaction->formatted_amount_usd }}</strong>
                                                        @if ($transaction->currency !== 'USD')
                                                        <br><small class="text-muted">{{ $transaction->amount }}
                                                            {{ $transaction->currency }}</small>
                                                        @endif
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                        <div class="col-md-6">
                                            <table class="table table-borderless">
                                                <tr>
                                                    <td><strong>Exchange Rate:</strong></td>
                                                    <td>{{ number_format($transaction->exchange_rate, 4) }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Transaction Date:</strong></td>
                                                    <td>{{ $transaction->transaction_date ? $transaction->transaction_date->format('M d, Y') : 'N/A' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Deadline:</strong></td>
                                                    <td>
                                                        @if ($transaction->deadline)
                                                        {{ $transaction->deadline->format('M d, Y') }}
                                                        @if ($transaction->is_overdue)
                                                        <span class="badge bg-danger ms-2">{{ __('Overdue') }}</span>
                                                        @elseif($transaction->days_until_deadline !== null && $transaction->days_until_deadline <= 7)
                                                            <span
                                                            class="badge bg-warning ms-2">{{ $transaction->days_until_deadline }}
                                                            days left</span>
                                                            @endif
                                                            @else
                                                            N/A
                                                            @endif
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Payment Method:</strong></td>
                                                    <td>{{ $transaction->payment_method ? ucfirst(str_replace('_', ' ', $transaction->payment_method)) : 'N/A' }}
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Transaction Reference:</strong></td>
                                                    <td>{{ $transaction->transaction_reference ?? 'N/A' }}</td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>

                                    @if ($transaction->description)
                                    <div class="mt-3">
                                        <h6>{{ __('Description') }}</h6>
                                        <p class="text-muted">{{ $transaction->description }}</p>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Status and Actions -->
                        @can('PT-View-Status-&-Actions')
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">{{ __('Status & Actions') }}</h6>
                                </div>

                                <div class="card-body">

                                    {{-- Status --}}
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <strong>{{ __('Status:') }}</strong>
                                        </label>
                                        <div>
                                            <span class="badge bg-{{ $transaction->status_badge }} fs-6">
                                                {{ ucfirst($transaction->status) }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Bill Status --}}
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <strong>Bill Status:</strong>
                                        </label>
                                        <div>
                                            <span class="badge bg-{{ $transaction->bill_status_badge }} fs-6">
                                                {{ ucfirst(str_replace('_', ' ', $transaction->bill_status)) }}
                                            </span>
                                        </div>
                                    </div>

                                    {{-- Invoice --}}
                                    @if ($transaction->invoice_no)
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <strong>Invoice No:</strong>
                                        </label>
                                        <div>{{ $transaction->invoice_no }}</div>
                                    </div>
                                    @endif


                                    {{-- PT Actions --}}
                                    <div class="d-grid gap-2">

                                        {{-- Approve --}}
                                        @can('PT-Approve-Transaction')
                                        @if ($transaction->status === 'pending')
                                        <form method="POST"
                                            action="{{ route('patent.transactions.approve', [$patent->id, $transaction->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="fas fa-check"></i>
                                                {{ __('Approve Transaction') }}
                                            </button>
                                        </form>
                                        @endif
                                        @endcan


                                        {{-- Reject --}}
                                        @can('PT-Reject-Transaction')
                                        @if ($transaction->status === 'pending')
                                        <form method="POST"
                                            action="{{ route('patent.transactions.reject', [$patent->id, $transaction->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-danger w-100">
                                                <i class="fas fa-times"></i>
                                                {{ __('Reject Transaction') }}
                                            </button>
                                        </form>
                                        @endif
                                        @endcan


                                        {{-- Mark as Paid --}}
                                        @can('PT-Mark-Transaction-Paid')
                                        @if ($transaction->status === 'approved')
                                        <form method="POST"
                                            action="{{ route('patent.transactions.mark-paid', [$patent->id, $transaction->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-info w-100">
                                                <i class="fas fa-dollar-sign"></i>
                                                {{ __('Mark as Paid') }}
                                            </button>
                                        </form>
                                        @endif
                                        @endcan

                                    </div>


                                    {{-- Accounting Actions --}}
                                    @can('PT-Accounting-Approve-Transaction')
                                    @can('PT-Accounting-Reject-Transaction')

                                    @if (
                                    $transaction->acc_status == 'pending' ||
                                    ($transaction->acc_status == null && $transaction->status === 'approved')
                                    )
                                    <div class="d-grid gap-2">
                                        <br>

                                        {{-- Accounting Approve --}}
                                        <form method="POST"
                                            action="{{ route('patent.transactions.acc_approve', [$patent->id, $transaction->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-success w-100">
                                                <i class="fas fa-check"></i>
                                                {{ __('ACC Approve Transaction') }}
                                            </button>
                                        </form>

                                        {{-- Accounting Reject --}}
                                        <form method="POST"
                                            action="{{ route('patent.transactions.acc_reject', [$patent->id, $transaction->id]) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-danger w-100">
                                                <i class="fas fa-times"></i>
                                                {{ __('ACC Reject Transaction') }}
                                            </button>
                                        </form>

                                    </div>
                                    @endif

                                    @endcan
                                    @endcan

                                </div>
                            </div>
                        </div>

                        @else
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">{{ __('Status & Actions') }}</h6>
                                </div>

                                <div class="card-body">
                                    <div class="alert alert-warning">
                                        <i class="fas fa-lock me-2"></i>
                                        <strong>{{ __('Access Restricted') }}</strong><br>
                                        <small>
                                            {{ __('You do not have permission to view Status & Actions.') }}
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endcan
                        <!-- Transaction History -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="mb-0">{{ __('Transaction History') }}</h6>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-primary"></div>
                                        <div class="timeline-content">
                                            <h6 class="timeline-title">{{ __('Transaction Created') }}</h6>
                                            <p class="timeline-text text-muted">
                                                Created by {{ $transaction->creator->name ?? 'Unknown' }}
                                            </p>
                                            <small
                                                class="text-muted">{{ $transaction->created_at->format('M d, Y H:i') }}</small>
                                        </div>
                                    </div>

                                    @if ($transaction->approved_at)
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-success"></div>
                                        <div class="timeline-content">
                                            <h6 class="timeline-title">{{ __('Transaction Approved') }}</h6>
                                            <p class="timeline-text text-muted">
                                                Approved by {{ $transaction->approver->name ?? 'Unknown' }}
                                            </p>
                                            <small
                                                class="text-muted">{{ $transaction->approved_at->format('M d, Y H:i') }}</small>
                                        </div>
                                    </div>
                                    @endif


                                    @if ($transaction->status === 'paid')
                                    <div class="timeline-item">
                                        <div class="timeline-marker bg-info"></div>
                                        <div class="timeline-content">
                                            <h6 class="timeline-title">{{ __('Payment Completed') }}</h6>
                                            <p class="timeline-text text-muted">
                                                {{ __('Transaction marked as paid') }}
                                            </p>
                                            <small
                                                class="text-muted">{{ $transaction->updated_at->format('M d, Y H:i') }}</small>
                                        </div>
                                    </div>
                                    @endif

                                    @if ($transaction->acc_approved_at)
                                    <div class="timeline-item ">
                                        <div class="timeline-marker bg-success"></div>
                                        <div class="timeline-content">
                                            <h6 class="timeline-title">{{ __('Accountant Approved') }}</h6>
                                            <p class="timeline-text text-muted">
                                                Approved by {{ $transaction->Accapprover->name ?? 'Unknown' }}
                                            </p>
                                            <small class="text-muted">
                                                {{ $transaction->acc_approved_at
                                                            ? \Carbon\Carbon::parse($transaction->acc_approved_at)->format('M d, Y H:i')
                                                            : '-' }}
                                            </small>

                                        </div>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Comments Section -->
                @if ($transaction->comments->count() > 0)
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">{{ __('Comments') }}</h6>
                            </div>
                            <div class="card-body">
                                @foreach ($transaction->comments as $comment)
                                <div class="comment-item border-bottom pb-3 mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong>{{ $comment->addedBy->name ?? 'Unknown' }}</strong>
                                            <span
                                                class="text-muted ms-2">{{ $comment->created_at->format('M d, Y H:i') }}</span>
                                        </div>
                                        <span
                                            class="badge bg-{{ $comment->status === 'active' ? 'success' : 'secondary' }}">
                                            {{ ucfirst($comment->status) }}
                                        </span>
                                    </div>
                                    <p class="mt-2 mb-0">{{ $comment->comment }}</p>
                                </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                @endif

                @can('PT-View-Transaction-History')
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="fas fa-history me-1"></i> {{ __('Transaction History') }}
                        </h5>
                    </div>

                    <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped table-hover mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>#</th>
                                        <th>{{ __('User') }}</th>
                                        <th>{{ __('Action') }}</th>
                                        <th>{{ __('Changes') }}</th>
                                        <th>{{ __('Date') }}</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse($audits as $audit)
                                    @php
                                    $old = json_decode($audit->old_values, true) ?? [];
                                    $new = json_decode($audit->new_values, true) ?? [];
                                    $exclude = ['created_at', 'updated_at'];
                                    $changes = [];

                                    foreach ($new as $key => $value) {
                                    if (in_array($key, $exclude)) {
                                    continue;
                                    }

                                    if (!array_key_exists($key, $old) || $old[$key] != $value) {
                                    $changes[$key] = [
                                    'from' => $old[$key] ?? 'empty',
                                    'to' => $value ?? 'empty',
                                    ];
                                    }
                                    }
                                    @endphp

                                    <tr>
                                        <td>{{ $audit->id }}</td>

                                        <td>
                                            {{ optional(DB::table('users')->find($audit->changed_by))->name ?? 'System/Guest' }}
                                        </td>

                                        <td>{{ ucfirst($audit->action) }}</td>

                                        <td>
                                            @if (count($changes))
                                            <ul class="mb-0">
                                                @foreach ($changes as $field => $val)
                                                <li>
                                                    <strong>
                                                        {{ ucwords(str_replace('_', ' ', $field)) }}:
                                                    </strong>
                                                    From "{{ $val['from'] }}"
                                                    To "{{ $val['to'] }}"
                                                </li>
                                                @endforeach
                                            </ul>
                                            @else
                                            <span class="text-muted">
                                                {{ __('No changes') }}
                                            </span>
                                            @endif
                                        </td>

                                        <td>
                                            {{ \Carbon\Carbon::parse($audit->created_at)->format('Y-m-d H:i:s') }}
                                        </td>
                                    </tr>

                                    @empty
                                    <tr>
                                        <td colspan="5" class="text-center">
                                            {{ __('No audits found.') }}
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endcan
            </div>
        </div>
    </div>
</div>
</div>

<style>
    .timeline {
        position: relative;
        padding-left: 30px;
    }

    .timeline-item {
        position: relative;
        margin-bottom: 20px;
    }

    .timeline-marker {
        position: absolute;
        left: -35px;
        top: 5px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
    }

    .timeline-content {
        padding-left: 15px;
    }

    .timeline-title {
        margin-bottom: 5px;
        font-size: 14px;
        font-weight: 600;
    }

    .timeline-text {
        font-size: 13px;
        margin-bottom: 5px;
    }
</style>
@push('scripts')
@can('pt-transaction-edit-client')


<script>
    $(document).ready(function() {
        const $clientSelect = $('#transactionClientSelect');
        const $status = $('#transactionClientStatus');

        if ($clientSelect.length === 0) {
            return;
        }

        $clientSelect.on('change', function() {
            const clientId = $(this).val();

            $.ajax({
                url: "{{ route('patent.transactions.update-client', [$patent->id, $transaction->id]) }}",
                method: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    client_id: clientId
                },
                beforeSend: function() {
                    $clientSelect.prop('disabled', true);
                    $status
                        .removeClass('text-success text-danger')
                        .addClass('text-muted')
                        .html('<i class="fas fa-spinner fa-spin"></i> Updating client...');
                },
                success: function(response) {
                    if (response.success) {
                        if (response.client) {
                            $status
                                .removeClass('text-muted text-danger')
                                .addClass('text-success')
                                .html('<i class="fas fa-check-circle"></i> ' +
                                    response.client.client_name +
                                    ' is assigned to this transaction');
                        } else {
                            $status
                                .removeClass('text-success text-danger')
                                .addClass('text-muted')
                                .html(
                                    '<i class="fas fa-info-circle"></i> No client assigned to this transaction'
                                );
                        }
                    } else {
                        $status
                            .removeClass('text-muted text-success')
                            .addClass('text-danger')
                            .html('<i class="fas fa-exclamation-circle"></i> ' + (response
                                .message || 'Failed to update client.'));
                    }
                },
                error: function(xhr) {
                    let message = 'Failed to update client.';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    $status
                        .removeClass('text-muted text-success')
                        .addClass('text-danger')
                        .html('<i class="fas fa-exclamation-circle"></i> ' + message);
                },
                complete: function() {
                    $clientSelect.prop('disabled', false);
                }
            });
        });
    });
</script>
@endcan
@endpush
@endsection