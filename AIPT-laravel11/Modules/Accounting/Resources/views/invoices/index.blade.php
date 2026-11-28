@extends('accounting::layouts.app')

@section('title', 'Invoices')

@section('header-buttons')
    <a href="{{ route('accounting.invoices.create_with_items') }}" class="btn btn-success">
        <i class="fas fa-plus me-2"></i>Create with Items
    </a>
    <a href="{{ route('accounting.invoice_payments.create_bulk') }}" class="btn btn-warning">
        <i class="fas fa-money-bill-wave me-2"></i>Bulk Payment
    </a>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    
    // Add hover effects for age-based rows
    const rows = document.querySelectorAll('#invoicesTable tbody tr');
    rows.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.01)';
            this.style.transition = 'transform 0.2s ease';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
    
    // Add filter functionality for age categories
    const filterButtons = document.createElement('div');
    filterButtons.className = 'mb-3';
    filterButtons.innerHTML = `
        <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-danger btn-sm" data-filter="over-6-months">
                <i class="fas fa-exclamation-triangle me-1"></i>أكثر من 6 شهور
            </button>
            <button type="button" class="btn btn-outline-warning btn-sm" data-filter="over-4-months">
                <i class="fas fa-exclamation-circle me-1"></i>أكثر من 4 شهور
            </button>
            <button type="button" class="btn btn-outline-warning btn-sm" data-filter="over-3-months" style="background-color: #FF8C00; color: white; border-color: #FF8C00;">
                <i class="fas fa-clock me-1"></i>أكثر من 3 شهور
            </button>
            <button type="button" class="btn btn-outline-success btn-sm" data-filter="under-4-months">
                <i class="fas fa-check-circle me-1"></i>أقل من 4 شهور
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-filter="all">
                <i class="fas fa-list me-1"></i>All
            </button>
        </div>
    `;
    
    // Insert filter buttons before the table
    const tableContainer = document.querySelector('#invoicesTable').parentElement;
    tableContainer.insertBefore(filterButtons, document.querySelector('#invoicesTable'));
    
    // Add filter functionality
    filterButtons.addEventListener('click', function(e) {
        if (e.target.matches('[data-filter]')) {
            const filter = e.target.dataset.filter;
            const rows = document.querySelectorAll('#invoicesTable tbody tr');
            
            rows.forEach(row => {
                const ageText = row.querySelector('td:nth-child(4) small').textContent;
                const ageMonths = parseInt(ageText.match(/(\d+)/)[1]);
                
                let shouldShow = false;
                switch(filter) {
                    case 'over-6-months':
                        shouldShow = ageMonths >= 6;
                        break;
                    case 'over-4-months':
                        shouldShow = ageMonths >= 4 && ageMonths < 6;
                        break;
                    case 'over-3-months':
                        shouldShow = ageMonths >= 3 && ageMonths < 4;
                        break;
                    case 'under-4-months':
                        shouldShow = ageMonths < 3;
                        break;
                    case 'all':
                        shouldShow = true;
                        break;
                }
                
                row.style.display = shouldShow ? '' : 'none';
            });
            
            // Update active button
            filterButtons.querySelectorAll('button').forEach(btn => {
                btn.classList.remove('active');
            });
            e.target.classList.add('active');
        }
    });
});
</script>
@endpush

@section('content')
<style>
    .bg-dark-orange {
        background-color: #FF8C00 !important; /* Dark Orange */
        color: white !important;
    }
    .table-dark-orange {
        background-color: rgba(255, 140, 0, 0.1) !important;
    }
    .table-dark-orange:hover {
        background-color: rgba(255, 140, 0, 0.2) !important;
    }
</style>
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-file-invoice me-2"></i>
                    Invoices Management
                </h5>
            </div>
            <div class="col-md-6">
                <form method="GET" action="{{ route('accounting.invoices.index') }}">
                    <div class="input-group">
                        <input
                            type="text"
                            name="search"
                            class="form-control"
                            id="searchInput"
                            placeholder="Search invoices..."
                            value="{{ old('search', $search ?? request('search')) }}"
                        >
                        <button class="btn btn-outline-secondary" type="submit" id="searchBtn">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <div class="card-body">
        @php
            // Calculate totals for all invoices
            $totalUSD = 0;
            $totalSAR = 0;
            $allCurrencies = [];
            
            // Calculate age distribution
            $ageDistribution = [
                'over_6_months' => 0,
                'over_4_months' => 0,
                'over_3_months' => 0,
                'under_4_months' => 0
            ];
            
            foreach($invoices as $invoice) {
                foreach($invoice->items as $item) {
                    if (isset($item->total_usd)) {
                        $totalUSD += $item->total_usd;
                    } else {
                        $lineGross = $item->line_gross ?? 0;
                        $exchangeRate = $item->exchange_rate ?? 1;
                        $totalUSD += $lineGross / $exchangeRate;
                    }
                    
                    if (!in_array($item->from_currency, $allCurrencies)) {
                        $allCurrencies[] = $item->from_currency;
                    }
                }
                
                foreach($invoice->adders as $adder) {
                    $adderAmount = $adder->calculated_amount ?? $adder->amount;
                    $adderCurrency = $adder->currency;
                    
                    if ($adderCurrency === 'USD') {
                        $totalUSD += $adderAmount;
                    } elseif ($adderCurrency === 'SAR') {
                        $totalSAR += $adderAmount;
                    } else {
                        // Convert other currencies to USD
                        $exchangeRate = 1;
                        switch($adderCurrency) {
                            case 'EUR': $exchangeRate = 0.92; break;
                            case 'GBP': $exchangeRate = 0.79; break;
                            case 'JPY': $exchangeRate = 150; break;
                            case 'CAD': $exchangeRate = 1.35; break;
                            case 'AUD': $exchangeRate = 1.52; break;
                            case 'CHF': $exchangeRate = 0.88; break;
                            case 'CNY': $exchangeRate = 7.2; break;
                            case 'INR': $exchangeRate = 83; break;
                            case 'EGP': $exchangeRate = 31; break;
                            case 'AED': $exchangeRate = 3.6725; break;
                            case 'KWD': $exchangeRate = 0.308; break;
                            case 'QAR': $exchangeRate = 3.64; break;
                            case 'BHD': $exchangeRate = 0.377; break;
                            case 'OMR': $exchangeRate = 0.3845; break;
                            default: $exchangeRate = 1; break;
                        }
                        $totalUSD += $adderAmount / $exchangeRate;
                    }
                    
                    if (!in_array($adderCurrency, $allCurrencies)) {
                        $allCurrencies[] = $adderCurrency;
                    }
                }
                
                // Count invoices by age
                $invoiceDate = $invoice->invoice_date;
                $today = \Carbon\Carbon::now();
                $ageInMonths = $invoiceDate ? (int) $today->diffInMonths($invoiceDate, true) : 0;
                
                if ($ageInMonths >= 6) {
                    $ageDistribution['over_6_months']++;
                } elseif ($ageInMonths >= 4) {
                    $ageDistribution['over_4_months']++;
                } elseif ($ageInMonths >= 3) {
                    $ageDistribution['over_3_months']++;
                } else {
                    $ageDistribution['under_4_months']++;
                }
            }
            
            $totalSAR = $totalUSD * 3.75; // Convert USD to SAR
        @endphp
        
        <!-- Age Distribution Summary -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 bg-light">
                    <div class="card-body">
                        <h6 class="mb-3"><i class="fas fa-chart-pie me-2"></i>Invoice Age Distribution</h6>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-danger text-white p-2 rounded me-3">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-danger">{{ $ageDistribution['over_6_months'] }}</div>
                                        <small class="text-muted">أكثر من 6 شهور</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-warning text-dark p-2 rounded me-3">
                                        <i class="fas fa-exclamation-circle"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-warning">{{ $ageDistribution['over_4_months'] }}</div>
                                        <small class="text-muted">أكثر من 4 شهور</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-dark-orange text-white p-2 rounded me-3">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="color: #FF8C00;">{{ $ageDistribution['over_3_months'] }}</div>
                                        <small class="text-muted">أكثر من 3 شهور</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-success text-white p-2 rounded me-3">
                                        <i class="fas fa-check-circle"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-success">{{ $ageDistribution['under_4_months'] }}</div>
                                        <small class="text-muted">أقل من 4 شهور</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h6 class="card-title">Total USD</h6>
                        <h4 class="mb-0">${{ number_format($totalUSD, 2) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h6 class="card-title">Total SAR</h6>
                        <h4 class="mb-0">SAR {{ number_format($totalSAR, 2) }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h6 class="card-title">Total Invoices</h6>
                        <h4 class="mb-0">{{ $invoices->count() }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body text-center">
                        <h6 class="card-title">Currencies Used</h6>
                        <h4 class="mb-0">{{ count($allCurrencies) }}</h4>
                        <small>{{ implode(', ', $allCurrencies) }}</small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Color Legend -->
        <div class="row mb-3">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-palette me-2"></i>Invoice Age Color Coding
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-danger me-2" style="width: 20px; height: 20px;"></div>
                                    <span>أكثر من 6 شهور (Red)</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-warning me-2" style="width: 20px; height: 20px;"></div>
                                    <span>أكثر من 4 شهور (Yellow)</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-dark-orange me-2" style="width: 20px; height: 20px;"></div>
                                    <span>أكثر من 3 شهور (Dark Orange)</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="d-flex align-items-center">
                                    <div class="bg-white border me-2" style="width: 20px; height: 20px;"></div>
                                    <span>أقل من 4 شهور (White)</span>
                                </div>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <div class="col-12">
                                <h6 class="mb-2">Date Background Color Coding:</h6>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-danger text-white p-1 rounded me-2" style="width: 60px; height: 30px; font-size: 10px;">
                                                <strong>Date</strong>
                                            </div>
                                            <span>أكثر من 6 شهور (Red Background)</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-warning text-dark p-1 rounded me-2" style="width: 60px; height: 30px; font-size: 10px;">
                                                <strong>Date</strong>
                                            </div>
                                            <span>أكثر من 4 شهور (Yellow Background)</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-dark-orange text-white p-1 rounded me-2" style="width: 60px; height: 30px; font-size: 10px;">
                                                <strong>Date</strong>
                                            </div>
                                            <span>أكثر من 3 شهور (Dark Orange Background)</span>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-success text-white p-1 rounded me-2" style="width: 60px; height: 30px; font-size: 10px;">
                                                <strong>Date</strong>
                                            </div>
                                            <span>أقل من 4 شهور (Green Background)</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if($invoices->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover" id="invoicesTable">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice</th>
                            <th>Client</th>
                            <th>Client Ref</th>
                            <th>AIPT Ref</th>
                            <th>Date</th>
                            <th>Amount (USD)</th>
                            <th>Amount (SAR)</th>
                            <th>Currencies</th>
                            <th>Payment Status</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $invoice)
                            @php
                                // Calculate amounts in different currencies
                                $usdAmount = 0;
                                $sarAmount = 0;
                                $currencies = [];
                                
                                foreach($invoice->items as $item) {
                                    // Use total_usd for USD amount
                                    if (isset($item->total_usd)) {
                                        $usdAmount += $item->total_usd;
                                    } else {
                                        // Fallback calculation
                                        $lineGross = $item->line_gross ?? 0;
                                        $exchangeRate = $item->exchange_rate ?? 1;
                                        $usdAmount += $lineGross / $exchangeRate;
                                    }
                                    
                                    // Track original currencies
                                    if (!in_array($item->from_currency, $currencies)) {
                                        $currencies[] = $item->from_currency;
                                    }
                                }
                                
                                // Add adders
                                foreach($invoice->adders as $adder) {
                                    $adderAmount = $adder->calculated_amount ?? $adder->amount;
                                    $adderCurrency = $adder->currency;
                                    
                                    if ($adderCurrency === 'USD') {
                                        $usdAmount += $adderAmount;
                                    } elseif ($adderCurrency === 'SAR') {
                                        $sarAmount += $adderAmount;
                                    } else {
                                        // Convert other currencies to USD using approximate rates
                                        $exchangeRate = 1;
                                        switch($adderCurrency) {
                                            case 'EUR': $exchangeRate = 0.92; break;
                                            case 'GBP': $exchangeRate = 0.79; break;
                                            case 'JPY': $exchangeRate = 150; break;
                                            case 'CAD': $exchangeRate = 1.35; break;
                                            case 'AUD': $exchangeRate = 1.52; break;
                                            case 'CHF': $exchangeRate = 0.88; break;
                                            case 'CNY': $exchangeRate = 7.2; break;
                                            case 'INR': $exchangeRate = 83; break;
                                            case 'EGP': $exchangeRate = 31; break;
                                            case 'AED': $exchangeRate = 3.6725; break;
                                            case 'KWD': $exchangeRate = 0.308; break;
                                            case 'QAR': $exchangeRate = 3.64; break;
                                            case 'BHD': $exchangeRate = 0.377; break;
                                            case 'OMR': $exchangeRate = 0.3845; break;
                                            default: $exchangeRate = 1; break;
                                        }
                                        $usdAmount += $adderAmount / $exchangeRate;
                                    }
                                    
                                    if (!in_array($adderCurrency, $currencies)) {
                                        $currencies[] = $adderCurrency;
                                    }
                                }
                                
                                // Convert USD to SAR for display
                                $sarAmount = $usdAmount * 3.75; // Approximate SAR rate
                                
                                // Calculate invoice age and determine color
                                $invoiceDate = $invoice->invoice_date;
                                $today = \Carbon\Carbon::now();
                                $ageInMonths = $invoiceDate ? (int) $today->diffInMonths($invoiceDate, true) : 0;
                                
                                $rowClass = '';
                                if ($ageInMonths >= 6) {
                                    $rowClass = 'table-danger'; // Red - أكثر من 6 شهور
                                } elseif ($ageInMonths >= 4) {
                                    $rowClass = 'table-warning'; // Yellow - أكثر من 4 شهور
                                } elseif ($ageInMonths >= 3) {
                                    $rowClass = 'table-dark-orange'; // Dark Orange - أكثر من 3 شهور
                                } else {
                                    $rowClass = 'table-success'; // Green - أقل من 4 شهور
                                }
                            @endphp
                            <tr class="{{ $rowClass }}" data-bs-toggle="tooltip" data-bs-placement="top" 
                                title="Invoice Age: {{ $ageInMonths }} months ({{ $invoiceDate ? $invoiceDate->format('M d, Y') : 'N/A' }}) - {{ $ageInMonths >= 6 ? 'أكثر من 6 شهور' : ($ageInMonths >= 4 ? 'أكثر من 4 شهور' : ($ageInMonths >= 3 ? 'أكثر من 3 شهور' : 'أقل من 4 شهور')) }}">
                                <td>
                                    <strong>{{ $invoice->invoice_number }}</strong>
                                </td>
                                <td>
                                    @if($invoice->client)
                                        <a href="{{ route('accounting.clients.show', $invoice->client) }}" 
                                           class="text-decoration-none">
                                            {{ $invoice->client->name }}
                                        </a>
                                        <br><small class="text-muted">{{ $invoice->client->reference }}</small>
                                    @else
                                        <span class="text-muted">{{ $invoice->client_ref ?? 'N/A' }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-bold">{{ $invoice->client_ref ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <span class="fw-bold">{{ $invoice->aipt_ref ?? '—' }}</span>
                                </td>
                                <td>
                                    @php
                                        // Determine date background color based on age
                                        $dateBgClass = '';
                                        if ($ageInMonths >= 6) {
                                            $dateBgClass = 'bg-danger text-white'; // Red background - أكثر من 6 شهور
                                        } elseif ($ageInMonths >= 4) {
                                            $dateBgClass = 'bg-warning text-dark'; // Yellow background - أكثر من 4 شهور
                                        } elseif ($ageInMonths >= 3) {
                                            $dateBgClass = 'bg-dark-orange text-white'; // Dark Orange background - أكثر من 3 شهور
                                        } else {
                                            $dateBgClass = 'bg-success text-white'; // Green background - أقل من 4 شهور
                                        }
                                    @endphp
                                    <div class="p-2 rounded {{ $dateBgClass }}">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <strong>{{ $invoice->invoice_date ? $invoice->invoice_date->format('M d, Y') : 'N/A' }}</strong>
                                            @if($ageInMonths >= 6)
                                                <i class="fas fa-exclamation-triangle text-white"></i>
                                            @elseif($ageInMonths >= 4)
                                                <i class="fas fa-exclamation-circle text-dark"></i>
                                            @elseif($ageInMonths >= 3)
                                                <i class="fas fa-clock text-white"></i>
                                            @else
                                                <i class="fas fa-check-circle text-white"></i>
                                            @endif
                                        </div>
                                        <br>
                                        <small>{{ $ageInMonths }} months old</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-bold">${{ number_format($usdAmount, 2) }}</span>
                                    @if($invoice->discount_amount > 0)
                                        <br><small class="text-muted">Discount: ${{ number_format($invoice->discount_amount, 2) }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-bold">SAR {{ number_format($sarAmount, 2) }}</span>
                                </td>
                                <td>
                                    @if(count($currencies) > 0)
                                        @foreach($currencies as $currency)
                                            <span class="badge bg-info me-1">{{ $currency }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-muted">No currencies</span>
                                    @endif
                                </td>
                                <td>
                                    @if($invoice->balance <= 0)
                                        <span class="badge bg-success">Fully Paid</span>
                                    @elseif($invoice->payments->count() > 0)
                                        <span class="badge bg-warning">Partially Paid</span>
                                        <br><small class="text-muted">{{ money($invoice->payments->sum('amount'), $invoice->currency) }} paid</small>
                                    @else
                                        <span class="badge bg-danger">Unpaid</span>
                                    @endif
                                </td>
                                <td>
                                    @switch($invoice->status)
                                        @case('draft')
                                            <span class="badge bg-secondary">Draft</span>
                                            @break
                                        @case('issued')
                                            <span class="badge bg-warning">Issued</span>
                                            @break
                                        @case('paid')
                                            <span class="badge bg-success">Paid</span>
                                            @break
                                        @case('paid_partial')
                                            <span class="badge bg-info">Partially Paid</span>
                                            @break
                                        @case('cancelled')
                                            <span class="badge bg-danger">Cancelled</span>
                                            @break
                                        @default
                                            <span class="badge bg-secondary">{{ ucfirst($invoice->status) }}</span>
                                    @endswitch
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.invoices.show', $invoice) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounting.invoices.edit', $invoice) }}" 
                                           class="btn btn-sm btn-outline-warning" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if($invoice->status !== 'cancelled' && $invoice->balance > 0)
                                            <a href="{{ route('accounting.invoices.payments.create', $invoice) }}" 
                                               class="btn btn-sm btn-outline-success" 
                                               title="Record Payment">
                                                <i class="fas fa-credit-card"></i>
                                            </a>
                                        @endif
                                        @if($invoice->status === 'draft')
                                            <form action="{{ route('accounting.invoices.mark-as-issued', $invoice) }}" 
                                                  method="POST" 
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Mark as Issued">
                                                    <i class="fas fa-paper-plane"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if($invoice->status === 'issued')
                                            <form action="{{ route('accounting.invoices.mark-as-paid', $invoice) }}" 
                                                  method="POST" 
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Mark as Paid">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>
                                        @endif
                                        @if($invoice->status === 'draft')
                                            <form action="{{ route('accounting.invoices.mark-as-cancelled', $invoice) }}" 
                                                  method="POST" 
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Cancel">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    Showing {{ $invoices->count() }} of {{ $invoices->total() }} invoices
                </div>
                @if($invoices->hasPages())
                    {{ $invoices->withQueryString()->links() }}
                @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No invoices found</h5>
                <p class="text-muted">Get started by creating your first invoice.</p>
                <a href="{{ route('accounting.invoices.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create First Invoice
                </a>
            </div>
        @endif
    </div>
</div>

<!-- Summary Cards -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card border-left-primary">
            <div class="card-body text-center">
                <h4 class="text-primary mb-1">{{ $invoices->count() }}</h4>
                <small class="text-muted">Total Invoices</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success">
            <div class="card-body text-center">
                <h4 class="text-success mb-1">${{ number_format($invoices->sum('gross_amount'), 2) }}</h4>
                <small class="text-muted">Total Amount (USD)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning">
            <div class="card-body text-center">
                <h4 class="text-warning mb-1">{{ $invoices->where('status', 'issued')->count() }}</h4>
                <small class="text-muted">Pending Payment</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info">
            <div class="card-body text-center">
                <h4 class="text-info mb-1">{{ $invoices->where('status', 'paid')->count() }}</h4>
                <small class="text-muted">Paid Invoices</small>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
</script>
@endsection