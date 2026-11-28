@extends('feemanagement::layouts.master')

@section('title', 'Country Actions')

@section('content')

<div class="page-header">
    <h2>🌍 Country Actions</h2>
    <p class="text-muted">Click to open filtered advanced search</p>
</div>

{{-- Buttons --}}
<div class="d-flex gap-2 mb-3">

    <button class="btn btn-dark btn-sm" onclick="printTable()">
        🖨️ Print
    </button>

    <button class="btn btn-success btn-sm" onclick="exportExcel()">
        📊 Excel
    </button>

    <button class="btn btn-danger btn-sm" onclick="exportPDF()">
        📄 PDF
    </button>

</div>

<div class="card">
    <div class="card-body">

        <div class="table-responsive" style="max-height:600px; overflow:auto;">

            <table class="table table-hover" id="countryTable">

                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Country</th>
                        <th>Total Actions</th>
                        <th>Status</th>
                        <th>Open</th>
                    </tr>
                </thead>

                <tbody>

                @foreach($data as $i => $row)

                    <tr>
                        <td>{{ $i+1 }}</td>

                        <td>{{ $row->name }}</td>

                        <td>
                            <span class="badge"
                                  style="background: {{ $row->total_actions < 10 ? 'red' : 'green' }}">
                                {{ $row->total_actions }}
                            </span>
                        </td>

                        <td>
                            @if($row->total_actions < 10)
                                <span class="badge bg-danger">Low</span>
                            @else
                                <span class="badge bg-success">High</span>
                            @endif
                        </td>

                        <td>
                            <a href="{{ route('feemanagement.advanced-Search', [
                                'country_id' => $row->id,
                                'category_id' => 1
                            ]) }}"
                            class="btn btn-sm btn-primary">
View procedures                           </a>
                            @can('feemanagement-reports-view')
                                <a href="{{ route('feemanagement.reports.fee-schedule', ['country_id' => $row->id]) }}"
                                   class="btn btn-sm btn-outline-secondary">
                                    Export schedule
                                </a>
                            @endcan
                        </td>

                    </tr>

                @endforeach

                </tbody>

            </table>

        </div>

    </div>
</div>

{{-- PDF Libraries --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

<script>
function getTableClone() {
    let table = document.getElementById("countryTable").cloneNode(true);

    // remove last column (Open)
    for (let row of table.rows) {
        row.deleteCell(-1);
    }

    return table;
}

/* 🖨️ PRINT */
function printTable() {
    let tableHTML = getTableClone().outerHTML;

    let win = window.open('', '', 'width=900,height=700');

    win.document.write(`
        <html>
        <head>
            <title>Print</title>
            <style>
                table { width:100%; border-collapse: collapse; }
                th, td { border:1px solid #000; padding:8px; text-align:center; }
                th { background:#eee; }
            </style>
        </head>
        <body>
            ${tableHTML}
        </body>
        </html>
    `);

    win.document.close();
    win.print();
}

/* 📊 EXCEL */
function exportExcel() {
    let table = getTableClone();
    let html = table.outerHTML;

    let blob = new Blob([html], {
        type: "application/vnd.ms-excel"
    });

    let link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "countries.xls";
    link.click();
}

/* 📄 PDF */
function exportPDF() {
    const { jsPDF } = window.jspdf;
    let doc = new jsPDF();

    let table = document.getElementById("countryTable");

    let headers = [];
    let data = [];

    table.querySelectorAll("thead tr th").forEach((th, i, arr) => {
        if (i < arr.length - 1) headers.push(th.innerText);
    });

    table.querySelectorAll("tbody tr").forEach(tr => {
        let row = [];
        tr.querySelectorAll("td").forEach((td, i, arr) => {
            if (i < arr.length - 1) row.push(td.innerText);
        });
        data.push(row);
    });

    doc.autoTable({
        head: [headers],
        body: data
    });

    doc.save("countries.pdf");
}
</script>

@endsection