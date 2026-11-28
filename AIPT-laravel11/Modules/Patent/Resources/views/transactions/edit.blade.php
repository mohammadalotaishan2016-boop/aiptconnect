@extends('patent::layouts.master')

@section('title', __('Edit Transaction') . ' - ' . $transaction->reference_no)

@section('styles')
    <style>
        /* Enhanced Approval Workflow Styles */
        .approval-workflow {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .workflow-step {
            display: flex;
            align-items: center;
            position: relative;
        }

        .step-content {
            text-align: center;
            min-width: 120px;
        }

        .step-badge .badge {
            font-size: 0.9rem;
            border-radius: 25px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .step-badge .badge:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .current-step .step-badge .badge {
            animation: pulse 2s infinite;
        }

        .completed-step .step-badge .badge {
            border: 2px solid #28a745;
        }

        .workflow-arrow {
            margin: 0 15px;
            font-size: 1.2rem;
            color: #6c757d;
        }

        .step-status {
            margin-top: 5px;
        }

        .step-status small {
            font-size: 0.75rem;
            font-weight: 500;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7);
            }

            70% {
                box-shadow: 0 0 0 10px rgba(255, 193, 7, 0);
            }

            100% {
                box-shadow: 0 0 0 0 rgba(255, 193, 7, 0);
            }
        }

        /* Progress bar enhancements */
        .progress {
            border-radius: 10px;
            background-color: #e9ecef;
        }

        .progress-bar {
            border-radius: 10px;
            transition: width 0.6s ease;
        }

        /* Responsive design */
        @media (max-width: 768px) {
            .approval-workflow {
                flex-direction: column;
                align-items: stretch;
            }

            .workflow-step {
                margin-bottom: 15px;
            }

            .workflow-arrow {
                transform: rotate(90deg);
                margin: 10px auto;
            }
        }
    </style>
@endsection

@section('content')
    <div class="container-fluid mt-4">

        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">{{ __('Edit Transaction') }}</h5>
                            <small class="text-muted">{{ $transaction->reference_no }}</small>
                        </div>
                        <a href="{{ route('patent.transactions.index', $patent->id) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> {{ __('Back to Transactions') }}
                        </a>
                    </div>

                    <div class="card-body">
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="{{ __('Close') }}"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="{{ __('Close') }}"></button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <h6 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Please fix the
                                    following errors:</h6>
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="{{ __('Close') }}"></button>
                            </div>
                        @endif

                        <form method="POST"
                            action="{{ route('patent.transactions.update', [$patent->id, $transaction->id]) }}"
                            id="transactionEditForm">
                            @csrf
                            @method('PUT')

                            <!-- Enhanced Approval Sequence -->
                            <div class="card mb-4">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="fas fa-route"></i> {{ __('Approval Workflow Sequence') }}</h5>
                                </div>
                                <div class="card-body">
                                    <div class="approval-workflow">
                                        @if (isset($transaction->approval_sequence) && count($transaction->approval_sequence) > 0)
                                            @foreach ($transaction->approval_sequence as $index => $step)
                                                @php
                                                    $status = $step['status'] ?? 'F';
                                                    $isDone = $status === 'T';
                                                    $isCurrent = $index === $transaction->approval_index;
                                                    $isPending = !$isDone && !$isCurrent;

                                                    // Determine styling based on status
                                                    if ($isDone) {
                                                        $badgeClass = 'bg-success text-white';
                                                        $icon = '✅';
                                                        $statusText = 'Approved';
                                                    } elseif ($isCurrent) {
                                                        $badgeClass = 'bg-warning text-dark';
                                                        $icon = '⏳';
                                                        $statusText = 'Current Step';
                                                    } else {
                                                        $badgeClass = 'bg-secondary text-white';
                                                        $icon = '⏸️';
                                                        $statusText = 'Waiting';
                                                    }
                                                @endphp

                                                <div
                                                    class="workflow-step {{ $isCurrent ? 'current-step' : '' }} {{ $isDone ? 'completed-step' : '' }}">
                                                    <div class="step-content">
                                                        <div class="step-badge">
                                                            <span class="badge {{ $badgeClass }} px-3 py-2">
                                                                {{ $icon }} {{ $step['name'] }}
                                                            </span>
                                                        </div>
                                                        <div class="step-status">
                                                            <small class="text-muted">{{ $statusText }}</small>
                                                            @if ($isCurrent)
                                                                <br><small class="text-warning fw-bold">← Your turn to
                                                                    approve</small>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    @if (!$loop->last)
                                                        <div class="workflow-arrow">
                                                            <i class="fas fa-arrow-right text-muted"></i>
                                                        </div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        @else
                                            <div class="text-center py-4">
                                                <i class="fas fa-info-circle fa-2x text-muted mb-3"></i>
                                                <h6 class="text-muted">{{ __('No Approval Workflow Configured') }}</h6>
                                                <p class="text-muted small">This transaction doesn't have an approval
                                                    workflow set up.</p>
                                                @if (config('app.debug'))
                                                    <small class="text-muted">
                                                        Role Ranks: {{ json_encode($transaction->role_ranks) }}<br>
                                                        Approval Sequence:
                                                        {{ json_encode($transaction->approval_sequence ?? []) }}
                                                    </small>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <!-- Progress Summary -->
                                    @if (isset($transaction->approval_sequence) && count($transaction->approval_sequence) > 0)
                                        <div class="mt-3">
                                            @php
                                                $totalSteps = count($transaction->approval_sequence);
                                                $completedSteps = collect($transaction->approval_sequence)
                                                    ->where('status', 'T')
                                                    ->count();
                                                $progressPercentage =
                                                    $totalSteps > 0 ? ($completedSteps / $totalSteps) * 100 : 0;
                                            @endphp

                                            <div class="progress mb-2" style="height: 8px;">
                                                <div class="progress-bar bg-success" role="progressbar"
                                                    style="width: {{ $progressPercentage }}%"
                                                    aria-valuenow="{{ $progressPercentage }}" aria-valuemin="0"
                                                    aria-valuemax="100">
                                                </div>
                                            </div>

                                            <div class="d-flex justify-content-between">
                                                <small class="text-muted">
                                                    <strong>{{ $completedSteps }}</strong> of
                                                    <strong>{{ $totalSteps }}</strong> steps completed
                                                </small>
                                                <small class="text-muted">
                                                    {{ number_format($progressPercentage, 1) }}% Complete
                                                </small>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            @php
                                $allDone = collect($transaction->approval_sequence ?? [])->every(
                                    fn($step) => $step['status'] === 'T',
                                );
                            @endphp

                            @if (isset($transaction->approval_sequence) && count($transaction->approval_sequence) > 0 && !$allDone)
                                <input type="hidden" name="role_ranks" value='@json($transaction->role_ranks)' readonly>

                                <input type="hidden" name="decision" id="decision" value="">

                                <div class="mb-3 d-flex gap-2">
                                    <button type="button" class="btn btn-success" onclick="handleDecision('approve')">✅
                                        Approve</button>
                                    <button type="button" class="btn btn-danger" onclick="handleDecision('reject')">❌
                                        Reject</button>
                                </div>

                                <div id="approval-note-wrapper" class="mb-3 d-none">
                                    <label for="approval_note" class="form-label">{{ __('Approval Note') }}</label>
                                    <textarea name="approval_note" id="approval_note" class="form-control" rows="3"></textarea>
                                </div>

                                <div id="rejection-reason-wrapper" class="mb-3 d-none">
                                    <label for="rejection_reason" class="form-label">{{ __('Rejection Reason') }}</label>
                                    <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3"></textarea>
                                </div>
                            @elseif(isset($transaction->approval_sequence) && count($transaction->approval_sequence) > 0)
                                <div class="text-muted mt-4">
                                    ✅ All approval steps completed.
                                </div>
                            @else
                                <div class="text-muted mt-4">
                                    <i class="fas fa-info-circle"></i> No approval workflow configured for this
                                    transaction.
                                </div>
                            @endif


                            <div class="row">
                                <!-- Transaction Type -->
                                <div class="col-md-6 mb-3">
                                    <label for="transaction_type_id" class="form-label">{{ __('Transaction Type') }} <span
                                            class="text-danger">*</span></label>
                                    <select name="transaction_type_id" id="transaction_type_id"
                                        class="form-select select2 @error('transaction_type_id') is-invalid @enderror"
                                        required>
                                        <option value="">{{ __('-- Select Transaction Type --') }}</option>
                                        @foreach ($transactionTypes as $type)
                                            <option value="{{ $type->id }}"
                                                {{ old('transaction_type_id', $transaction->transaction_type_id) == $type->id ? 'selected' : '' }}>
                                                {{ $type->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('transaction_type_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                @php
                                    $selectedSubApp = $subApplications->firstWhere(
                                        'id',
                                        old('country_detail_id', $transaction->country_detail_id),
                                    );
                                @endphp

                                <div class="col-md-6 mb-3">
                                    <label class="form-label">{{ __('Filling no') }} <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control"
                                        value="{{ $selectedSubApp ? $selectedSubApp->filing_no : '' }}" readonly>
                                </div>


                                @php
                                    $canManageClient =
                                        ($isPTManager ?? false) ||
                                        auth()->user()->hasRole('system_admin') ||
                                        auth()->user()->hasRole('System Admin') ||
                                        auth()->user()->role_id == 1;
                                @endphp
                                @if ($canManageClient)
                                    <div class="row">
                                        <!-- Client Selection (PT Manager & System Admin Only) -->
                                        <div class="col-md-6 mb-3">
                                            <label for="target_id" class="form-label">{{ __('Client') }} <span
                                                    class="text-danger">*</span></label>
                                            <select name="target_id" id="target_id"
                                                class="form-select select2 @error('target_id') is-invalid @enderror"
                                                required>
                                                <option value="">{{ __('-- Select Client --') }}</option>
                                                @foreach ($clients as $client)
                                                    <option value="{{ $client->id }}"
                                                        {{ old('target_id', $transaction->target_id) == $client->id ? 'selected' : '' }}>
                                                        {{ $client->client_name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="form-text text-muted">Select which client this transaction
                                                belongs to (PT Manager & System Admin only)</small>
                                            <input type="hidden" name="target_type" value="clients">
                                            @error('target_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- Sub-Application (Country Detail) Selection (PT Manager & System Admin Only) -->
                                        <div class="col-md-6 mb-3">
                                            <label for="country_detail_id" class="form-label">Sub-Application (Country)
                                                <span class="text-danger">*</span></label>
                                            <select name="country_detail_id" id="country_detail_id"
                                                class="form-select select2 @error('country_detail_id') is-invalid @enderror"
                                                required>
                                                <option value="">-- Select Sub-Application --</option>
                                                @foreach ($subApplications as $subApp)
                                                    <option value="{{ $subApp->id }}"
                                                        data-country="{{ $subApp->country_name }}"
                                                        data-filing="{{ $subApp->filing_no }}"
                                                        {{ old('country_detail_id', $transaction->country_detail_id) == $subApp->id ? 'selected' : '' }}>
                                                        {{ $subApp->country_name }}


                                                        @if ($subApp->filing_no)
                                                            ({{ $subApp->filing_no }})
                                                        @endif
                                                    </option>
                                                @endforeach
                                            </select>
                                            <small class="form-text text-muted">Select the country sub-application for this
                                                transaction (PT Manager & System Admin only)</small>
                                            @error('country_detail_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                @else
                                    <!-- Display read-only info for non-PT Managers/System Admins -->
                                    @if ($transaction->target_id)
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Client (Assigned by PT Manager/System
                                                    Admin)</label>
                                                @php
                                                    $assignedClient = DB::table('pt_clients')
                                                        ->where('id', $transaction->target_id)
                                                        ->first();
                                                @endphp
                                                <input type="text" class="form-control bg-light"
                                                    value="{{ $assignedClient->client_name ?? 'N/A' }}" readonly>
                                                <small class="form-text text-muted">Only PT Manager and System Admin can
                                                    modify client assignment</small>
                                            </div>
                                            @if ($transaction->country_detail_id)
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Sub-Application (Assigned by PT
                                                        Manager/System Admin)</label>
                                                    @php
                                                        $assignedSubApp = DB::table('pt_country_details_tkts as cdt')
                                                            ->join('pt_countries as c', 'c.id', '=', 'cdt.country_id')
                                                            ->where('cdt.id', $transaction->country_detail_id)
                                                            ->select('c.name as country_name', 'cdt.filing_no')
                                                            ->first();
                                                    @endphp
                                                    <input type="text" class="form-control bg-light"
                                                        value="{{ $assignedSubApp->country_name ?? 'N/A' }}@if ($assignedSubApp->filing_no) ({{ $assignedSubApp->filing_no }}) @endif"
                                                        readonly>
                                                    <small class="form-text text-muted">Only PT Manager and System Admin
                                                        can modify sub-application assignment</small>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                    <!-- Hidden fields to preserve existing values -->
                                    <input type="hidden" name="target_type"
                                        value="{{ $transaction->target_type ?? 'clients' }}">
                                    <input type="hidden" name="target_id" value="{{ $transaction->target_id ?? '' }}">
                                    <input type="hidden" name="country_detail_id"
                                        value="{{ $transaction->country_detail_id ?? '' }}">
                                @endif

                                <div class="row">
                                    <!-- AIPT Reference (Readonly) -->
                                    <div class="col-md-6 mb-3">
                                        <label for="aipt_ref_display" class="form-label">{{ __('AIPT Reference') }}</label>
                                        <input type="text" id="aipt_ref_display" class="form-control bg-light"
                                            value="{{ $transaction->aipt_ref ?: 'N/A' }}" readonly>
                                        <input type="hidden" name="aipt_ref" id="aipt_ref"
                                            value="{{ $transaction->aipt_ref ?: '' }}">
                                        <small class="form-text text-muted">{{ __('This reference is inherited from the patent application') }}</small>
                                    </div>

                                    <!-- Country (Auto-filled from sub-application) -->
                                    <div class="col-md-6 mb-3">
                                        <label for="country" class="form-label">{{ __('Country') }}</label>
                                        <input type="text" name="country" id="country"
                                            class="form-control @error('country') is-invalid @enderror"
                                            value="{{ old('country', $transaction->country) }}" readonly>
                                        <small class="form-text text-muted">{{ __('Auto-filled from sub-application selection') }}</small>
                                        @error('country')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- Amount -->
                                    <div class="col-md-4 mb-3">
                                        <label for="amount" class="form-label">{{ __('Amount') }} <span
                                                class="text-danger">*</span></label>
                                        <input type="number" name="amount" id="amount" step="0.01"
                                            min="0" class="form-control @error('amount') is-invalid @enderror"
                                            value="{{ old('amount', $transaction->amount) }}" required>
                                        @error('amount')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Currency -->
                                    <div class="col-md-4 mb-3">
                                        <label for="currency" class="form-label">{{ __('Currency') }} <span
                                                class="text-danger">*</span></label>
                                        <select name="currency" id="currency"
                                            class="form-select select2 @error('currency') is-invalid @enderror" required>
                                            <option value="" selected>{{ __('Loading currencies...') }}</option>
                                        </select>
                                        @error('currency')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Exchange Rate -->
                                    <div class="col-md-4 mb-3">
                                        <label for="exchange_rate" class="form-label">{{ __('Exchange Rate') }}</label>
                                        <input type="number" name="exchange_rate" id="exchange_rate" step="0.00000001"
                                            min="0"
                                            class="form-control @error('exchange_rate') is-invalid @enderror"
                                            value="{{ old('exchange_rate', $transaction->exchange_rate ?? '1.00000000') }}"
                                            readonly required>
                                        <small class="form-text text-muted">Rate to convert to USD (auto-updated when
                                            currency changes)</small>
                                        <div id="rate-info" class="text-muted small mt-1"></div>
                                        @error('exchange_rate')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- Amount (USD) - Display only -->
                                    <div class="col-md-4 mb-3">
                                        <label for="amount_usd_display" class="form-label">{{ __('Amount (USD)') }}</label>
                                        <input type="text" id="amount_usd_display" class="form-control bg-light"
                                            value="{{ number_format($transaction->amount_usd ?? 0, 2) }}" readonly>
                                        <small class="form-text text-muted">{{ __('Calculated automatically') }}</small>
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- Transaction Date -->
                                    <div class="col-md-4 mb-3">
                                        <label for="transaction_date" class="form-label">{{ __('Transaction Date') }}</label>
                                        <input type="date" name="transaction_date" id="transaction_date"
                                            class="form-control @error('transaction_date') is-invalid @enderror"
                                            value="{{ old('transaction_date', $transaction->transaction_date?->format('Y-m-d')) }}">
                                        @error('transaction_date')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Deadline -->
                                    <div class="col-md-4 mb-3">
                                        <label for="deadline" class="form-label">{{ __('Deadline') }}</label>
                                        <input type="date" name="deadline" id="deadline"
                                            class="form-control @error('deadline') is-invalid @enderror"
                                            value="{{ old('deadline', $transaction->deadline?->format('Y-m-d')) }}">
                                        @error('deadline')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- Status -->
                                    <div class="col-md-4 mb-3">
                                        <label for="status" class="form-label">{{ __('Status') }} <span
                                                class="text-danger">*</span></label>
                                        <select name="status" id="status"
                                            class="form-select @error('status') is-invalid @enderror" required>
                                            <option value="pending"
                                                {{ old('status', $transaction->status) == 'pending' ? 'selected' : '' }}>
                                                {{ __('Pending') }}</option>
                                            <option value="approved"
                                                {{ old('status', $transaction->status) == 'approved' ? 'selected' : '' }}>
                                                {{ __('Approved') }}</option>
                                            <option value="rejected"
                                                {{ old('status', $transaction->status) == 'rejected' ? 'selected' : '' }}>
                                                {{ __('Rejected') }}</option>
                                            <option value="paid"
                                                {{ old('status', $transaction->status) == 'paid' ? 'selected' : '' }}>{{ __('Paid') }}
                                            </option>
                                            <option value="cancelled"
                                                {{ old('status', $transaction->status) == 'cancelled' ? 'selected' : '' }}>
                                                {{ __('Cancelled') }}</option>
                                        </select>
                                        @error('status')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Bill Status -->
                                    <div class="col-md-4 mb-3">
                                        <label for="bill_status" class="form-label">{{ __('Bill Status') }} <span
                                                class="text-danger">*</span></label>
                                        <select name="bill_status" id="bill_status"
                                            class="form-select @error('bill_status') is-invalid @enderror" required>
                                            <option value="not_billed"
                                                {{ old('bill_status', $transaction->bill_status) == 'not_billed' ? 'selected' : '' }}>
                                                {{ __('Not Billed') }}</option>
                                            <option value="billed"
                                                {{ old('bill_status', $transaction->bill_status) == 'billed' ? 'selected' : '' }}>
                                                {{ __('Billed') }}</option>
                                            <option value="partial_paid"
                                                {{ old('bill_status', $transaction->bill_status) == 'partial_paid' ? 'selected' : '' }}>
                                                {{ __('Partial Paid') }}</option>
                                            <option value="paid"
                                                {{ old('bill_status', $transaction->bill_status) == 'paid' ? 'selected' : '' }}>
                                                {{ __('Paid') }}</option>
                                        </select>
                                        @error('bill_status')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Payment Method -->
                                    <div class="col-md-4 mb-3">
                                        <label for="payment_method" class="form-label">{{ __('Payment Method') }}</label>
                                        <select name="payment_method" id="payment_method"
                                            class="form-select @error('payment_method') is-invalid @enderror">
                                            <option value="">-- Select Payment Method --</option>
                                            <option value="bank_transfer"
                                                {{ old('payment_method', $transaction->payment_method) == 'bank_transfer' ? 'selected' : '' }}>
                                                {{ __('Bank Transfer') }}</option>
                                            <option value="credit_card"
                                                {{ old('payment_method', $transaction->payment_method) == 'credit_card' ? 'selected' : '' }}>
                                                {{ __('Credit Card') }}</option>
                                            <option value="cash"
                                                {{ old('payment_method', $transaction->payment_method) == 'cash' ? 'selected' : '' }}>
                                                {{ __('Cash') }}</option>
                                            <option value="check"
                                                {{ old('payment_method', $transaction->payment_method) == 'check' ? 'selected' : '' }}>
                                                {{ __('Check') }}</option>
                                            <option value="other"
                                                {{ old('payment_method', $transaction->payment_method) == 'other' ? 'selected' : '' }}>
                                                {{ __('Other') }}</option>
                                        </select>
                                        @error('payment_method')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- Transaction Reference -->
                                    <div class="col-md-6 mb-3">
                                        <label for="transaction_reference" class="form-label">{{ __('Transaction Reference') }}</label>
                                        <input type="text" name="transaction_reference" id="transaction_reference"
                                            class="form-control @error('transaction_reference') is-invalid @enderror"
                                            value="{{ old('transaction_reference', $transaction->transaction_reference) }}"
                                            placeholder="Bank reference, receipt number, etc.">
                                        @error('transaction_reference')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Invoice Number -->
                                    <div class="col-md-6 mb-3">
                                        <label for="invoice_no" class="form-label">{{ __('Invoice Number') }}</label>
                                        <input type="text" name="invoice_no" id="invoice_no"
                                            class="form-control @error('invoice_no') is-invalid @enderror"
                                            value="{{ old('invoice_no', $transaction->invoice_no) }}"
                                            placeholder="{{ __('Invoice number if available') }}">
                                        @error('invoice_no')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

 <div class="col-md-6 mb-3">
                                        <label for="pto_invoice_no" class="form-label">{{ __('PTO Invoice number ') }}</label>
                                        <input type="text" name="pto_invoice_no" id="pto_invoice_no"
                                            class="form-control @error('pto_invoice_no') is-invalid @enderror"
                                            value="{{ old('pto_invoice_no', $transaction->pto_invoice_no) }}"
                                            placeholder="{{ __('PTO Invoice number if available') }}">
                                        @error('pto_invoice_no')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                </div>

                                <!-- Description -->
                                <div class="mb-3">
                                    <label for="description" class="form-label">{{ __('Description') }}</label>
                                    <textarea name="description" id="description" rows="4"
                                        class="form-control @error('description') is-invalid @enderror"
                                        placeholder="{{ __('Additional details about this transaction') }}">{{ old('description', $transaction->description) }}</textarea>
                                    @error('description')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <!-- Transaction Comments Section -->
                                <div class="mb-4">
                                    <h5 class="mt-5 mb-3 border-bottom pb-2">
                                        <i class="fas fa-comments me-2"></i>{{ __('Transaction Comments') }}
                                    </h5>

                                    @if (isset($transactionComments) && $transactionComments->count() > 0)
                                        <div class="mb-4">
                                            <h6 class="mb-3 text-primary">🔒 Private Comments</h6>
                                            <div class="table-responsive">
                                                <table class="table table-striped align-middle">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>{{ __('Type') }}</th>
                                                            <th>{{ __('Comment') }}</th>
                                                            <th>{{ __('Attachment') }}</th>
                                                            <th>{{ __('Added By') }}</th>
                                                            <th>{{ __('Added At') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($transactionComments as $comment)
                                                            <tr>
                                                                <td>{{ ucfirst($comment->status) }}</td>
                                                                <td>{{ $comment->comment }}</td>
                                                                <td>
                                                                    @if ($comment->file_path)
                                                                        <a class="btn btn-sm btn-outline-primary mb-1"
                                                                            href="{{ asset('/files/' . $comment->file_path) }}"
                                                                            target="_blank">
                                                                            <i class="fas fa-eye"></i> {{ __('View') }}
                                                                        </a><br>
                                                                        <a class="btn btn-sm btn-outline-secondary"
                                                                            href="{{ asset('/files/' . $comment->file_path) }}"
                                                                            download>
                                                                            <i class="fas fa-download"></i> {{ __('Download') }}
                                                                        </a>
                                                                    @else
                                                                        <span class="text-muted fst-italic">{{ __('No attachment') }}</span>
                                                                    @endif
                                                                </td>
                                                                <td>{{ $comment->username }}</td>
                                                                <td>{{ $comment->created_at->format('Y-m-d H:i') }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @endif

                                    @if (isset($publictransactionComments) && $publictransactionComments->count() > 0)
                                        <div class="mb-4">
                                            <h6 class="mb-3 text-info">🌐 Public Comments</h6>
                                            <div class="table-responsive">
                                                <table class="table table-striped align-middle">
                                                    <thead class="table-light">
                                                        <tr>
                                                            <th>{{ __('Type') }}</th>
                                                            <th>{{ __('Comment') }}</th>
                                                            <th>{{ __('Attachment') }}</th>
                                                            <th>{{ __('Added By') }}</th>
                                                            <th>{{ __('Added At') }}</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($publictransactionComments as $comment)
                                                            <tr>
                                                                <td>{{ ucfirst($comment->status) }}</td>
                                                                <td>{{ $comment->comment }}</td>
                                                                <td>
                                                                    @if ($comment->file_path)
                                                                        <a class="btn btn-sm btn-outline-primary mb-1"
                                                                            href="{{ asset('/files/' . $comment->file_path) }}"
                                                                            target="_blank">
                                                                            <i class="fas fa-eye"></i> {{ __('View') }}
                                                                        </a><br>
                                                                        <a class="btn btn-sm btn-outline-secondary"
                                                                            href="{{ asset('/files/' . $comment->file_path) }}"
                                                                            download>
                                                                            <i class="fas fa-download"></i> {{ __('Download') }}
                                                                        </a>
                                                                    @else
                                                                        <span class="text-muted fst-italic">{{ __('No attachment') }}</span>
                                                                    @endif
                                                                </td>
                                                                <td>{{ $comment->username }}</td>
                                                                <td>{{ $comment->created_at->format('Y-m-d H:i') }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    @else
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle me-2"></i>No public comments yet.
                                        </div>
                                    @endif
                                </div>

                                <!-- Submit Buttons -->
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('patent.transactions.index', $patent->id) }}"
                                        class="btn btn-secondary">
                                        {{ __('Cancel') }}
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="final-submit">
                                        <i class="fas fa-save"></i> {{ __('Update Transaction') }}
                                    </button>
                                </div>
                        </form>
                    </div>

      @php
                                $user = auth()->user();
                                $canAccess =
                                    auth()->check() &&
                                    ($user->hasRole('PT Manager') ||
                                        $user->hasRole('PT Manger') ||
                                        $user->hasRole('system_admin') ||
                                        $user->hasRole('System Admin') ||
                                        $user->hasRole('SuperAdmin') ||
                                        $user->role_id == 1 ||
                                        ($user->role && $user->role->id == 1));
                            @endphp
                            @if ($canAccess)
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
                            foreach($new as $key => $value) {
                                if(in_array($key, $exclude)) continue;
                                if(!array_key_exists($key, $old) || $old[$key] != $value) {
                                    $changes[$key] = [
                                        'from' => $old[$key] ?? 'empty',
                                        'to' => $value ?? 'empty'
                                    ];
                                }
                            }
                        @endphp
                        <tr>
                            <td>{{ $audit->id }}</td>
                            <td>{{ optional(DB::table('users')->find($audit->changed_by))->name ?? 'System/Guest' }}</td>
                            <td>{{ ucfirst($audit->action) }}</td>
                            <td>
                                @if(count($changes))
                                    <ul class="mb-0">
                                        @foreach($changes as $field => $val)
                                            <li>
                                                <strong>{{ ucwords(str_replace('_', ' ', $field)) }}:</strong> 
                                                From "{{ $val['from'] }}" To "{{ $val['to'] }}"
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="text-muted">{{ __('No changes') }}</span>
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($audit->created_at)->format('Y-m-d H:i:s') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">{{ __('No audits found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        /* =========================
       Global Variables
    ========================= */
        let rates = {};

        const currentCurrency = '{{ old('currency', $transaction->currency ?? 'USD') }}';
        const currentExchangeRate = parseFloat('{{ old('exchange_rate', $transaction->exchange_rate ?? 1) }}') || 1;

        /* =========================
           Fetch Currencies
        ========================= */
        async function fetchCurrencies() {
            try {
                const res = await fetch('{{ route('patent.transactions.currencies') }}');
                const contentType = res.headers.get('content-type');

                if (!res.ok || !contentType || !contentType.includes('application/json')) {
                    const raw = await res.text();
                    console.error('Invalid response:', raw);
                    alert('Failed to load currencies');
                    return;
                }

                const data = await res.json();
                rates = data.rates || {};

                const currencySelect = document.getElementById('currency');
                currencySelect.innerHTML = '<option value="">Select currency</option>';

                const currencyNames = {
                    'USD': 'US Dollar',
                    'EUR': 'Euro',
                    'GBP': 'British Pound',
                    'EGP': 'Egyptian Pound',
                    'AED': 'UAE Dirham',
                    'SAR': 'Saudi Riyal',
                    'KWD': 'Kuwaiti Dinar',
                    'QAR': 'Qatari Riyal',
                    'BHD': 'Bahraini Dinar',
                    'OMR': 'Omani Rial',
                    'JOD': 'Jordanian Dinar',
                    'LBP': 'Lebanese Pound',
                    'JPY': 'Japanese Yen',
                    'CNY': 'Chinese Yuan',
                    'INR': 'Indian Rupee',
                    'CAD': 'Canadian Dollar',
                    'AUD': 'Australian Dollar',
                    'CHF': 'Swiss Franc',
                    'SEK': 'Swedish Krona',
                    'NOK': 'Norwegian Krone',
                    'DKK': 'Danish Krone',
                    'PLN': 'Polish Zloty',
                    'CZK': 'Czech Koruna',
                    'HUF': 'Hungarian Forint',
                    'RUB': 'Russian Ruble',
                    'TRY': 'Turkish Lira',
                    'ZAR': 'South African Rand',
                    'BRL': 'Brazilian Real',
                    'MXN': 'Mexican Peso',
                    'KRW': 'South Korean Won',
                    'SGD': 'Singapore Dollar',
                    'HKD': 'Hong Kong Dollar',
                    'NZD': 'New Zealand Dollar',
                    'THB': 'Thai Baht',
                    'MYR': 'Malaysian Ringgit',
                    'IDR': 'Indonesian Rupiah',
                    'PHP': 'Philippine Peso',
                    'VND': 'Vietnamese Dong'
                };

                for (const [code, rate] of Object.entries(rates)) {
                    const option = document.createElement('option');
                    option.value = code;
                    option.setAttribute('data-rate', rate);
                    const name = currencyNames[code] || code;
                    option.textContent = `${code} - ${name} (Rate: ${rate.toFixed(4)})`;
                    currencySelect.appendChild(option);
                }

                if (currentCurrency && rates[currentCurrency]) {
                    currencySelect.value = currentCurrency;

                    if (!currentExchangeRate || currentExchangeRate === 1) {
                        updateExchangeRate();
                    } else {
                        document.getElementById('exchange_rate').value = currentExchangeRate.toFixed(8);
                        convertToUSD();
                    }
                } else if (rates['USD']) {
                    currencySelect.value = 'USD';
                    updateExchangeRate();
                }

                $('#currency').select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Select currency',
                    width: '100%'
                });

                $('#currency').on('change', updateExchangeRate);

            } catch (error) {
                console.error(error);
                alert('Failed to fetch currencies');
            }
        }

        /* =========================
           Exchange Rate
        ========================= */
        function updateExchangeRate() {
            const currencySelect = document.getElementById('currency');
            const selectedOption = currencySelect.selectedOptions[0];
            const exchangeRateField = document.getElementById('exchange_rate');
            const rateInfo = document.getElementById('rate-info');

            if (!selectedOption) return;

            const currency = selectedOption.value;

            if (currency === 'USD') {
                exchangeRateField.value = '1.00000000';
                if (rateInfo) rateInfo.textContent = 'USD is base currency';
                convertToUSD();
                return;
            }

            const apiRate = parseFloat(selectedOption.getAttribute('data-rate')) || 1;
            const rate = 1 / apiRate;

            exchangeRateField.value = rate.toFixed(8);
            if (rateInfo) {
                rateInfo.textContent = `1 ${currency} = ${rate.toFixed(4)} USD`;
            }

            convertToUSD();
        }

        /* =========================
           Amount Conversion
        ========================= */
        function convertToUSD() {
            const amount = parseFloat(document.getElementById('amount').value) || 0;
            const rate = parseFloat(document.getElementById('exchange_rate').value) || 1;
            const usd = amount * rate;

            const usdDisplay = document.getElementById('amount_usd_display');
            if (usdDisplay) {
                usdDisplay.value = usd.toFixed(2);
            }
        }

        /* =========================
           Country Auto Fill
        ========================= */
        function updateCountryFromSubApplication() {
            const countryDetailSelect = document.getElementById('country_detail_id');
            const countryInput = document.getElementById('country');

            if (!countryDetailSelect || !countryInput) return;

            const selectedOption = countryDetailSelect.options[countryDetailSelect.selectedIndex];
            countryInput.value = selectedOption ? (selectedOption.getAttribute('data-country') || '') : '';
        }

        /* =========================
           DOM Ready
        ========================= */
        document.addEventListener('DOMContentLoaded', function() {

            /* ---- Select2 Fields (FIXED) ---- */
            let select2Fields = [
                '#transaction_type_id',
                '#status',
                '#bill_status',
                '#payment_method'
            ];

            if (document.getElementById('target_id')) {
                select2Fields.push('#target_id');
            }

            if (document.getElementById('country_detail_id')) {
                select2Fields.push('#country_detail_id');
            }

            $(select2Fields.join(',')).select2({
                theme: 'bootstrap-5',
                placeholder: 'Select an option',
                allowClear: true,
                width: '100%'
            });

            /* ---- Country Auto Update ---- */
            if (document.getElementById('country_detail_id')) {
                updateCountryFromSubApplication();
                $('#country_detail_id').on('change', updateCountryFromSubApplication);
            }

            /* ---- Currency ---- */
            fetchCurrencies();

            /* ---- Live Calculations ---- */
            document.getElementById('amount')?.addEventListener('input', convertToUSD);
            document.getElementById('exchange_rate')?.addEventListener('input', convertToUSD);

            /* ---- Form Validation ---- */
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    if (!$('#currency').val()) {
                        e.preventDefault();
                        alert('Please select a currency');
                    }
                });
            }
        });

        /* =========================
           Approval / Rejection
        ========================= */
        function handleDecision(type) {
            document.getElementById('decision').value = type;

            document.getElementById('approval-note-wrapper')?.classList.add('d-none');
            document.getElementById('rejection-reason-wrapper')?.classList.add('d-none');

            if (type === 'approve') {
                document.getElementById('approval-note-wrapper')?.classList.remove('d-none');
            } else {
                document.getElementById('rejection-reason-wrapper')?.classList.remove('d-none');
            }

            document.getElementById('final-submit')?.classList.remove('d-none');
        }
    </script>
@endpush
