@extends('accounting::layouts.app')

@php
use Modules\Accounting\Enums\PaymentMethod;
@endphp

@section('title', 'Payment Reports')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0"><i class="fas fa-credit-card me-2"></i>Payment Reports</h5>
            <small class="text-muted">Collections by date, method, and client. All amounts in USD equivalent.</small>
        </div>
        <form method="GET" action="{{ route('accounting.reports.payments') }}" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-0 small text-muted">From</label>
                <input type="date" class="form-control" name="start_date" value="{{ $startDate }}">
            </div>
            <div class="col-auto">
                <label class="form-label mb-0 small text-muted">To</label>
                <input type="date" class="form-control" name="end_date" value="{{ $endDate }}">
            </div>
            <div class="col-auto" style="min-width: 160px;">
                <label class="form-label mb-0 small text-muted">Method</label>
                <select class="form-select select2" name="method" style="width:100%">
                    <option value="">All methods</option>
                    @foreach($paymentMethods as $value => $label)
                        <option value="{{ $value }}" @selected((string)$method === (string)$value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto" style="min-width: 200px;">
                <label class="form-label mb-0 small text-muted">Client (name or ref)</label>
                <input type="text" class="form-control" name="search" value="{{ old('search', $search ?? '') }}" placeholder="Filter by client">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary">
                    <i class="fas fa-filter me-1"></i>Apply
                </button>
                <a class="btn btn-outline-secondary" href="{{ route('accounting.reports.payments') }}">
                    Reset
                </a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, rgba(13,110,253,0.15), rgba(13,110,253,0.02));">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total payments</div>
                        <div class="fs-4 fw-bold">{{ number_format($summary['total_payments']) }}</div>
                    </div>
                    <div class="text-primary fs-3"><i class="fas fa-receipt"></i></div>
                </div>
                <div class="mt-2 text-muted small">Clients who paid: <strong>{{ number_format($summary['unique_clients']) }}</strong></div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, rgba(25,135,84,0.15), rgba(25,135,84,0.02));">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Collected (USD)</div>
                        <div class="fs-4 fw-bold">{{ number_format($summary['total_usd'], 2) }}</div>
                    </div>
                    <div class="text-success fs-3"><i class="fas fa-hand-holding-usd"></i></div>
                </div>
                <div class="mt-2 text-muted small">Total in selected period</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, rgba(255,193,7,0.20), rgba(255,193,7,0.02));">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Avg payment (USD)</div>
                        <div class="fs-4 fw-bold">{{ number_format($summary['average_usd'], 2) }}</div>
                    </div>
                    <div class="text-warning fs-3"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="mt-2 text-muted small">Per transaction</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100" style="background: linear-gradient(135deg, rgba(111,66,193,0.15), rgba(111,66,193,0.02));">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Payment methods</div>
                        <div class="fs-4 fw-bold">{{ count($chartData['byMethod']['labels'] ?? []) }}</div>
                    </div>
                    <div class="text-secondary fs-3"><i class="fas fa-wallet"></i></div>
                </div>
                <div class="mt-2 text-muted small">With activity in period</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <strong><i class="fas fa-chart-bar me-2"></i>Payments by month (USD)</strong>
                <div class="text-muted small">Collected amount by payment date.</div>
            </div>
            <div class="card-body">
                <canvas id="chartMonthly"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <strong><i class="fas fa-wallet me-2"></i>By payment method</strong>
            </div>
            <div class="card-body">
                <canvas id="chartByMethod"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <strong><i class="fas fa-trophy me-2"></i>Top 10 payers in period (USD)</strong>
            </div>
            <div class="card-body">
                <canvas id="chartTopPayers"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
        <strong><i class="fas fa-list me-2"></i>Payment list</strong>
        <small class="text-muted">Sorted by payment date (newest first).</small>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Invoice</th>
                        <th>Client</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">USD equiv.</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th width="100">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        @php
                            $usdEquiv = $payment->exchange_rate ? (float)$payment->amount / (float)$payment->exchange_rate : (float)$payment->amount;
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ $payment->paid_on ? \Carbon\Carbon::parse($payment->paid_on)->format('Y-m-d') : '—' }}</td>
                            <td>
                                @if($payment->invoice)
                                    <a href="{{ route('accounting.invoices.show', $payment->invoice_id) }}">#{{ $payment->invoice->invoice_number }}</a>
                                @else
                                    <span class="text-muted">#{{ $payment->invoice_id }}</span>
                                @endif
                            </td>
                            <td>
                                @if($payment->invoice && $payment->invoice->client)
                                    <a href="{{ route('accounting.clients.show', $payment->invoice->client_id) }}">{{ $payment->invoice->client->name }}</a>
                                    @if($payment->invoice->client->reference)
                                        <div class="text-muted small">{{ $payment->invoice->client->reference }}</div>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format($payment->amount, 2) }} {{ $payment->currency ?? 'USD' }}</td>
                            <td class="text-end fw-bold">{{ number_format($usdEquiv, 2) }}</td>
                            <td><span class="badge bg-secondary">{{ PaymentMethod::label($payment->method) }}</span></td>
                            <td class="text-muted small">{{ $payment->transaction_ref ?: '—' }}</td>
                            <td>
                                @if($payment->invoice)
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('accounting.invoices.show', $payment->invoice_id) }}">Invoice</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No payments match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-3">
            {{ $payments->links() }}
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(() => {
  const data = @json($chartData);
  const palette = {
    blue: 'rgba(13,110,253,0.9)',
    blueSoft: 'rgba(13,110,253,0.35)',
    green: 'rgba(25,135,84,0.9)',
    amber: 'rgba(255,193,7,0.9)',
    purple: 'rgba(111,66,193,0.9)',
    red: 'rgba(220,53,69,0.9)',
    gray: 'rgba(108,117,125,0.9)',
    colors: ['rgba(13,110,253,0.85)','rgba(25,135,84,0.85)','rgba(255,193,7,0.85)','rgba(111,66,193,0.85)','rgba(220,53,69,0.85)','rgba(32,201,151,0.85)','rgba(13,202,240,0.85)','rgba(108,117,125,0.85)']
  };

  // Monthly bar chart
  const elMonthly = document.getElementById('chartMonthly');
  if (elMonthly && data.monthly) {
    new Chart(elMonthly, {
      type: 'bar',
      data: {
        labels: data.monthly.labels,
        datasets: [{
          label: 'Collected (USD)',
          data: data.monthly.values,
          backgroundColor: palette.blueSoft,
          borderColor: palette.blue,
          borderWidth: 1
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() } }
        }
      }
    });
  }

  // By method doughnut
  const elMethod = document.getElementById('chartByMethod');
  if (elMethod && data.byMethod && data.byMethod.labels.length) {
    new Chart(elMethod, {
      type: 'doughnut',
      data: {
        labels: data.byMethod.labels,
        datasets: [{
          data: data.byMethod.usd,
          backgroundColor: palette.colors,
          borderWidth: 0
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
      }
    });
  } else if (elMethod) {
    elMethod.parentElement.innerHTML = '<p class="text-muted text-center mb-0 py-4">No payment methods in this period.</p>';
  }

  // Top payers bar
  const elTop = document.getElementById('chartTopPayers');
  if (elTop && data.topPayers && data.topPayers.labels.length) {
    new Chart(elTop, {
      type: 'bar',
      data: {
        labels: data.topPayers.labels,
        datasets: [{
          label: 'Paid (USD)',
          data: data.topPayers.values,
          backgroundColor: 'rgba(25,135,84,0.55)',
          borderColor: 'rgba(25,135,84,0.9)',
          borderWidth: 1
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
          x: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() } }
        }
      }
    });
  } else if (elTop) {
    elTop.parentElement.innerHTML = '<p class="text-muted text-center mb-0 py-4">No payments in this period.</p>';
  }
})();
</script>
@endsection
