<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ ucfirst($reportType) }} Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #007bff;
            margin: 0;
        }
        .header p {
            margin: 5px 0;
            color: #6c757d;
        }
        .content {
            background: white;
            padding: 20px;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        .metrics {
            display: flex;
            justify-content: space-around;
            margin: 20px 0;
        }
        .metric {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            margin: 0 5px;
        }
        .metric-value {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
        }
        .metric-label {
            font-size: 14px;
            color: #6c757d;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #dee2e6;
            font-size: 12px;
            color: #6c757d;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 10px 5px;
        }
        .btn:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ ucfirst($reportType) }} Report</h1>
        <p><strong>Period:</strong> {{ $period }} days</p>
        <p><strong>Generated:</strong> {{ now()->format('F j, Y \a\t g:i A') }}</p>
        <p><strong>Report ID:</strong> {{ strtoupper(uniqid()) }}</p>
    </div>

    <div class="content">
        <p>{{ $message }}</p>

        <h3>Key Metrics</h3>
        <div class="metrics">
            <div class="metric">
                <div class="metric-value">{{ $reportData['total_tickets'] ?? 0 }}</div>
                <div class="metric-label">Total Tickets</div>
            </div>
            <div class="metric">
                <div class="metric-value">{{ $reportData['resolved_tickets'] ?? 0 }}</div>
                <div class="metric-label">Resolved</div>
            </div>
            <div class="metric">
                <div class="metric-value">{{ $reportData['resolution_rate'] ?? 0 }}%</div>
                <div class="metric-label">Resolution Rate</div>
            </div>
        </div>

        @if($reportType === 'executive')
        <h3>Executive Summary</h3>
        <p>This executive summary provides high-level insights into the Atty Management  module's performance over the last {{ $period }} days.</p>
        <ul>
            <li><strong>Resolution Rate:</strong> {{ $reportData['resolution_rate'] ?? 0 }}% of tickets were successfully resolved</li>
            <li><strong>Average Resolution Time:</strong> {{ $reportData['avg_resolution_time'] ?? 0 }} hours</li>
            <li><strong>Active Users:</strong> {{ $reportData['active_users'] ?? 0 }} users created tickets</li>
            <li><strong>Overdue Tickets:</strong> {{ $reportData['overdue_tickets'] ?? 0 }} tickets require immediate attention</li>
        </ul>
        @endif

        @if($reportType === 'operational')
        <h3>Operational Metrics</h3>
        <p>Detailed operational performance metrics for the Atty Management  module.</p>
        <ul>
            <li><strong>Ticket Volume:</strong> {{ $reportData['total_tickets'] ?? 0 }} tickets processed</li>
            <li><strong>Resolution Rate:</strong> {{ $reportData['resolution_rate'] ?? 0 }}% success rate</li>
            <li><strong>Average Response Time:</strong> {{ $reportData['avg_response_time'] ?? 0 }} hours</li>
            <li><strong>Process Efficiency:</strong> {{ $reportData['process_efficiency'] ?? 0 }}%</li>
        </ul>
        @endif

        @if($reportType === 'technical')
        <h3>Technical Health</h3>
        <p>System performance and technical metrics for the Atty Management  module.</p>
        <ul>
            <li><strong>System Uptime:</strong> {{ $reportData['system_uptime'] ?? 99 }}%</li>
            <li><strong>Data Quality:</strong> {{ $reportData['data_quality'] ?? 95 }}%</li>
            <li><strong>Security Score:</strong> {{ $reportData['security_score'] ?? 88 }}%</li>
            <li><strong>Compliance Rate:</strong> {{ $reportData['compliance_rate'] ?? 92 }}%</li>
        </ul>
        @endif

        @if($reportType === 'financial')
        <h3>Financial Analysis</h3>
        <p>Cost analysis and financial performance metrics.</p>
        <ul>
            <li><strong>Total Cost:</strong> ${{ number_format($reportData['total_cost'] ?? 0, 2) }}</li>
            <li><strong>Cost per Ticket:</strong> ${{ number_format($reportData['cost_per_ticket'] ?? 0, 2) }}</li>
            <li><strong>ROI:</strong> {{ $reportData['roi'] ?? 0 }}%</li>
            <li><strong>Savings:</strong> ${{ number_format($reportData['savings'] ?? 0, 2) }}</li>
        </ul>
        @endif

        @if($reportType === 'quality')
        <h3>Quality Assurance</h3>
        <p>Quality metrics and compliance analysis.</p>
        <ul>
            <li><strong>Overall Quality:</strong> {{ $reportData['overall_quality'] ?? 85 }}%</li>
            <li><strong>User Satisfaction:</strong> {{ $reportData['user_satisfaction'] ?? 90 }}%</li>
            <li><strong>Process Compliance:</strong> {{ $reportData['process_compliance'] ?? 88 }}%</li>
            <li><strong>Documentation Quality:</strong> {{ $reportData['documentation_quality'] ?? 92 }}%</li>
        </ul>
        @endif

        <p><strong>Note:</strong> A detailed PDF report is attached to this email with comprehensive analysis and charts.</p>
    </div>

    <div class="footer">
        <p>This report was generated by the Atty Management  Module on {{ now()->format('F j, Y \a\t g:i A') }}.</p>
        <p>For questions or support, please contact the system administrator.</p>
    </div>
</body>
</html>
