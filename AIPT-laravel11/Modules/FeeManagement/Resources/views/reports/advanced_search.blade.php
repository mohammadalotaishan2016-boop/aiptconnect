@extends('feemanagement::layouts.master')

@section('title', 'Advanced Fee Report')

@section('content')

<div class="container py-4">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold text-primary">
            📊 AIP&T Intellectual Property — Advanced Fee Report
        </h4>

        <div>
            <button id="printBtn" class="btn btn-outline-secondary btn-sm me-2">🖨️ Print</button>
            <button id="exportExcelBtn" class="btn btn-outline-success btn-sm me-2">⬇️ Excel</button>
            <button id="exportPdfBtn" class="btn btn-outline-danger btn-sm">📄 PDF</button>
        </div>
    </div>

    {{-- FILTERS --}}
    <form id="searchForm" class="row g-3 bg-light p-3 rounded shadow-sm">

        <div class="col-md-3">
            <label>Country</label>
            <select id="countrySelect" class="form-select select2">
                <option value="">All</option>
                @foreach(DB::table('pt_countries')->orderBy('name')->get() as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>Category</label>
            <select id="categorySelect" class="form-select select2">
                <option value="">All</option>
                @foreach(DB::table('fee_categories')->get() as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>Service</label>
            <select id="serviceSelect" class="form-select select2">
                <option value="">All</option>
                @foreach(DB::table('fee_types')->get() as $s)
                    <option value="{{ $s->id }}">{{ $s->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <label>Type</label>
            <select id="feeTypeSelect" class="form-select">
                <option value="both">Both</option>
                <option value="official">Official</option>
                <option value="attorney">Attorney</option>
            </select>
        </div>

        <div class="col-12">
            <button class="btn btn-primary w-100">🔍 Search</button>
        </div>

    </form>

    {{-- RESULTS --}}
    <div id="results" class="mt-4"></div>

</div>
@endsection


@section('scripts')

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>

<script>

$(function () {

    $('.select2').select2({ width: '100%' });

    const url = new URLSearchParams(window.location.search);

    const country = url.get('country_id');
    const category = url.get('category_id');

    if (country) $('#countrySelect').val(country).trigger('change');
    if (category) $('#categorySelect').val(category).trigger('change');

    if (country || category) {
        setTimeout(() => $('#searchForm').submit(), 500);
    }

    $('#searchForm').on('submit', function (e) {
        e.preventDefault();

        $('#results').html(`<div class="alert alert-info">⏳ Loading...</div>`);

        fetch("{{ route('feemanagement.search.advanced') }}", {
            method: "POST",
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                country_id: $('#countrySelect').val(),
                category_id: $('#categorySelect').val(),
                service_id: $('#serviceSelect').val(),
                fee_type: $('#feeTypeSelect').val()
            })
        })
        .then(r => r.json())
        .then(data => {

            if (!data.data.length) {
                $('#results').html(`<div class="alert alert-warning">No Data</div>`);
                return;
            }

            let html = `<div class="card"><div class="card-body">
                <table class="table table-bordered" id="reportTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Country</th>
                        <th>Category</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Type</th>
                    </tr>
                </thead>
                <tbody>`;

            let i = 1;
            data.data.forEach(r => {
                html += `
                <tr>
                    <td>${i++}</td>
                    <td>${r.country}</td>
                    <td>${r.category}</td>
                    <td>${r.service}</td>
                    <td>${r.amount} ${r.currency}</td>
                    <td>${r.fee_type}</td>
                </tr>`;
            });

            html += `</tbody></table></div></div>`;

            $('#results').html(html);
        });
    });

    function getTable() {
        return document.querySelector("#reportTable");
    }

    // PRINT
    $(document).on('click', '#printBtn', function () {

        let table = getTable();
        if (!table) return alert("No data");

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
            <body>${table.outerHTML}</body>
            </html>
        `);

        win.document.close();
        win.print();
    });

    // EXCEL
    $(document).on('click', '#exportExcelBtn', function () {

        let table = getTable();
        if (!table) return alert("No data");

        let wb = XLSX.utils.table_to_book(table, { sheet: "Report" });
        XLSX.writeFile(wb, "advanced_fee_report.xlsx");
    });

    // PDF
    $(document).on('click', '#exportPdfBtn', function () {

        let table = getTable();
        if (!table) return alert("No data");

        const { jsPDF } = window.jspdf;
        let doc = new jsPDF();

        doc.autoTable({
            html: table,
            styles: { halign: 'center' }
        });

        doc.save("advanced_fee_report.pdf");
    });

});

</script>

@endsection