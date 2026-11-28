<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Edit Transaction Approval</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  @include('layouts.headerscript')
  <style>
      /* Styling for the approval badges */
      .badge-done {
          background-color: green;
          color: #fff;
          font-weight: bold;
          padding: 5px 10px;
          border-radius: 3px;
          margin-right: 5px;
      }
      .badge-not-approved {
          background-color: red;
          color: #fff;
          font-weight: bold;
          padding: 5px 10px;
          border-radius: 3px;
          margin-right: 5px;
      }
      .approval-arrow {
          margin: 0 5px;
          color: #888;
      }
 
  .approval-sequence .badge {
    font-size: 0.95rem;
    border-radius: 20px;
  }
  .approval-sequence .text-muted {
    font-size: 0.8rem;
    white-space: nowrap;
  }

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
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
  }

  .step-badge .badge:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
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
    0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.7); }
    70% { box-shadow: 0 0 0 10px rgba(255, 193, 7, 0); }
    100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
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
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">
  <!-- Navbar -->
  @include('layouts.navbar')
  <!-- Sidebar -->
  @include(\App\Helpers\SidebarHelper::getSidebar())

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
          <h1 class="m-0">Edit Transaction Approval TradeMark</h1>
      </div>
    </div>

    <!-- Main Content -->
    <section class="content">

    


    <div class="container">
    <h2>Edit Transaction</h2>

    @php
        $canEdit = auth()->user()->canTransaction('transaction-edit');
        $canApprove = auth()->user()->canTransaction('transaction-approve');
    @endphp

    @if(session('success') || session('error'))
        <script>
            @if(session('success'))
                alert('{{ session('success') }}');
            @endif
            
            @if(session('error'))
                alert('{{ session('error') }}');
            @endif
        </script>
    @endif

    <!-- Current Values Summary -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-info-circle"></i> Current Transaction Values</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <strong>Currency:</strong> {{ $transaction->currency_code ?? $transaction->currency ?? 'Not set' }}
                </div>
                <div class="col-md-3">
                    <strong>Value:</strong> {{ number_format($transaction->value, 8) }}
                </div>
                <div class="col-md-3">
                    <strong>Exchange Rate:</strong> {{ $transaction->exchangeRate }}
                </div>
                <div class="col-md-3">
                    <strong>Value (USD):</strong> {{ number_format($transaction->value_usd, 8) }}
                </div>
            </div>
        </div>
    </div>

    <form action="{{ route('acc-transactions.update', $transaction->id) }}" enctype="multipart/form-data" method="POST">
        @csrf
        @method('PUT')

           <!-- Enhanced Approval Sequence -->
<div class="card mb-4">
  <div class="card-header bg-primary text-white">
    <h5 class="mb-0"><i class="fas fa-route"></i> Approval Workflow Sequence</h5>
  </div>
  <div class="card-body">
    <div class="approval-workflow">
      @forelse($transaction->approval_sequence ?? [] as $index => $step)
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

        {{-- Debug information --}}
        @if(config('app.debug'))
        <div class="debug-info" style="font-size: 0.7rem; color: #666; margin-bottom: 5px;">
          Debug: Index={{ $index }}, Status={{ $status }}, IsDone={{ $isDone ? 'true' : 'false' }}, IsCurrent={{ $isCurrent ? 'true' : 'false' }}, ApprovalIndex={{ $transaction->approval_index }}
        </div>
        @endif

        <div class="workflow-step {{ $isCurrent ? 'current-step' : '' }} {{ $isDone ? 'completed-step' : '' }}">
          <div class="step-content">
            <div class="step-badge">
              <span class="badge {{ $badgeClass }} px-3 py-2" title="Step {{ $index + 1 }}">
                {{ $icon }} Step {{ $index + 1 }}: {{ $step['name'] }}
              </span>
            </div>
            <div class="step-status">
              <small class="text-muted">{{ $statusText }}</small>
              @if($isCurrent)
                <br><small class="text-warning fw-bold">← Any of these roles can approve</small>
              @endif
            </div>
          </div>
          
          @if(!$loop->last)
            <div class="workflow-arrow">
              <i class="fas fa-arrow-right text-muted"></i>
            </div>
          @endif
        </div>
      @empty
        <div class="alert alert-warning mb-0">
          <i class="fas fa-exclamation-triangle"></i>
          No approval steps are defined. The transaction type may have no roles configured, or role_ranks were not saved. Please edit the <a href="{{ route('actions-type-transactions.index') }}">Action Type</a> to add approval steps, or contact support.
        </div>
      @endforelse
    </div>
    
    <!-- Progress Summary -->
    <div class="mt-3">
      @php
        $approvalSeq = $transaction->approval_sequence ?? [];
        $totalSteps = count($approvalSeq);
        $completedSteps = collect($approvalSeq)->where('status', 'T')->count();
        $progressPercentage = $totalSteps > 0 ? ($completedSteps / $totalSteps) * 100 : 0;
        $hasSteps = $totalSteps > 0;
      @endphp
      
      <div class="progress mb-2" style="height: 8px;">
        <div class="progress-bar bg-success" role="progressbar" 
             style="width: {{ $progressPercentage }}%" 
             aria-valuenow="{{ $progressPercentage }}" 
             aria-valuemin="0" 
             aria-valuemax="100">
        </div>
      </div>
      
      <div class="d-flex justify-content-between">
        <small class="text-muted">
          <strong>{{ $completedSteps }}</strong> of <strong>{{ $totalSteps }}</strong> steps completed
        </small>
        <small class="text-muted">
          {{ number_format($progressPercentage, 1) }}% Complete
        </small>
      </div>
    </div>
  </div>
</div>

@php  
    $badgeClass = match(strtolower($transaction->status)) {
        'created'   => 'primary',
        'approve'  => 'success',
        'rejecte'  => 'danger',
        'pending'   => 'warning',
        default     => 'secondary',
    };
@endphp
<div class="mb-3">
  <div class="card text-white bg-{{ $badgeClass }}">
    <div class="card-body text-center">
      <strong>Current Status:</strong><br>
      <h4 class="m-0">{{ $transaction->status }}</h4>
    </div>
  </div>
</div>




<div class="mb-3 text-end">
    <a href="/acc-transactions/related-to-transactions/{{ $transaction->type }}/{{ $transaction->id_type }}"
       target="_blank"
       class="btn btn-warning btn-sm">
        Access to details of Request (if existed)
    </a>
</div>

<input type="hidden" name="role_ranks" value='@json($transaction->role_ranks)' @if(!$canEdit) readonly @endif>

@php
  $approvalSeqForDone = $transaction->approval_sequence ?? [];
  $allDone = count($approvalSeqForDone) > 0 && collect($approvalSeqForDone)->every(fn($step) => ($step['status'] ?? '') === 'T');
  $currentStepRoleIds = $transaction->approval_current_step_role_ids ?? [];
  $canApproveThisStep = $canApprove && (empty($currentStepRoleIds) || in_array(auth()->user()->role_id, $currentStepRoleIds));
@endphp

@if(!$allDone)
  @if($canApproveThisStep)
  <input type="hidden" name="decision" id="decision" value="">

  <div class="mb-3 d-flex gap-2">
  <button type="button" class="btn btn-success" onclick="handleDecision('approve')">✅ Approve</button>
  <button type="button" class="btn btn-danger" onclick="handleDecision('reject')">❌ Reject</button>
  </div>

  <div id="approval-note-wrapper" class="mb-3 d-none">
  <label for="approval_note" class="form-label">Approval Note</label>
  <textarea name="approval_note" id="approval_note" class="form-control" rows="3"></textarea>
  </div>

  <div id="rejection-reason-wrapper" class="mb-3 d-none">
  <label for="rejection_reason" class="form-label">Rejection Reason</label>
  <textarea name="rejection_reason" id="rejection_reason" class="form-control" rows="3"></textarea>
  </div>

  <script>
  function handleDecision(type) {
    document.getElementById('decision').value = type;

    document.getElementById('approval-note-wrapper').classList.add('d-none');
    document.getElementById('rejection-reason-wrapper').classList.add('d-none');

    if (type === 'approve') {
      document.getElementById('approval-note-wrapper').classList.remove('d-none');
    } else if (type === 'reject') {
      document.getElementById('rejection-reason-wrapper').classList.remove('d-none');
    }

    // Reveal the submit button
    document.getElementById('final-submit').classList.remove('d-none');
  }
  </script>
  @else
  <div class="text-muted mt-4">
    <i class="fas fa-hourglass-half"></i> Waiting for approval from the next role in the workflow.
  </div>
  @endif
@else
  <div class="text-muted mt-4">
    ✅ All approval steps completed.
  </div>
@endif


        <div class="mb-3">
        <label>Transaction Type</label>
        @php
            // Fetch all action type transactions where department is Trademarks (department_id = 2)
            $allTrademarkActionTypes = \App\Models\ActionsTypeTransaction::where('department_id', 2)->get();
        @endphp
        <select name="transaction_type" class="form-control" required @if(!$canEdit || auth()->user()->department_id == 9) disabled @endif>
            @foreach($allTrademarkActionTypes as $type)
            <option value="{{ $type->id }}" {{ $type->id == $transaction->type_transactions_id ? 'selected' : '' }}>
                {{ $type->name }}
            </option>
            @endforeach
        </select>
        @if(!$canEdit || auth()->user()->department_id == 9)
        <input type="hidden" name="transaction_type" value="{{ $transaction->type_transactions_id }}">
        <input type="hidden" name="currency_code" value="{{ $transaction->currency_code ?? $transaction->currency }}">
        @endif
        </div>

        <div class="mb-3">
            <label>AIPT Reference No</label>
            @php
               // First try to get aiptref from the transaction itself, then fallback to related table
               $aiptref = $transaction->aiptref ?? '';
               
               // If not found in transaction, try to get from related table
               if (empty($aiptref) && !empty($transaction->type) && !empty($transaction->id_type)) {
                   try {
                       $related = DB::table($transaction->type)->where('id', $transaction->id_type)->first();
                       if ($related && isset($related->aiptref)) {
                           $aiptref = $related->aiptref;
                       }
                   } catch (Exception $e) {
                       // Log the error for debugging
                       \Log::error('Error fetching related record: ' . $e->getMessage(), [
                           'type' => $transaction->type,
                           'id_type' => $transaction->id_type
                       ]);
                   }
               }
            @endphp
            <input type="text" name="aiptrefno" value="{{ $aiptref }}" class="form-control" @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
        </div>

        <div class="mb-3">
            <label>Client ref</label>
            <input type="text" name="clientref" value="{{ $transaction->clientref }}" class="form-control" required @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
        </div>

        <div class="mb-3">
            <label>Country</label>
            <input type="text" name="country" value="{{ $transaction->country }}" class="form-control" @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
        </div>

      <div class="mb-3">
          <label>Procedure</label>
          <input type="text" name="procedure" value="{{ $transaction->procedure ? $transaction->procedure : 'no procedure' }}" class="form-control" @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
      </div>
    <?php  //dd($transaction->deadline);  ?>
<div class="mb-3">
    <label>Transaction Date</label>
    <input type="date"
           name="transaction_date"
           class="form-control"
           value="{{ old('transaction_date', $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('Y-m-d') : '') }}"
           required
           @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
</div>

<div class="mb-3">
    <label>Payment Status</label>
    <input type="text"
           class="form-control
           @if($transaction->is_paid == 'Paid') text-success
           @elseif($transaction->is_paid == 'Partial') text-warning
           @else text-danger
           @endif"
           value="{{ $transaction->is_paid ?? 'N/A' }}"
           readonly>
</div>


        <div class="mb-3">
            <label>Deadline</label>
            <input type="date" name="deadline" value="{{ $transaction->deadline ? \Carbon\Carbon::parse($transaction->deadline)->format('Y-m-d') : '' }}" class="form-control" @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
        </div>

        <div class="mb-3">
    <label for="department_id">Department</label>
    <select name="department_id"
            id="department_id"
                  class="form-control"
                  @if(!$canEdit || ($transaction->department_id !== null && !($canEdit && $transaction->department && strtolower($transaction->department->department_name) == 'litigation'))) readonly disabled @endif
                  required>
            
              @foreach($departments as $department)
                  <option value="{{ $department->id }}"
                      {{ $department->id == $transaction->department_id ? 'selected' : '' }}>
                      {{ $department->department_name }}
                  </option>
              @endforeach
          </select>
      </div>


          <div class="mb-3">
        <label>Bill Deadline</label>
        <input 
            type="date" 
            name="bill_deadline" 
            value="{{ $transaction->bill_deadline ? \Carbon\Carbon::parse($transaction->bill_deadline)->format('Y-m-d') : '' }}" 
            class="form-control"
              >
          </div>

        <div class="mb-3">
        <label>belong to</label>
        <input type="text" name="type" value="@if(str_contains($Type, '_')){{ substr($Type, strpos($Type, '_') + 1) }}@else{{ $Type }}@endif" class="form-control" required @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
        <br>
        <?php
               $related = DB::table($transaction->related_table)->where('id', (int) $transaction->related_id)->first();

              $relatedclinte = DB::table($transaction->type)->where('id', (int) $related->client_id)->first();
            //  dd($related);
              if ($relatedclinte) {
              $values = array_values((array) $relatedclinte); // Cast stdClass to array
              $secondColumn = $values[1] ?? null; // Get second column (by order)

              $id_type = $secondColumn;
              } else { 
              $id_type = null;
              }
        ?>
         <input type="text" name="id_type" value = {{$id_type}} @if(is_null($id_type)) echo hidden  @endif class="form-control" required @if(!$canEdit || auth()->user()->department_id == 9) readonly @endif>
        </div>


   
      <div class="mb-3">
      <label>Invoice No @if(auth()->user()->department_id != 9)<i class="fas fa-lock text-muted" title="Only accounting can edit"></i>@endif</label>
      <input type="text" name="Invoice" value="{{ $transaction->InvoiceNo }}" class="form-control" @if(auth()->user()->department_id != 9) readonly style="background-color: #e9ecef;" @endif>
      </div>

      <div class="mb-3">
      <label>Has Bills @if(auth()->user()->department_id != 9)<i class="fas fa-lock text-muted" title="Only accounting can edit"></i>@endif</label>
      <select name="has_bills" class="form-control" @if(auth()->user()->department_id != 9) disabled style="background-color: #e9ecef;" @endif>
      <option value="0" {{ old('has_bills', $transaction->has_bills ?? false) == false ? 'selected' : '' }}>No</option>
      <option value="1" {{ old('has_bills', $transaction->has_bills ?? false) == true ? 'selected' : '' }}>Yes</option>
      </select>
      @if(auth()->user()->department_id != 9)
      {{-- Hidden input to preserve the value when select is disabled --}}
      <input type="hidden" name="has_bills" value="{{ $transaction->has_bills ? '1' : '0' }}">
      @endif
      </div>

      {{-- Accounting Memo - Only visible to Accounting Department (department_id == 9) --}}
      @if(auth()->user()->department_id == 9)
      <div class="mb-3">
          <label for="accounting_memo" class="form-label">
              <i class="fas fa-sticky-note text-warning"></i> Accounting Memo
              <small class="text-muted">(Only visible to Accounting)</small>
          </label>
          <textarea name="accounting_memo" id="accounting_memo" class="form-control" rows="3" 
                    placeholder="Add internal accounting notes here...">{{ $transaction->accounting_memo }}</textarea>
      </div>
      @endif

       
        <div class="mb-3">
            <label for="currency">Currency</label>
            <select name="currency_code" id="currency" class="form-control select2" required onchange="handleCurrencyChange()" @if(!$canEdit || auth()->user()->department_id == 9) disabled @endif>
                <option value="" readonly selected>Loading currencies...</option>
            </select>
            @if($transaction->currency_code || $transaction->currency)
            <small class="text-info">
                <i class="fas fa-info-circle"></i> Current: <strong>{{ $transaction->currency_code ?? $transaction->currency }}</strong>
            </small>
            @endif
        </div>

        <div class="mb-3">
            <label>Value</label>
            <input type="number" step="0.00000001" name="value" value="{{ $transaction->value }}" id="value" class="form-control" oninput="convertToUSD()" required>
        </div>

        <div class="mb-3">
            <label>Exchange Rate</label>
            <input type="number" step="0.00000001" name="exchange_rate" value="{{ $transaction->exchangeRate }}" id="exchange_rate" class="form-control" onchange="convertToUSD()" required>
        </div>

        <div class="mb-3">
            <label>Value (USD)</label>
            <input type="number" step="0.00000001" name="value_usd" value="{{ $transaction->value_usd }}" id="value_usd" class="form-control" readonly required>
        </div>

        <!-- Hidden fields for current values -->
        <input type="hidden" name="current_currency" id="stored_currency" value="{{ $transaction->currency_code ?? $transaction->currency }}">
        <input type="hidden" name="current_value" value="{{ $transaction->value }}">
        <input type="hidden" name="current_exchange_rate" id="stored_exchange_rate" value="{{ $transaction->exchangeRate }}">
        <input type="hidden" name="current_value_usd" value="{{ $transaction->value_usd }}">

        <!-- Change indicator -->
        <div id="change-indicator" class="alert alert-info d-none">
            <i class="fas fa-info-circle"></i> Values have been modified. Review before submitting.
        </div>

        <script>
        let rates = {};
        let initialLoad = true;
        const storedCurrency = '{{ $transaction->currency_code ?? $transaction->currency ?? "" }}';
        const storedExchangeRate = parseFloat('{{ $transaction->exchangeRate ?? 1 }}') || 1;

        async function fetchCurrencies() {
            try {
                const res = await fetch('/fetch-currencies');
                const contentType = res.headers.get('content-type');

                // Check if JSON response
                if (!res.ok || !contentType || !contentType.includes('application/json')) {
                    const raw = await res.text();
                    console.error('Invalid response:', raw);
                    // On failure, add at least the stored currency if available
                    if (storedCurrency) {
                        const currencySelect = document.getElementById('currency');
                        currencySelect.innerHTML = '';
                        const option = document.createElement('option');
                        option.value = storedCurrency;
                        option.setAttribute('data-rate', storedExchangeRate);
                        option.textContent = `${storedCurrency} - Rate: ${storedExchangeRate.toFixed(4)} (cached)`;
                        option.selected = true;
                        currencySelect.appendChild(option);
                    }
                    return;
                }

                const data = await res.json();
                rates = data.rates;

                const currencySelect = document.getElementById('currency');
                currencySelect.innerHTML = '<option value="">Select currency</option>';

                let currencyFound = false;
                for (const [code, rate] of Object.entries(rates)) {
                    const option = document.createElement('option');
                    option.value = code;
                    option.setAttribute('data-rate', rate);
                    option.textContent = `${code} - Rate: ${rate.toFixed(4)}`;
                    
                    // Select the current transaction currency if it exists
                    if (code === storedCurrency) {
                        option.selected = true;
                        currencyFound = true;
                    }
                    
                    currencySelect.appendChild(option);
                }

                // If stored currency not found in API, add it manually
                if (storedCurrency && !currencyFound) {
                    const option = document.createElement('option');
                    option.value = storedCurrency;
                    option.setAttribute('data-rate', storedExchangeRate);
                    option.textContent = `${storedCurrency} - Rate: ${storedExchangeRate.toFixed(4)} (not in API)`;
                    option.selected = true;
                    currencySelect.insertBefore(option, currencySelect.children[1]);
                }

                // Keep the stored exchange rate on initial load (don't overwrite with API rate)
                initialLoad = false;

            } catch (error) {
                console.error('Fetch error:', error);
                // On error, add at least the stored currency if available
                if (storedCurrency) {
                    const currencySelect = document.getElementById('currency');
                    currencySelect.innerHTML = '';
                    const option = document.createElement('option');
                    option.value = storedCurrency;
                    option.setAttribute('data-rate', storedExchangeRate);
                    option.textContent = `${storedCurrency} - Rate: ${storedExchangeRate.toFixed(4)} (cached)`;
                    option.selected = true;
                    currencySelect.appendChild(option);
                }
            }
        }

        function handleCurrencyChange() {
            // Only update exchange rate when user actively changes currency (not on initial load)
            const selected = document.getElementById('currency').selectedOptions[0];
            if (selected && selected.value) {
                const rate = parseFloat(selected.getAttribute('data-rate')) || 1;
                document.getElementById('exchange_rate').value = rate;
                convertToUSD();
            }
        }

        function convertToUSD() {
            const value = parseFloat(document.getElementById('value').value) || 0;
            const rate = parseFloat(document.getElementById('exchange_rate').value) || 1;
            const usd = value / rate;
            document.getElementById('value_usd').value = usd.toFixed(8);
            checkForChanges();
        }

        function checkForChanges() {
            const currentCurrency = document.getElementById('stored_currency').value;
            const currentValue = parseFloat(document.querySelector('input[name="current_value"]').value) || 0;
            const currentRate = parseFloat(document.getElementById('stored_exchange_rate').value) || 1;
            const currentUsd = parseFloat(document.querySelector('input[name="current_value_usd"]').value) || 0;

            const newCurrency = document.getElementById('currency').value;
            const newValue = parseFloat(document.getElementById('value').value) || 0;
            const newRate = parseFloat(document.getElementById('exchange_rate').value) || 1;
            const newUsd = parseFloat(document.getElementById('value_usd').value) || 0;

            const hasChanges = currentCurrency !== newCurrency || 
                             Math.abs(currentValue - newValue) > 0.00000001 || 
                             Math.abs(currentRate - newRate) > 0.00000001 || 
                             Math.abs(currentUsd - newUsd) > 0.00000001;

            const indicator = document.getElementById('change-indicator');
            if (hasChanges) {
                indicator.classList.remove('d-none');
            } else {
                indicator.classList.add('d-none');
            }
        }

        // Add event listeners for change detection
        document.addEventListener('DOMContentLoaded', function() {
            fetchCurrencies();
            
            // Monitor changes in currency, value, and exchange rate fields
            document.getElementById('currency').addEventListener('change', checkForChanges);
            document.getElementById('value').addEventListener('input', checkForChanges);
            document.getElementById('exchange_rate').addEventListener('input', checkForChanges);
        });
        </script>

        <div class="mb-3">
            <label>Description</label>
            <textarea  class="form-control" @if(!$canEdit) readonly @endif>{{ $ActionsTypeTransaction->first()->draft ?? '' }}</textarea>
        </div>


            
                                        <div class="mb-3">
                                            <label for="inputProductDescription" class="form-label">Secondary Info </label> <hr> <br><br>

                                            <label for="inputProductTitle" class="form-label">Add Attachments and comments</label>
                                          
                                            @if ($message = Session::get('success'))
                                              <div class="alert alert-success alert-block">
                                                  <button type="button" class="close" data-dismiss="alert">×</button>
                                                      <strong>{{ $message }}</strong>
                                              </div>
                                              @endif 
 


                                      

@if($canEdit)
<div class="container px-3 py-4 border rounded bg-light">
  <h5 class="mb-4">📎 Secondary Info</h5>

  <div class="row g-3">
    <div class="col-md-4">
      <label for="status" class="form-label">Type</label>
      <select name="status" id="status" class="form-select" >
        <option value="">Choose</option>
        <option value="public">Public</option>
        <option value="private">Private</option>
      </select>
    </div>

    <div class="col-md-4">
      <label for="comment" class="form-label">File Title or Comment (EN)</label>
      <input type="text" name="comment" id="comment" class="form-control" maxlength="500">
    </div>

    <div class="col-md-4">
      <label for="attach" class="form-label">Upload File</label>
      <input type="file" name="attach" id="attach" class="form-control">
    </div>
  </div>
</div>
@endif



                                      
                                                </div>
                                            <br><br><br>
                                          
              <div class="mb-4">
    <h5 class="mt-5 mb-3 border-bottom pb-2">📜 Trademark Status / Methode Timeline</h5>

    @if(isset($trademarkStatusTimeline) && $trademarkStatusTimeline->count())
    <div class="table-responsive">
        <table class="table table-striped align-middle"> 
            <thead class="table-light">
                <tr>
                    <th>Old Status</th> 
                    <th>New Status</th>
                    <th>Reason / Notes</th>
                    <th>Changed By</th>
                    <th>Changed At</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($trademarkStatusTimeline as $log)
                    <tr>
                        <td>
                            @php
                                $oldName = $log->oldMethode-> _methode_name ?? $log->old_value;
                            @endphp
                            {{ $oldName ?: 'N/A' }}
                        </td>
                        <td>
                            @php
                                $newName = $log->newMethode-> _methode_name ?? $log->new_value;
                            @endphp
                            {{ $newName ?: 'N/A' }}
                        </td>
                        <td>{{ $log->change_reason ?? $log->notes ?? '-' }}</td>
                        <td>{{ optional($log->changedBy)->name ?? 'System' }}</td>
                        <td>{{ $log->created_at ? $log->created_at->format('Y-m-d H:i') : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
        <p class="text-muted fst-italic">No methode/status timeline records found for this trademark.</p>
    @endif
</div>

              <div class="mb-4">
    <h5 class="mt-5 mb-3 border-bottom pb-2">🗂 Tickets Comments</h5>

    <div class="table-responsive">
        <table id="example1" class="table table-striped align-middle">
            <thead class="table-light">
                <tr>
                    <th>Type</th>
                    <th>Comment</th>
                    <th>Attachment</th>
                    <th>Added By</th>
                    <th>Added At</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactionComments as $comment)
                    <tr>
                        <td>{{ ucfirst($comment->status) }}</td>
                        <td>{{ $comment->comment }}</td>
                        <td>
                            @if($comment->file_path)
                                <a class="btn btn-sm btn-outline-primary mb-1" href="/trademarkstkts/download?id={{ $comment->file_path }}" target="_blank">
                                    <i class="fas fa-eye"></i> View
                                </a><br>
                                <a class="btn btn-sm btn-outline-secondary" href="{{ asset('/files/' . $comment->file_path) }}" download>
                                    <i class="fas fa-download"></i> Download
                                </a>
                            @else
                                <span class="text-muted fst-italic">No attachment</span>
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


  <div class="mb-4">
    <h5 class="mt-5 mb-3 border-bottom pb-2">🗂 public Tickets Comments</h5>

    <div class="table-responsive">
        <table id="example1" class="table table-striped align-middle">
            <thead class="table-light">
                <tr>
                    <th>Type</th>
                    <th>Comment</th>
                    <th>Attachment</th>
                    <th>Added By</th>
                    <th>Added At</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($publictransactionComments as $comment)
                    <tr>
                        <td>{{ ucfirst($comment->status) }}</td>
                        <td>{{ $comment->comment }}</td>
                        <td>
                            @if($comment->file_path)
                                <a class="btn btn-sm btn-outline-primary mb-1" href="/trademarkstkts/download?id={{ $comment->file_path }}" target="_blank">
                                    <i class="fas fa-eye"></i> View
                                </a><br>
                                <a class="btn btn-sm btn-outline-secondary" href="{{ asset('/files/' . $comment->file_path) }}" download>
                                    <i class="fas fa-download"></i> Download
                                </a>
                            @else
                                <span class="text-muted fst-italic">No attachment</span>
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



         
        @if($canEdit)
        <button type="submit" id="final-submit" class="btn btn-primary">Submit</button>
        @elseif($canApproveThisStep && !$allDone)
        <button type="submit" id="final-submit" class="btn btn-primary d-none">Submit</button>
        @endif
          
    </form>
</div>

<script>

function showApprovalNote() {
    document.getElementById('approval-note-container').style.display = 'block';
    document.getElementById('rejection-reason-container').style.display = 'none';
    document.getElementById('decision').value = 'approve';
}

function showRejectionReason() {
    document.getElementById('rejection-reason-container').style.display = 'block';
    document.getElementById('approval-note-container').style.display = 'none';
    document.getElementById('decision').value = 'reject';
}

function setDecision(val) {
    document.getElementById('decision').value = val;
    document.getElementById('rejection-reason-container').style.display = 'none';
}
</script>

    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

  @include('layouts.footer')
  
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

</body>
</html>
