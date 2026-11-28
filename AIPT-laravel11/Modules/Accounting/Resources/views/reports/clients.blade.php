@extends('accounting::layouts.app')

@section('title', 'Client Reports')

@section('content')
<div class="card shadow-sm mb-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h5 class="mb-0"><i class="fas fa-users me-2"></i>Client Reports</h5>
            <small class="text-muted">Portfolio health, revenue, collections, and receivables by client.</small>
        </div>

        <form method="GET" action="{{ route('accounting.reports.clients') }}" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-0 small text-muted">Start</label>
                <input type="date" class="form-control" name="start_date" value="{{ $startDate }}">
            </div>
            <div class="col-auto">
                <label class="form-label mb-0 small text-muted">End</label>
                <input type="date" class="form-control" name="end_date" value="{{ $endDate }}">
            </div>
            <div class="col-auto" style="min-width:220px">
                <label class="form-label mb-0 small text-muted">Country</label>
                <select class="form-select select2" name="country_id" style="width:100%">
                    <option value="">All countries</option>
                    @foreach($countries as $c)
                        <option value="{{ $c->id }}" @selected((string)$countryId === (string)$c->id)>
                            {{ $c->country_name ?? $c->name ?? $c->code ?? $c->id }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto" style="min-width:220px">
                <label class="form-label mb-0 small text-muted">Client type</label>
                <select class="form-select select2" name="client_type" style="width:100%">
                    <option value="">All types</option>
                    @foreach($clientTypes as $value => $label)
                        <option value="{{ $value }}" @selected((string)$clientType === (string)$value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto" style="min-width:200px">
                <label class="form-label mb-0 small text-muted">Name or reference</label>
                <input type="text" class="form-control" name="search"
                       value="{{ old('search', $search ?? '') }}"
                       placeholder="Filter by name or reference">
            </div>
            <div class="col-auto" style="min-width:150px">
                <label class="form-label mb-0 small text-muted">Balance From</label>
                <input type="number" step="0.01" class="form-control" name="debt_from"
                       value="{{ $debtFrom }}" placeholder="e.g. -500">
            </div>
            <div class="col-auto" style="min-width:150px">
                <label class="form-label mb-0 small text-muted">Balance To</label>
                <input type="number" step="0.01" class="form-control" name="debt_to"
                       value="{{ $debtTo }}" placeholder="e.g. 10000">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
                <a class="btn btn-outline-secondary" href="{{ route('accounting.reports.clients') }}">Reset</a>
            </div>
        </form>
    </div>
</div>

{{-- ── Summary cards ──────────────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="background:linear-gradient(135deg,rgba(13,110,253,.15),rgba(13,110,253,.02))">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Total clients</div>
                        <div class="fs-4 fw-bold">{{ number_format($summary['total_clients']) }}</div>
                    </div>
                    <div class="text-primary fs-3"><i class="fas fa-users"></i></div>
                </div>
                <div class="mt-2 text-muted small">Active: <strong>{{ number_format($summary['active_clients']) }}</strong></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="background:linear-gradient(135deg,rgba(25,135,84,.15),rgba(25,135,84,.02))">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Invoiced (USD)</div>
                        <div class="fs-4 fw-bold">{{ number_format($summary['total_invoiced_usd'], 2) }}</div>
                    </div>
                    <div class="text-success fs-3"><i class="fas fa-file-invoice-dollar"></i></div>
                </div>
                <div class="mt-2 text-muted small">Invoices: <strong>{{ number_format($summary['total_invoices']) }}</strong></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="background:linear-gradient(135deg,rgba(255,193,7,.20),rgba(255,193,7,.02))">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Collected (USD)</div>
                        <div class="fs-4 fw-bold">{{ number_format($summary['total_paid_usd'], 2) }}</div>
                    </div>
                    <div class="text-warning fs-3"><i class="fas fa-hand-holding-usd"></i></div>
                </div>
                <div class="mt-2 text-muted small">Rate: <strong>{{ number_format($summary['collection_rate'] * 100, 1) }}%</strong></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="background:linear-gradient(135deg,rgba(220,53,69,.15),rgba(220,53,69,.02))">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Receivable (USD)</div>
                        <div class="fs-4 fw-bold text-danger">{{ number_format($summary['total_receivable'], 2) }}</div>
                    </div>
                    <div class="text-danger fs-3"><i class="fas fa-exclamation-triangle"></i></div>
                </div>
                <div class="mt-2 text-muted small">Avg invoice: <strong>{{ number_format($summary['avg_invoice_usd'], 2) }}</strong></div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="background:linear-gradient(135deg,rgba(111,66,193,.15),rgba(111,66,193,.02))">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Credit (USD)</div>
                        <div class="fs-4 fw-bold text-purple" style="color:#6f42c1">{{ number_format($summary['total_credit'], 2) }}</div>
                    </div>
                    <div class="fs-3" style="color:#6f42c1"><i class="fas fa-piggy-bank"></i></div>
                </div>
                <div class="mt-2 text-muted small">Clients paid in advance</div>
            </div>
        </div>
    </div>
    <div class="col-md-2">
        <div class="card border-0 shadow-sm h-100" style="background:linear-gradient(135deg,rgba(13,202,240,.15),rgba(13,202,240,.02))">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Net Balance (USD)</div>
                        @php $net = $summary['total_receivable'] - $summary['total_credit']; @endphp
                        <div class="fs-4 fw-bold {{ $net >= 0 ? 'text-danger' : 'text-success' }}">
                            {{ number_format(abs($net), 2) }}
                        </div>
                    </div>
                    <div class="text-info fs-3"><i class="fas fa-balance-scale"></i></div>
                </div>
                <div class="mt-2 text-muted small">
                    {{ $net >= 0 ? 'Clients owe you' : 'You owe clients' }}
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Charts ──────────────────────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <strong><i class="fas fa-chart-line me-2"></i>Invoiced vs Collected (USD)</strong>
                <div class="text-muted small">Invoiced by invoice date · Collected by payment date</div>
            </div>
            <div class="card-body"><canvas id="chartMonthly"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <strong><i class="fas fa-globe me-2"></i>Clients by Country</strong>
            </div>
            <div class="card-body"><canvas id="chartCountry"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <strong><i class="fas fa-layer-group me-2"></i>Invoice Status</strong>
            </div>
            <div class="card-body"><canvas id="chartStatus"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-light">
                <strong><i class="fas fa-bolt me-2"></i>Top 10 Clients by Receivable (USD)</strong>
            </div>
            <div class="card-body"><canvas id="chartTopOutstanding"></canvas></div>
        </div>
    </div>
</div>

{{-- ── Leaderboard table ────────────────────────────────────────────────────── --}}
<div class="card shadow-sm">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong><i class="fas fa-table me-2"></i>Client Leaderboard</strong>
            <small class="text-muted ms-2">Sorted by balance descending.</small>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-success" onclick="exportCSV()">
                <i class="fas fa-file-csv me-1"></i>Export CSV
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger" onclick="exportAgingPDF()">
                <i class="fas fa-file-pdf me-1"></i>Export PDF
            </button>
        </div>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table id="clientsTable" class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Client</th>
                        <th>Country</th>
                        <th>Type</th>
                        <th class="text-end">Invoices</th>
                        <th class="text-end">Invoiced (USD)<br><small class="text-muted fw-normal">in period</small></th>
                        <th class="text-end">Paid (USD)<br><small class="text-muted fw-normal">in period</small></th>
                        <th class="text-end">Receivable (USD)<br><small class="text-muted fw-normal">they owe you</small></th>
                        <th class="text-end">Credit (USD)<br><small class="text-muted fw-normal">you owe them</small></th>
                        <th class="text-end">Balance (USD)<br><small class="text-muted fw-normal">net all-time</small></th>
                        <th>Last Invoice</th>
                        <th>Last Payment</th>
                        <th width="100">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clients as $client)
                        <tr>
                            <td>
                                <div class="fw-bold">{{ $client->name }}</div>
                                <div class="text-muted small">{{ $client->reference }}</div>
                            </td>
                            <td>
                                @if($client->country)
                                    <span class="badge bg-info">{{ $client->country->country_name ?? $client->country->name }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary">
                                    {{ $clientTypes[$client->client_type] ?? ($client->client_type ?? '—') }}
                                </span>
                            </td>
                            <td class="text-end">{{ number_format($client->invoices_count) }}</td>
                            <td class="text-end">{{ number_format($client->invoiced_usd, 2) }}</td>
                            <td class="text-end">{{ number_format($client->paid_usd, 2) }}</td>

                            {{-- Receivable: they owe you --}}
                            <td class="text-end">
                                @if($client->receivable_usd > 0)
                                    <span class="text-danger fw-bold">{{ number_format($client->receivable_usd, 2) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            {{-- Credit: you owe them --}}
                            <td class="text-end">
                                @if($client->credit_usd > 0)
                                    <span class="fw-bold" style="color:#6f42c1">{{ number_format($client->credit_usd, 2) }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>

                            {{-- Balance: signed --}}
                            <td class="text-end">
                                @php $bal = (float) $client->balance_usd; @endphp
                                @if($bal < 0)
                                    <span class="badge bg-danger">{{ number_format($bal, 2) }}</span>
                                @elseif($bal > 0)
                                    <span class="badge bg-success">{{ number_format(abs($bal), 2) }} CR</span>
                                @else
                                    <span class="badge bg-secondary">Settled</span>
                                @endif
                            </td>

                            <td class="text-muted small">
                                {{ $client->last_invoice_date ? \Carbon\Carbon::parse($client->last_invoice_date)->format('Y-m-d') : '—' }}
                            </td>
                            <td class="text-muted small">
                                {{ $client->last_payment_date ? \Carbon\Carbon::parse($client->last_payment_date)->format('Y-m-d') : '—' }}
                            </td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary"
                                   href="{{ route('accounting.clients.show', $client->id) }}">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-4">No clients match your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-center mt-3">
            {{ $clients->links() }}
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

<script>
// ── Export helpers ────────────────────────────────────────────────────────────
function getTableData() {
    const table = document.getElementById('clientsTable');
    const cols  = ['Client','Reference','Country','Type','Invoiced','Paid','Receivable','Credit','Balance'];
    const rows  = [];

    table.querySelectorAll('tbody tr').forEach(tr => {
        const tds = tr.querySelectorAll('td');
        if (tds.length < 12) return;
        rows.push([
            tds[0].querySelector('.fw-bold')?.innerText.trim()    ?? '',
            tds[0].querySelector('.text-muted')?.innerText.trim() ?? '',
            tds[1].innerText.trim(),
            tds[2].innerText.trim(),
            tds[4].innerText.trim(),
            tds[5].innerText.trim(),
            tds[6].innerText.trim(),
            tds[7].innerText.trim(),
            tds[8].innerText.trim(),
        ]);
    });

    return { cols, rows };
}

function exportCSV() {
    const { cols, rows } = getTableData();
    const escape = v => `"${v.replace(/"/g,'""')}"`;
    const lines  = [cols.map(escape).join(','), ...rows.map(r => r.map(escape).join(','))];
    const blob   = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url    = URL.createObjectURL(blob);
    const a      = Object.assign(document.createElement('a'), {
        href: url,
        download: 'client-report-{{ now()->format("Y-m-d") }}.csv'
    });
    document.body.appendChild(a); a.click();
    document.body.removeChild(a); URL.revokeObjectURL(url);
}

async function exportAgingPDF() {
    const { jsPDF } = window.jspdf;
    const doc   = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' });

    const PAGE_W = 841.89;
    const PAGE_H = 595.28;
    const MARGIN = 40;
    const COL_W  = PAGE_W - MARGIN * 2;

    // ════════════════════════════════════════════════════════
    //  1. البيانات من الـ backend (كل المفلترين)
    // ════════════════════════════════════════════════════════
    const allClients = @json($allClientsForPdf);

    const today = new Date();

    function monthsDiff(dateStr) {
        if (!dateStr || dateStr === '—') return null;
        const d = new Date(dateStr);
        if (isNaN(d)) return null;
        return (today.getFullYear() - d.getFullYear()) * 12
             + (today.getMonth()    - d.getMonth());
    }

    // ════════════════════════════════════════════════════════
    //  2. توزيع على الـ buckets
    // ════════════════════════════════════════════════════════
    const buckets = [
        { key: 'lt4',  label: 'Dues Less than 4 Months', color: [144, 238, 144], textColor: [30,30,30],  total: 0, clients: [] },
        { key: 'mt4',  label: 'Dues More than 4 Months', color: [255, 210, 80],  textColor: [30,30,30],  total: 0, clients: [] },
        { key: 'mt6',  label: 'Dues More than 6 Months', color: [255, 140, 140], textColor: [30,30,30],  total: 0, clients: [] },
        { key: 'bad',  label: 'Bad Debits',               color: [180, 180, 180], textColor: [30,30,30],  total: 0, clients: [] },
    ];

    allClients.forEach(client => {
        if (client.balance_usd <= 0) return;

        const months = monthsDiff(client.last_invoice_date);
        let   bucket;

        if      (months === null || months > 12) bucket = buckets[3]; // bad
        else if (months > 6)                     bucket = buckets[2]; // mt6
        else if (months > 4)                     bucket = buckets[1]; // mt4
        else                                     bucket = buckets[0]; // lt4

        bucket.total += client.balance_usd;
        bucket.clients.push({ ...client, months });
    });

    const grandTotal = buckets.reduce((s, b) => s + b.total, 0);

    // ════════════════════════════════════════════════════════
    //  3. رسم الـ Bar Chart في canvas مخفي
    // ════════════════════════════════════════════════════════
    const canvas  = document.createElement('canvas');
    canvas.width  = 500;
    canvas.height = 300;
    canvas.style.display = 'none';
    document.body.appendChild(canvas);

    await new Promise(resolve => {
        new Chart(canvas, {
            type: 'bar',
            data: {
                labels: buckets.map(b => b.label),
                datasets: [{
                    data: buckets.map(b => Math.round(b.total)),
                    backgroundColor: buckets.map(b => `rgba(${b.color.join(',')},0.95)`),
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: false,
                animation: { onComplete: resolve, duration: 400 },
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false },
                },
                scales: {
                    y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() } },
                    x: { ticks: { font: { size: 9 } } }
                }
            }
        });
    });

    const chartImg = canvas.toDataURL('image/png');
    document.body.removeChild(canvas);

    // ════════════════════════════════════════════════════════
    //  4. بناء الـ PDF
    // ════════════════════════════════════════════════════════
    let y = MARGIN;

    // ── Title ─────────────────────────────────────────────
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(14);
    doc.setTextColor(30, 30, 30);
    doc.text('Client Report', MARGIN, y);

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(8);
    doc.setTextColor(120, 120, 120);
    doc.text('Generated: {{ now()->format("d M Y, H:i") }}', MARGIN, y + 14);

    @php
        $filterParts = [];
        if ($startDate)         $filterParts[] = "From: {$startDate}";
        if ($endDate)           $filterParts[] = "To: {$endDate}";
        if ($clientType)        $filterParts[] = "Type: " . ucfirst($clientType);
        if (!empty($search))    $filterParts[] = "Search: {$search}";
        if ($debtFrom !== null) $filterParts[] = "Balance ≥ " . number_format($debtFrom, 2);
        if ($debtTo   !== null) $filterParts[] = "Balance ≤ " . number_format($debtTo, 2);
        $filterLine = implode('   |   ', $filterParts);
    @endphp
    @if($filterLine)
        doc.text('Filters: {{ $filterLine }}', MARGIN, y + 26);
        y += 44;
    @else
        y += 30;
    @endif

    // ── Summary Boxes + Chart ─────────────────────────────
    const BOXES_W = 270;
    const BOX_H   = 40;
    const BOX_GAP = 5;
    const CHART_X = MARGIN + BOXES_W + 20;
    const CHART_W = COL_W - BOXES_W - 20;
    const CHART_H = (BOX_H + BOX_GAP) * 4 - BOX_GAP;

    buckets.forEach((b, i) => {
        const bx = MARGIN;
        const by = y + i * (BOX_H + BOX_GAP);

        doc.setFillColor(...b.color);
        doc.roundedRect(bx, by, BOXES_W, BOX_H, 4, 4, 'F');

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(9);
        doc.setTextColor(...b.textColor);
        doc.text(b.label, bx + 10, by + 14);

        doc.setFontSize(13);
        doc.text(Math.round(b.total).toLocaleString(), bx + 10, by + 32);
    });

    doc.addImage(chartImg, 'PNG', CHART_X, y, CHART_W, CHART_H);

    y += CHART_H + 18;

    // ── Section Title ─────────────────────────────────────
    doc.setFillColor(220, 220, 220);
    doc.rect(MARGIN, y, COL_W, 18, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.setTextColor(30, 30, 30);
    doc.text('List for clients balances above $1,000 in colours', PAGE_W / 2, y + 12, { align: 'center' });
    y += 22;

    // ── Column definitions ────────────────────────────────
    const COLS = [
        { label: '#',              x: MARGIN,       w: 25,  align: 'left'  },
        { label: 'Client ID',      x: MARGIN + 25,  w: 70,  align: 'left'  },
        { label: 'Country',        x: MARGIN + 95,  w: 110, align: 'left'  },
        { label: "Client's Name",  x: MARGIN + 205, w: 260, align: 'left'  },
        { label: 'USD',            x: MARGIN + 465, w: 95,  align: 'right' },
    ];
    const ROW_H = 15;

    function drawHeader(yy) {
        doc.setFillColor(40, 40, 70);
        doc.rect(MARGIN, yy, COL_W, ROW_H + 2, 'F');
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        doc.setTextColor(255, 255, 255);
        COLS.forEach(col => {
            const tx = col.align === 'right' ? col.x + col.w - 4 : col.x + 4;
            doc.text(col.label, tx, yy + 11, { align: col.align });
        });
        return yy + ROW_H + 2;
    }

    y = drawHeader(y);

    // ── Rows ──────────────────────────────────────────────
    let rowNum = 1;

    buckets.forEach(bucket => {
        const filtered = bucket.clients.filter(c => c.balance_usd >= 1000);
        if (filtered.length === 0) return;

        // bucket sub-header
        if (y + ROW_H + 2 > PAGE_H - MARGIN) {
            doc.addPage(); y = MARGIN; y = drawHeader(y);
        }
        doc.setFillColor(...bucket.color);
        doc.rect(MARGIN, y, COL_W, ROW_H + 2, 'F');
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8);
        doc.setTextColor(40, 40, 40);
        doc.text(bucket.label, MARGIN + 4, y + 11);
        doc.text(
            Math.round(bucket.total).toLocaleString(),
            MARGIN + COL_W - 4, y + 11, { align: 'right' }
        );
        y += ROW_H + 2;

        // client rows
        filtered.forEach((client, idx) => {
            if (y + ROW_H > PAGE_H - MARGIN) {
                doc.addPage(); y = MARGIN; y = drawHeader(y);
            }

            // تلوين الصف — أفتح شوية من لون الـ bucket
            const rowColor = bucket.color.map(c => Math.min(c + 50, 255));
            // تبادل ألوان للـ even rows
            if (idx % 2 === 1) {
                doc.setFillColor(...rowColor);
            } else {
                doc.setFillColor(...bucket.color.map(c => Math.min(c + 25, 255)));
            }
            doc.rect(MARGIN, y, COL_W, ROW_H, 'F');

            doc.setFont('helvetica', 'normal');
            doc.setFontSize(7.5);
            doc.setTextColor(30, 30, 30);

            const cells = [
                { val: String(rowNum++),                                          col: COLS[0] },
                { val: String(client.reference || '—').substring(0, 14),         col: COLS[1] },
                { val: String(client.country   || '—').substring(0, 20),         col: COLS[2] },
                { val: String(client.name      || '—').substring(0, 48),         col: COLS[3] },
                { val: Math.round(client.balance_usd).toLocaleString(),          col: COLS[4] },
            ];

            cells.forEach(({ val, col }) => {
                const tx = col.align === 'right' ? col.x + col.w - 4 : col.x + 4;
                doc.text(val, tx, y + 10, { align: col.align });
            });

            y += ROW_H;
        });
    });

    // ── Grand Total ───────────────────────────────────────
    if (y + ROW_H + 2 > PAGE_H - MARGIN) { doc.addPage(); y = MARGIN; }
    doc.setFillColor(40, 40, 70);
    doc.rect(MARGIN, y, COL_W, ROW_H + 4, 'F');
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(9);
    doc.setTextColor(255, 255, 255);
    doc.text('Grand Total', MARGIN + 4, y + 12);
    doc.text(
        Math.round(grandTotal).toLocaleString(),
        MARGIN + COL_W - 4, y + 12, { align: 'right' }
    );

    doc.save('client-aging-{{ now()->format("Y-m-d") }}.pdf');
}
</script>

<script>
// ── Charts ────────────────────────────────────────────────────────────────────
(() => {
    const data = @json($chartData);

    const palette = {
        blue:      'rgba(13,110,253,0.9)',
        blueSoft:  'rgba(13,110,253,0.25)',
        green:     'rgba(25,135,84,0.9)',
        greenSoft: 'rgba(25,135,84,0.25)',
    };

    const elMonthly = document.getElementById('chartMonthly');
    if (elMonthly) new Chart(elMonthly, {
        type: 'line',
        data: {
            labels: data.monthly.labels,
            datasets: [
                { label: 'Invoiced (USD)',  data: data.monthly.invoiced,   borderColor: palette.blue,  backgroundColor: palette.blueSoft,  tension: 0.25, fill: true },
                { label: 'Collected (USD)', data: data.monthly.collected,  borderColor: palette.green, backgroundColor: palette.greenSoft, tension: 0.25, fill: true },
            ]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom' } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() } } }
        }
    });

    const elCountry = document.getElementById('chartCountry');
    if (elCountry) new Chart(elCountry, {
        type: 'doughnut',
        data: {
            labels: data.country.labels,
            datasets: [{
                data: data.country.values,
                backgroundColor: [
                    'rgba(13,110,253,.85)','rgba(25,135,84,.85)','rgba(255,193,7,.85)','rgba(220,53,69,.85)',
                    'rgba(111,66,193,.85)','rgba(32,201,151,.85)','rgba(13,202,240,.85)','rgba(108,117,125,.85)',
                    'rgba(255,99,132,.75)','rgba(54,162,235,.75)','rgba(255,159,64,.75)','rgba(153,102,255,.75)',
                ],
                borderWidth: 0
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    const elStatus = document.getElementById('chartStatus');
    if (elStatus) new Chart(elStatus, {
        type: 'bar',
        data: {
            labels: data.status.labels,
            datasets: [{ label: 'Invoices', data: data.status.values, backgroundColor: 'rgba(108,117,125,.55)', borderColor: 'rgba(108,117,125,.9)', borderWidth: 1 }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });

    const elTop = document.getElementById('chartTopOutstanding');
    if (elTop) new Chart(elTop, {
        type: 'bar',
        data: {
            labels: data.topOutstanding.labels,
            datasets: [{ label: 'Receivable (USD)', data: data.topOutstanding.values, backgroundColor: 'rgba(220,53,69,.55)', borderColor: 'rgba(220,53,69,.9)', borderWidth: 1 }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { maxRotation: 45, minRotation: 0 } },
                y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString() } }
            }
        }
    });
})();
</script>
@endsection