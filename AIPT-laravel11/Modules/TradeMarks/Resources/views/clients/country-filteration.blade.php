<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Country Filtration - AIP&T</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Select2 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />

    <style>
        :root {
            --primary-color: #0ea5e9;
            --primary-dark: #0284c7;
            --secondary-color: #64748b;
            --success-color: #22c55e;
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: #1e293b;
            --bg-card-hover: #334155;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --border-color: #334155;
            --accent-gradient: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 50%, #14b8a6 100%);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--text-primary);
            background: var(--bg-primary);
            min-height: 100vh;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background:
                radial-gradient(circle at 0% 0%, rgba(14, 165, 233, 0.15) 0%, transparent 50%),
                radial-gradient(circle at 100% 100%, rgba(20, 184, 166, 0.15) 0%, transparent 50%),
                var(--bg-primary);
            z-index: -1;
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
            position: relative;
            z-index: 1;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 3rem;
            padding: 3rem 2rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .dashboard-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--accent-gradient);
        }

        .dashboard-title {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: -1px;
        }

        .dashboard-subtitle {
            font-size: 1.1rem;
            color: var(--text-secondary);
        }

        .filter-section {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 2.5rem;
            border-radius: 24px;
            margin-bottom: 2rem;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            position: relative;
        }

        .filter-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--accent-gradient);
            border-radius: 24px 24px 0 0;
        }

        .filter-title {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            padding: 2rem;
            border-radius: 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--accent-gradient);
        }

        .stat-card:hover {
            transform: translateY(-6px);
            background: var(--bg-card-hover);
            border-color: var(--primary-color);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 0.95rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .clients-table {
            background: #ffffff;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .table-header {
            background: linear-gradient(135deg, #0ea5e9 0%, #06b6d4 50%, #14b8a6 100%);
            color: white;
            padding: 1.5rem 1.5rem;
        }

        .table-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin: 0;
        }

        .table th {
            background-color: #f1f5f9;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 700;
            color: #1e293b;
            padding: 1rem;
        }

        .table td {
            border-bottom: 1px solid #e2e8f0;
            padding: 1rem;
            vertical-align: middle;
        }

        .table tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        .table tbody tr:hover {
            background: #e0f2fe;
            transform: translateX(4px);
        }

        .loading-spinner {
            display: none;
            text-align: center;
            padding: 3rem 2rem;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-bottom: 2rem;
        }

        .spinner-border {
            width: 3rem;
            height: 3rem;
            border-width: 4px;
            border-color: var(--primary-color);
            border-right-color: transparent;
        }

        .no-data {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }

        .form-label {
            color: var(--text-primary);
        }

        .btn-primary {
            background: var(--accent-gradient);
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1.75rem;
            font-weight: 700;
            box-shadow: 0 4px 20px rgba(14, 165, 233, 0.4);
        }

        .select2-container--bootstrap-5 .select2-selection--single {
            height: 48px !important;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            background: var(--bg-secondary);
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            line-height: 46px;
            padding-left: 16px;
            color: var(--text-primary);
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }

            .dashboard-title {
                font-size: 2.2rem;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Header -->
        <div class="dashboard-header">
            <h1 class="dashboard-title">
                <i class="fas fa-filter-circle-dollar"></i>
                Country Filtration
            </h1>
            <p class="dashboard-subtitle">
                View all clients and trademarks registered in a specific country
            </p>
            <div class="mt-3">
                <span class="badge bg-light text-dark fs-6">
                    <i class="fas fa-info-circle"></i>
                    Selected country: <strong id="selectedCountry">None</strong>
                </span>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="filter-title mb-0">
                    <i class="fas fa-globe"></i>
                    Filter by Country
                </h3>
                <div class="badge bg-primary fs-6">
                    <i class="fas fa-lightbulb"></i>
                    Choose a country to load results
                </div>
            </div>

            <form id="countryFilterForm">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="countrySelect" class="form-label fw-bold">
                            <i class="fas fa-flag"></i>
                            Select Country
                        </label>
                        <select id="countrySelect" name="country_id" class="form-select form-select-lg">
                            <option value="">-- Select Country --</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}"
                                        data-name="{{ $country->country_name }}">
                                    {{ $country->country_name }} ({{ $country->code }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">
                            <i class="fas fa-circle-info text-warning"></i>
                            Results show clients whose trademarks are filed in the selected country.
                        </div>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-magnifying-glass"></i>
                            Load Data
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Loading -->
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-3 mb-0">
                Fetching filtration data...
            </p>
        </div>

        <!-- Stats -->
        <div class="stats-grid" id="statsGrid" style="display: none;">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number" id="totalTrademarks">0</div>
                        <div class="stat-label">Total Trademarks in Country</div>
                    </div>
                    <div class="text-end">
                        <i class="fas fa-trademark fa-3x text-info"></i>
                    </div>
                </div>
            </div>
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number" id="totalClients">0</div>
                        <div class="stat-label">Clients with Trademarks in Country</div>
                    </div>
                    <div class="text-end">
                        <i class="fas fa-users fa-3x text-success"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="clients-table">
            <div class="table-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="table-title mb-0">
                        <i class="fas fa-table"></i>
                        Clients & Trademarks by Country
                    </h3>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-light" id="exportExcelBtn" title="Export to Excel">
                            <i class="fas fa-file-excel text-success"></i> Excel
                        </button>
                        <button type="button" class="btn btn-sm btn-light" id="exportPdfBtn" title="Export to PDF">
                            <i class="fas fa-file-pdf text-danger"></i> PDF
                        </button>
                        <button type="button" class="btn btn-sm btn-light" id="exportCsvBtn" title="Export to CSV">
                            <i class="fas fa-file-csv text-primary"></i> CSV
                        </button>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Total Trademarks</th>
                            <th>Trademark Names</th>
                        </tr>
                    </thead>
                    <tbody id="resultsBody">
                        <tr>
                            <td colspan="3" class="text-center text-muted">
                                <i class="fas fa-arrow-up-long me-2"></i>
                                Select a country and click "Load Data" to start.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- No data -->
        <div class="no-data" id="noDataMessage" style="display: none;">
            <i class="fas fa-inbox fa-3x mb-3"></i>
            <h4>No Data Found</h4>
            <p>No trademarks were found for the selected country.</p>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- SheetJS for Excel export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <!-- jsPDF for PDF export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <!-- jsPDF AutoTable for PDF tables -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

    <script>
        $(document).ready(function () {
            let currentFiltrationData = [];
            // Enhance select
            $('#countrySelect').select2({
                theme: 'bootstrap-5',
                placeholder: 'Search and select a country...',
                allowClear: true,
                width: '100%'
            });

            $('#countryFilterForm').on('submit', function (e) {
                e.preventDefault();
                loadCountryData();
            });

            function showLoading(show) {
                if (show) {
                    $('#loadingSpinner').show();
                    $('#statsGrid').hide();
                    $('#noDataMessage').hide();
                } else {
                    $('#loadingSpinner').hide();
                }
            }

            function loadCountryData() {
                const countryId = $('#countrySelect').val();
                const selectedOption = $('#countrySelect option:selected');
                const countryName = selectedOption.data('name') || 'None';

                $('#selectedCountry').text(countryName);

                if (!countryId) {
                    $('#resultsBody').html(
                        '<tr><td colspan="3" class="text-center text-muted">Please select a country first.</td></tr>'
                    );
                    $('#statsGrid').hide();
                    $('#noDataMessage').hide();
                    return;
                }

                showLoading(true);

                $.ajax({
                    url: "{{ route('clients.country.filteration.data') }}",
                    type: "GET",
                    data: {
                        country_id: countryId
                    },
                    success: function (response) {
                        showLoading(false);

                        if (!response || !response.success) {
                            $('#resultsBody').html(
                                '<tr><td colspan="3" class="text-center text-danger">Failed to load data.</td></tr>'
                            );
                            $('#statsGrid').hide();
                            return;
                        }

                        const clients = response.clients || [];
                        currentFiltrationData = clients;

                        // Update stats
                        $('#totalTrademarks').text(response.total_trademarks || 0);
                        $('#totalClients').text(clients.length);

                        if (clients.length === 0) {
                            $('#resultsBody').html(
                                '<tr><td colspan="3" class="text-center text-muted">No data found for this country.</td></tr>'
                            );
                            $('#statsGrid').show();
                            $('#noDataMessage').show();
                            return;
                        }

                        $('#noDataMessage').hide();
                        $('#statsGrid').show();

                        let html = '';
                        clients.forEach(function (row) {
                            const clientName = row.client_name || 'N/A';
                            const totalMarks = row.total_trademarks || 0;
                            const trademarks = row.trademark_names || '';

                            html += `
                                <tr>
                                    <td>${clientName}</td>
                                    <td>${totalMarks}</td>
                                    <td>${trademarks}</td>
                                </tr>
                            `;
                        });

                        $('#resultsBody').html(html);
                    },
                    error: function () {
                        showLoading(false);
                        $('#resultsBody').html(
                            '<tr><td colspan="3" class="text-center text-danger">An error occurred while loading data.</td></tr>'
                        );
                        $('#statsGrid').hide();
                    }
                });
            }
            // Export buttons
            $('#exportCsvBtn').on('click', function () {
                exportFiltration('csv');
            });

            $('#exportExcelBtn').on('click', function () {
                exportFiltration('excel');
            });

            $('#exportPdfBtn').on('click', function () {
                exportFiltration('pdf');
            });

            function exportFiltration(format = 'csv') {
                if (!currentFiltrationData || currentFiltrationData.length === 0) {
                    alert('No data to export. Please load a country first.');
                    return;
                }

                const selectedText = $('#countrySelect option:selected').text() || 'Selected Country';
                const countrySlug = selectedText.replace(/[^a-zA-Z0-9]/g, '_').toLowerCase();
                const fileName = `country_filtration_${countrySlug}_${new Date().toISOString().split('T')[0]}`;

                switch (format) {
                    case 'excel':
                        exportFiltrationToExcel(currentFiltrationData, fileName);
                        break;
                    case 'pdf':
                        exportFiltrationToPDF(currentFiltrationData, fileName, selectedText);
                        break;
                    case 'csv':
                    default:
                        exportFiltrationToCSV(currentFiltrationData, fileName);
                        break;
                }
            }

            function exportFiltrationToCSV(data, fileName) {
                try {
                    let csvContent = "Client Name,Total Trademarks,Trademark Names\n";
                    data.forEach(row => {
                        const clientName = (row.client_name || '').replace(/"/g, '""');
                        const total = row.total_trademarks || 0;
                        const names = (row.trademark_names || '').replace(/"/g, '""');
                        csvContent += `"${clientName}","${total}","${names}"\n`;
                    });

                    const element = document.createElement('a');
                    const file = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    element.href = URL.createObjectURL(file);
                    element.download = `${fileName}.csv`;
                    document.body.appendChild(element);
                    element.click();
                    document.body.removeChild(element);
                } catch (error) {
                    alert('Error exporting CSV: ' + error.message);
                }
            }

            function exportFiltrationToExcel(data, fileName) {
                try {
                    if (typeof XLSX === 'undefined') {
                        throw new Error('XLSX library not loaded');
                    }

                    const excelData = [
                        ['Client Name', 'Total Trademarks', 'Trademark Names']
                    ];

                    data.forEach(row => {
                        excelData.push([
                            row.client_name || '',
                            row.total_trademarks || 0,
                            row.trademark_names || ''
                        ]);
                    });

                    const wb = XLSX.utils.book_new();
                    const ws = XLSX.utils.aoa_to_sheet(excelData);

                    ws['!cols'] = [
                        { width: 30 },
                        { width: 18 },
                        { width: 80 }
                    ];

                    XLSX.utils.book_append_sheet(wb, ws, 'Country Filtration');
                    XLSX.writeFile(wb, `${fileName}.xlsx`);
                } catch (error) {
                    alert('Error exporting Excel: ' + error.message);
                }
            }

            function exportFiltrationToPDF(data, fileName, title) {
                try {
                    if (typeof window.jspdf === 'undefined') {
                        throw new Error('jsPDF library not loaded');
                    }

                    const { jsPDF } = window.jspdf;
                    const doc = new jsPDF();

                    doc.setFontSize(16);
                    doc.text(title || 'Country Filtration', 14, 22);
                    doc.setFontSize(10);
                    doc.text(`Generated on: ${new Date().toLocaleDateString()}`, 14, 30);

                    const tableData = data.map(row => [
                        (row.client_name || '').substring(0, 40),
                        (row.total_trademarks || 0).toString(),
                        (row.trademark_names || '').substring(0, 80)
                    ]);

                    doc.autoTable({
                        head: [['Client Name', 'Total Trademarks', 'Trademark Names']],
                        body: tableData,
                        startY: 40,
                        styles: {
                            fontSize: 9,
                            cellPadding: 2
                        },
                        headStyles: {
                            fillColor: [14, 165, 233],
                            textColor: 255,
                            fontStyle: 'bold'
                        },
                        alternateRowStyles: {
                            fillColor: [245, 245, 245]
                        },
                        columnStyles: {
                            0: { cellWidth: 50 },
                            1: { cellWidth: 25 },
                            2: { cellWidth: 110 }
                        }
                    });

                    doc.save(`${fileName}.pdf`);
                } catch (error) {
                    alert('Error exporting PDF: ' + error.message);
                }
            }
        });
    </script>
</body>
</html>