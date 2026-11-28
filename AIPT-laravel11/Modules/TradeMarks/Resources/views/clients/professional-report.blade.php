<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Client Report - {{ $client_name[0]->client_name ?? 'Client' }}</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --light-bg: #f8fafc;
            --border-color: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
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
            background-color: #ffffff;
        }

        .report-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
            background: white;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .report-header {
            text-align: center;
            margin-bottom: 3rem;
            padding-bottom: 2rem;
            border-bottom: 3px solid var(--primary-color);
        }

        .report-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .report-subtitle {
            font-size: 1.1rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
        }

        .report-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--light-bg);
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .meta-item i {
            color: var(--primary-color);
        }

        .client-info {
            background: linear-gradient(135deg, var(--primary-color), #3b82f6);
            color: white;
            padding: 2rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .client-info h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .client-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
        }

        .client-detail-item {
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 8px;
            backdrop-filter: blur(10px);
        }

        .client-detail-label {
            font-size: 0.875rem;
            opacity: 0.8;
            margin-bottom: 0.25rem;
        }

        .client-detail-value {
            font-size: 1rem;
            font-weight: 500;
        }

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        @media (min-width: 768px) {
            .summary-cards {
                grid-template-columns: 1fr;
                max-width: 300px;
                margin: 0 auto 2rem auto;
            }
        }

        .summary-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-color);
            transition: transform 0.2s ease;
        }

        .summary-card:hover {
            transform: translateY(-2px);
        }

        .summary-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.5rem;
            color: white;
        }

        .summary-card-icon.primary { background: var(--primary-color); }
        .summary-card-icon.success { background: var(--success-color); }
        .summary-card-icon.warning { background: var(--warning-color); }
        .summary-card-icon.danger { background: var(--danger-color); }

        .summary-card-title {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .summary-card-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .trademarks-section {
            margin-bottom: 2rem;
        }

        .section-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 2px solid var(--border-color);
        }

        .section-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--text-primary);
        }

        .section-icon {
            width: 40px;
            height: 40px;
            background: var(--primary-color);
            color: white;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .trademark-table {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--light-bg);
            border: none;
            padding: 1rem;
            font-weight: 600;
            color: var(--text-primary);
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            padding: 1rem;
            border: none;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: var(--light-bg);
        }

        .trademark-logo {
            width: 60px;
            height: 60px;
            object-fit: contain;
            border: 2px solid var(--border-color);
            border-radius: 8px;
            background: white;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
            text-align: center;
            min-width: 100px;
            display: inline-block;
        }

        .reference-number {
            font-family: 'Courier New', monospace;
            font-weight: 600;
            color: var(--primary-color);
        }

        .date-field {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }

        .reference-info {
            min-width: 120px;
        }

        .trademark-details {
            min-width: 150px;
        }

        .date-info {
            min-width: 120px;
        }

        .badge {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }

        .table th {
            font-size: 0.875rem;
            white-space: nowrap;
            vertical-align: middle;
        }

        .table td {
            font-size: 0.875rem;
            vertical-align: middle;
        }

        .sticky-top {
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .footer {
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px solid var(--border-color);
            text-align: center;
            color: var(--text-secondary);
        }

        .footer-logo {
            width: 120px;
            height: auto;
            margin-bottom: 1rem;
        }

        /* Print Styles */
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                color-adjust: exact !important;
            }
            
            body {
                background: white !important;
                font-size: 12px !important;
                line-height: 1.3 !important;
            }
            
            .report-container {
                box-shadow: none !important;
                padding: 0 !important;
                max-width: none !important;
                margin: 0 !important;
            }
            
            .report-header {
                margin-bottom: 1rem !important;
                padding-bottom: 1rem !important;
            }
            
            .report-title {
                font-size: 1.5rem !important;
            }
            
            .client-info {
                margin-bottom: 1rem !important;
                padding: 1rem !important;
            }
            
            .summary-cards {
                break-inside: avoid;
                margin-bottom: 1rem !important;
                display: grid !important;
                grid-template-columns: repeat(4, 1fr) !important;
                gap: 0.5rem !important;
            }
            
            .summary-card {
                padding: 0.5rem !important;
                margin: 0 !important;
            }
            
            .summary-card-value {
                font-size: 1.2rem !important;
            }
            
            .trademark-table {
                break-inside: avoid;
                margin-bottom: 1rem !important;
            }
            
            .table-responsive {
                max-height: none !important;
                overflow: visible !important;
            }
            
            .table {
                width: 100% !important;
                font-size: 10px !important;
                border-collapse: collapse !important;
                table-layout: fixed !important;
            }
            
            .table th:nth-child(1) { width: 3% !important; }
            .table th:nth-child(2) { width: 6% !important; }
            .table th:nth-child(3) { width: 12% !important; }
            .table th:nth-child(4) { width: 15% !important; }
            .table th:nth-child(5) { width: 8% !important; }
            .table th:nth-child(6) { width: 10% !important; }
            .table th:nth-child(7) { width: 10% !important; }
            .table th:nth-child(8) { width: 12% !important; }
            .table th:nth-child(9) { width: 6% !important; }
            .table th:nth-child(10) { width: 8% !important; }
            .table th:nth-child(11) { width: 8% !important; }
            .table th:nth-child(12) { width: 5% !important; }
            
            .table td:nth-child(1) { width: 3% !important; }
            .table td:nth-child(2) { width: 6% !important; }
            .table td:nth-child(3) { width: 12% !important; }
            .table td:nth-child(4) { width: 15% !important; }
            .table td:nth-child(5) { width: 8% !important; }
            .table td:nth-child(6) { width: 10% !important; }
            .table td:nth-child(7) { width: 10% !important; }
            .table td:nth-child(8) { width: 12% !important; }
            .table td:nth-child(9) { width: 6% !important; }
            .table td:nth-child(10) { width: 8% !important; }
            .table td:nth-child(11) { width: 8% !important; }
            .table td:nth-child(12) { width: 5% !important; }
            
            .table th,
            .table td {
                padding: 4px 2px !important;
                border: 1px solid #ddd !important;
                vertical-align: top !important;
                word-wrap: break-word !important;
                overflow: hidden !important;
            }
            
            .table th {
                background: #f8f9fa !important;
                font-weight: bold !important;
                font-size: 9px !important;
                text-align: center !important;
            }
            
            .table tbody tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            
            .table tbody tr:nth-child(even) {
                background: #f9f9f9 !important;
            }
            
            .trademark-logo {
                width: 30px !important;
                height: 30px !important;
            }
            
            .status-badge {
                padding: 2px 4px !important;
                font-size: 8px !important;
                border-radius: 3px !important;
                min-width: auto !important;
            }
            
            .badge {
                font-size: 8px !important;
                padding: 1px 3px !important;
            }
            
            .reference-number {
                font-size: 9px !important;
            }
            
            .date-field {
                font-size: 8px !important;
            }
            
            .sticky-top {
                position: static !important;
            }
            
            .footer {
                margin-top: 1rem !important;
                padding-top: 1rem !important;
                font-size: 10px !important;
            }
            
            /* Hide print button */
            .btn {
                display: none !important;
            }
            
            @page {
                margin: 0.5cm;
                size: A4 landscape;
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .report-container {
                padding: 1rem;
            }
            
            .report-title {
                font-size: 2rem;
            }
            
            .client-details {
                grid-template-columns: 1fr;
            }
            
            .summary-cards {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .report-meta {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .summary-cards {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <!-- Report Header -->
        <div class="report-header">
            <h1 class="report-title">
                <i class="fas fa-chart-line"></i>
                Professional Client Report
            </h1>
            <p class="report-subtitle">Comprehensive Trademark Portfolio Analysis</p>
            
            <div class="report-meta">
                <div class="meta-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Generated: {{ $generated_at ?? now()->format('F d, Y \a\t H:i') }}</span>
                </div>
                <div class="meta-item">
                    <i class="fas fa-user"></i>
                    <span>Generated by: {{ $generated_by ?? 'System' }}</span>
                </div>
                @if(!empty($from) && !empty($to))
                <div class="meta-item">
                    <i class="fas fa-calendar-range"></i>
                    <span>Period: {{ $from }} to {{ $to }}</span>
                </div>
                @endif
            </div>
        </div>

        <!-- Client Information -->
        <div class="client-info">
            <h3>
                <i class="fas fa-building"></i>
                Client Information
            </h3>
            <div class="client-details">
                <div class="client-detail-item">
                    <div class="client-detail-label">Client Name</div>
                    <div class="client-detail-value">{{ $client_name[0]->client_name ?? 'N/A' }}</div>
                </div>
                <div class="client-detail-item">
                    <div class="client-detail-label">Client ID</div>
                    <div class="client-detail-value">#{{ $client_name[0]->id ?? 'N/A' }}</div>
                </div>
                <div class="client-detail-item">
                    <div class="client-detail-label">Country</div>
                    <div class="client-detail-value">{{ $client_country ?? 'N/A' }}</div>
                </div>
                <div class="client-detail-item">
                    <div class="client-detail-label">Client Type</div>
                    <div class="client-detail-value">{{ $client_type ?? 'N/A' }}</div>
                </div>
            </div>
        </div>

        <!-- Summary Statistics -->
        <div class="summary-cards">
            <div class="summary-card">
                <div class="summary-card-icon primary">
                    <i class="fas fa-trademark"></i>
                </div>
                <div class="summary-card-title">Total Trademarks</div>
                <div class="summary-card-value">{{ $count ?? 0 }}</div>
            </div>
            
        </div>

        <!-- Trademarks Section -->
        <div class="trademarks-section">
            <div class="section-header">
                <div class="section-icon">
                    <i class="fas fa-list"></i>
                </div>
                <h2 class="section-title">Trademark Portfolio</h2>
            </div>

            @if(!empty($trademarkstkts) && $trademarkstkts->count() > 0)
            <div class="trademark-table">
                <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-hover">
                        <thead class="sticky-top" style="background: var(--light-bg);">
                            <tr>
                                <th style="width: 3%;">#</th>
                                <th style="width: 6%;">Logo</th>
                                <th style="width: 12%;">References</th>
                                <th style="width: 15%;">Trademark Details</th>
                                <th style="width: 8%;">Procedure</th>
                                <th style="width: 10%;">Applicant</th>
                                <th style="width: 10%;">Status</th>
                                <th style="width: 12%;">Dates</th>
                                <th style="width: 6%;">Country</th>
                                <th style="width: 8%;">Associate</th>
                                <th style="width: 8%;">Assigned To</th>
                                <th style="width: 5%;">Class</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($trademarkstkts as $index => $trademark)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>
                                    @if(!empty($trademark->img_paths))
                                        <img src="https://aipterp.com/public/TradeMarksLogo/{{ $trademark->img_paths }}" 
                                             class="trademark-logo" 
                                             alt="Trademark Logo"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="trademark-logo" style="display: none; align-items: center; justify-content: center; background: #f8f9fa; color: #6c757d;">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    @else
                                        <div class="trademark-logo" style="display: flex; align-items: center; justify-content: center; background: #f8f9fa; color: #6c757d;">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="reference-info">
                                        <div class="reference-number">{{ $trademark->aiptref ?? 'N/A' }}</div>
                                        @if(!empty($trademark->clientref))
                                            <small class="text-muted">Client: {{ $trademark->clientref }}</small>
                                        @endif
                                        @if(!empty($trademark->register_no))
                                            <br><small class="text-muted">Reg: {{ $trademark->register_no }}</small>
                                        @endif
                                        @if(!empty($trademark->filing_no))
                                            <br><small class="text-muted">Filing: {{ $trademark->filing_no }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="trademark-details">
                                        <strong>{{ $trademark->trademark_name ?? 'N/A' }}</strong>
                                        @if(!empty($trademark->related_TKT))
                                            <br><small class="text-info">Related: {{ $trademark->related_TKT }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $procedure = DB::table('procedures')->where('id', $trademark->procedure_id)->first();
                                    @endphp
                                    <span class="badge bg-secondary">{{ $procedure->procedure_name ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    @php
                                        $applicant = DB::table('applicants')->where('id', $trademark->applicant_id)->first();
                                    @endphp
                                    {{ $applicant ? identity_label('applicant', $applicant->name, $applicant->code ?? null, $applicant->id) : 'N/A' }}
                                </td>
                                <td>
                                    @php
                                        $methode = DB::table('methodes')->where('id', $trademark->methode_id)->first();
                                        $statusColor = $methode->color ?? '#6c757d';
                                        $statusName = $methode->_methode_name ?? 'Unknown';
                                    @endphp
                                    <span class="status-badge" style="background-color: {{ $statusColor }}; color: {{ $statusColor == '#ffffff' || $statusColor == '#fff' ? '#000' : '#fff' }};">
                                        {{ $statusName }}
                                    </span>
                                </td>
                                <td>
                                    <div class="date-info">
                                        @if(!empty($trademark->filing_date))
                                            <div class="date-field">
                                                <strong>Filed:</strong> {{ \Carbon\Carbon::parse($trademark->filing_date)->format('M d, Y') }}
                                            </div>
                                        @endif
                                        @if(!empty($trademark->renewal_date))
                                            <div class="date-field">
                                                <strong>Renewal:</strong> {{ \Carbon\Carbon::parse($trademark->renewal_date)->format('M d, Y') }}
                                            </div>
                                        @endif
                                        @if(!empty($trademark->created_at))
                                            <div class="date-field">
                                                <strong>Created:</strong> {{ \Carbon\Carbon::parse($trademark->created_at)->format('M d, Y') }}
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @php
                                        $country = DB::table('countries')->where('id', $trademark->country_id)->first();
                                    @endphp
                                    <span class="badge bg-info">{{ $country->country_name ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    @php
                                        $associate = DB::table('associates')->where('id', $trademark->associate_id)->first();
                                    @endphp
                                    {{ $associate ? identity_label('associate', $associate->associate_name, $associate->code ?? null, $associate->id) : 'N/A' }}
                                </td>
                                <td>
                                    @php
                                        $assignedUser = DB::table('users')->where('id', $trademark->assigned_to)->first();
                                    @endphp
                                    {{ $assignedUser->name ?? 'N/A' }}
                                </td>
                                <td>
                                    @if(!empty($trademark->class))
                                        <span class="badge bg-warning">Class {{ $trademark->class }}</span>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @else
            <div class="text-center py-5">
                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">No Trademarks Found</h4>
                <p class="text-muted">No trademark tickets were found for this client in the specified criteria.</p>
            </div>
            @endif
        </div>

        <!-- Footer -->
        <div class="footer">
            <img src="https://aipterp.com/public/images/logo.png" alt="AIP&T Logo" class="footer-logo" onerror="this.style.display='none';">
            <p><strong>AIP&T - Intellectual Property Management System</strong></p>
            <p>This report was generated automatically by the system.</p>
            <p class="text-muted">© {{ date('Y') }} AIP&T. All rights reserved.</p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Print Functionality -->
    <script>
        // Auto-print functionality (optional)
        // window.onload = function() {
        //     window.print();
        // }
        
        // Print button functionality
        function printReport() {
            window.print();
        }
        
        // Add print button to page (optional)
        document.addEventListener('DOMContentLoaded', function() {
            const printButton = document.createElement('button');
            printButton.innerHTML = '<i class="fas fa-print"></i> Print Report';
            printButton.className = 'btn btn-primary position-fixed';
            printButton.style.cssText = 'top: 20px; right: 20px; z-index: 1000;';
            printButton.onclick = printReport;
            document.body.appendChild(printButton);
        });
    </script>
</body>
</html>
