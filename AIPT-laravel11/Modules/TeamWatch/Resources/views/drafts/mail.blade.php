<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TeamWatch Drafts Export - {{ date('Y-m-d') }}</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f8f9fa;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 2.5em;
            font-weight: 300;
        }
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 1.1em;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 30px;
            background: #f8f9fa;
        }
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-left: 4px solid #667eea;
        }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #667eea;
            margin: 0;
        }
        .stat-label {
            color: #6c757d;
            margin: 5px 0 0 0;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .content {
            padding: 30px;
        }
        .section-title {
            color: #333;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
            margin: 30px 0 20px 0;
            font-size: 1.5em;
        }
        .drafts-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .drafts-table th {
            background: #667eea;
            color: white;
            padding: 15px 12px;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.85em;
            letter-spacing: 0.5px;
        }
        .drafts-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: top;
        }
        .drafts-table tr:hover {
            background-color: #f8f9fa;
        }
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .status-created { background: #e3f2fd; color: #1976d2; }
        .status-assigned { background: #fff3e0; color: #f57c00; }
        .status-rejected { background: #ffebee; color: #d32f2f; }
        .status-sent-to-client { background: #f3e5f5; color: #7b1fa2; }
        .status-client-responded { background: #e8f5e8; color: #388e3c; }
        .status-sent-to-litigation { background: #fff8e1; color: #fbc02d; }
        .export-buttons {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-top: 1px solid #e9ecef;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 0 10px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        .btn-primary {
            background: #667eea;
            color: white;
        }
        .btn-primary:hover {
            background: #5a6fd8;
            transform: translateY(-2px);
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-success:hover {
            background: #218838;
            transform: translateY(-2px);
        }
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        .btn-info:hover {
            background: #138496;
            transform: translateY(-2px);
        }
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
            font-style: italic;
        }
        .footer {
            background: #333;
            color: white;
            padding: 20px;
            text-align: center;
            font-size: 0.9em;
        }
        @media print {
            .export-buttons { display: none; }
            .btn { display: none; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>TeamWatch Drafts Report</h1>
            <p>Generated on {{ date('F j, Y \a\t g:i A') }}</p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">{{ $totalDrafts }}</div>
                <div class="stat-label">Total Drafts</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $completedDrafts }}</div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $pendingDrafts }}</div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $rejectedDrafts }}</div>
                <div class="stat-label">Rejected</div>
            </div>
        </div>

        <!-- Content -->
        <div class="content">
            <h2 class="section-title">All Drafts Data</h2>
            
            @if($drafts->count() > 0)
                <table class="drafts-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Applicant</th>
                            <th>Country</th>
                            <th>Related TKT</th>
                            <th>Status</th>
                            <th>Assigned To</th>
                            <th>Created Date</th>
                            <th>Class</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($drafts as $draft)
                        <tr>
                            <td><strong>#{{ $draft->id }}</strong></td>
                            <td>{{ $draft->Applicant ?? 'N/A' }}</td>
                            <td>{{ $draft->country_name ?? 'N/A' }}</td>
                            <td>{{ $draft->related_TKT ? 'TKT #' . $draft->related_TKT : 'N/A' }}</td>
                            <td>
                                <span class="status-badge status-{{ str_replace(' ', '-', strtolower($draft->status ?? 'created')) }}">
                                    {{ $draft->status ?? 'Created' }}
                                </span>
                            </td>
                            <td>{{ $draft->assigned_user_name ?? 'Unassigned' }}</td>
                            <td>{{ $draft->created_at ? \Carbon\Carbon::parse($draft->created_at)->format('M j, Y') : 'N/A' }}</td>
                            <td>
                                <span class="badge badge-secondary">{{ $draft->class ?? 'N/A' }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <div class="no-data">
                    <h3>No Drafts Found</h3>
                    <p>There are currently no drafts in the system.</p>
                </div>
            @endif

            <!-- Status Distribution -->
            @if($statusData->count() > 0)
                <h2 class="section-title">Status Distribution</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;">
                    @foreach($statusData as $status => $count)
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; text-align: center;">
                        <div style="font-size: 1.5em; font-weight: bold; color: #667eea;">{{ $count }}</div>
                        <div style="color: #6c757d; text-transform: capitalize;">{{ $status }}</div>
                    </div>
                    @endforeach
                </div>
            @endif

            <!-- Monthly Trends -->
            @if($monthlyData->count() > 0)
                <h2 class="section-title">Monthly Trends (Last 6 Months)</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0;">
                    @foreach($monthlyData->take(6) as $month => $count)
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 6px; text-align: center;">
                        <div style="font-size: 1.2em; font-weight: bold; color: #667eea;">{{ $count }}</div>
                        <div style="color: #6c757d;">{{ \Carbon\Carbon::parse($month . '-01')->format('M Y') }}</div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Export Buttons -->
        <div class="export-buttons">
            <button class="btn btn-primary" onclick="window.print()">
                📄 Print Report
            </button>
            <button class="btn btn-success" onclick="exportToPDF()">
                📊 Export to PDF
            </button>
            <button class="btn btn-info" onclick="exportToOFT()">
                📧 Export as .OFT
            </button>
            <a href="{{ route('tmw.drafts.index') }}" class="btn btn-primary">
                ← Back to Drafts
            </a>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>&copy; {{ date('Y') }} AIPT Law Firm - TeamWatch Module</p>
            <p>This report was generated automatically on {{ date('F j, Y \a\t g:i A') }}</p>
        </div>
    </div>

    <script>
        function exportToPDF() {
            // Create a new window for PDF generation
            const printWindow = window.open('', '_blank');
            const content = document.querySelector('.container').innerHTML;
            
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>TeamWatch Drafts Report - {{ date('Y-m-d') }}</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        .export-buttons { display: none; }
                        .btn { display: none; }
                    </style>
                </head>
                <body>
                    ${content}
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.print();
        }

        function exportToOFT() {
            // Create OFT content (Outlook Template format)
            let oftContent = `MIME-Version: 1.0
Content-Type: multipart/alternative; boundary="boundary123"

--boundary123
Content-Type: text/plain; charset="utf-8"
Content-Transfer-Encoding: 7bit

TEAMWATCH DRAFTS EXPORT
Generated on: {{ date('M j, Y \a\t g:i A') }}

@if($drafts->count() > 0)
@foreach($drafts as $draft)
Draft #{{ $draft->id }}
Applicant: {{ $draft->Applicant ?? 'N/A' }}
Country: {{ $draft->country_name ?? 'N/A' }}
Related TKT: {{ $draft->related_TKT ? 'TKT #' . $draft->related_TKT : 'N/A' }}
Status: {{ $draft->status ?? 'Created' }}
Assigned To: {{ $draft->assigned_user_name ?? 'Unassigned' }}
Created Date: {{ $draft->created_at ? \Carbon\Carbon::parse($draft->created_at)->format('M j, Y') : 'N/A' }}
Class: {{ $draft->class ?? 'N/A' }}
----------------------------------------
@endforeach
@endif

--boundary123
Content-Type: text/html; charset="utf-8"
Content-Transfer-Encoding: 7bit

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>TeamWatch Drafts Export</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { background: #2c3e50; color: white; padding: 20px; text-align: center; }
        .draft-item { border: 1px solid #ddd; margin: 10px 0; padding: 15px; border-radius: 5px; }
        .draft-id { font-weight: bold; color: #2c3e50; }
        .status-badge { padding: 4px 8px; border-radius: 3px; color: white; font-size: 12px; }
        .status-created { background: #3498db; }
        .status-pending { background: #f39c12; }
        .status-completed { background: #27ae60; }
        .status-rejected { background: #e74c3c; }
    </style>
</head>
<body>
    <div class="header">
        <h1>TeamWatch Drafts Export</h1>
        <p>Generated on: {{ date('M j, Y \a\t g:i A') }}</p>
    </div>
    
    @if($drafts->count() > 0)
        @foreach($drafts as $draft)
        <div class="draft-item">
            <div class="draft-id">Draft #{{ $draft->id }}</div>
            <p><strong>Applicant:</strong> {{ $draft->Applicant ?? 'N/A' }}</p>
            <p><strong>Country:</strong> {{ $draft->country_name ?? 'N/A' }}</p>
            <p><strong>Related TKT:</strong> {{ $draft->related_TKT ? 'TKT #' . $draft->related_TKT : 'N/A' }}</p>
            <p><strong>Status:</strong> <span class="status-badge status-{{ str_replace(' ', '-', strtolower($draft->status ?? 'created')) }}">{{ $draft->status ?? 'Created' }}</span></p>
            <p><strong>Assigned To:</strong> {{ $draft->assigned_user_name ?? 'Unassigned' }}</p>
            <p><strong>Created Date:</strong> {{ $draft->created_at ? \Carbon\Carbon::parse($draft->created_at)->format('M j, Y') : 'N/A' }}</p>
            <p><strong>Class:</strong> {{ $draft->class ?? 'N/A' }}</p>
        </div>
        @endforeach
    @else
        <p>No drafts found.</p>
    @endif
</body>
</html>

--boundary123--`;

            // Create and download file
            const blob = new Blob([oftContent], { type: 'application/vnd.ms-outlook' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'teamwatch-drafts-{{ date('Y-m-d') }}.oft';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }

        // Auto-refresh every 5 minutes
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
</body>
</html>
