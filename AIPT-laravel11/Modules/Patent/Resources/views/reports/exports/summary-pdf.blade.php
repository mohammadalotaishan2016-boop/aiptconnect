<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('Patent Transaction Summary Report') }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #333;
        }
        .header p {
            margin: 5px 0;
            color: #666;
        }
        .filters {
            background-color: #f8f9fa;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .filters h3 {
            margin-top: 0;
            color: #333;
        }
        .stats-grid {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .stats-row {
            display: table-row;
        }
        .stats-cell {
            display: table-cell;
            width: 25%;
            padding: 15px;
            text-align: center;
            border: 1px solid #ddd;
            background-color: #f8f9fa;
        }
        .stats-cell h3 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }
        .stats-cell p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 11px;
        }
        .section {
            margin-bottom: 30px;
        }
        .section h2 {
            color: #333;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .badge {
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-success {
            background-color: #28a745;
            color: white;
        }
        .badge-warning {
            background-color: #ffc107;
            color: #333;
        }
        .badge-info {
            background-color: #17a2b8;
            color: white;
        }
        .badge-danger {
            background-color: #dc3545;
            color: white;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('Patent Transaction Summary Report') }}</h1>
        <p>Generated on: {{ $generated_at->format('F d, Y \a\t H:i:s') }}</p>
        <p>{{ __('AIPT Patent Management System') }}</p>
    </div>

    @if(array_filter($filters))
    <div class="filters">
        <h3>{{ __('Applied Filters') }}</h3>
        <p><strong>{{ __('Date Range:') }}</strong> 
            {{ $filters['date_from'] ? \Carbon\Carbon::parse($filters['date_from'])->format('M d, Y') : 'All time' }} 
            to 
            {{ $filters['date_to'] ? \Carbon\Carbon::parse($filters['date_to'])->format('M d, Y') : 'Present' }}
        </p>
        @if($filters['status'])
        <p><strong>{{ __('Status:') }}</strong> {{ ucfirst($filters['status']) }}</p>
        @endif
        @if($filters['country'])
        <p><strong>{{ __('Country:') }}</strong> {{ $filters['country'] }}</p>
        @endif
    </div>
    @endif

    <div class="stats-grid">
        <div class="stats-row">
            <div class="stats-cell">
                <h3>{{ number_format($statistics['total_transactions']) }}</h3>
                <p>{{ __('Total Transactions') }}</p>
            </div>
            <div class="stats-cell">
                <h3>${{ number_format($statistics['total_amount_usd'], 2) }}</h3>
                <p>{{ __('Total Amount (USD)') }}</p>
            </div>
            <div class="stats-cell">
                <h3>${{ number_format($statistics['average_transaction'], 2) }}</h3>
                <p>{{ __('Average Transaction') }}</p>
            </div>
            <div class="stats-cell">
                <h3>{{ number_format($statistics['total_patents']) }}</h3>
                <p>{{ __('Total Patents') }}</p>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>{{ __('Status Distribution') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Status') }}</th>
                    <th class="text-right">{{ __('Count') }}</th>
                    <th class="text-right">{{ __('Percentage') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><span class="badge badge-warning">{{ __('Pending') }}</span></td>
                    <td class="text-right">{{ number_format($statistics['pending_transactions']) }}</td>
                    <td class="text-right">{{ $statistics['total_transactions'] > 0 ? number_format(($statistics['pending_transactions'] / $statistics['total_transactions']) * 100, 1) : 0 }}%</td>
                </tr>
                <tr>
                    <td><span class="badge badge-info">{{ __('Approved') }}</span></td>
                    <td class="text-right">{{ number_format($statistics['approved_transactions']) }}</td>
                    <td class="text-right">{{ $statistics['total_transactions'] > 0 ? number_format(($statistics['approved_transactions'] / $statistics['total_transactions']) * 100, 1) : 0 }}%</td>
                </tr>
                <tr>
                    <td><span class="badge badge-success">{{ __('Paid') }}</span></td>
                    <td class="text-right">{{ number_format($statistics['paid_transactions']) }}</td>
                    <td class="text-right">{{ $statistics['total_transactions'] > 0 ? number_format(($statistics['paid_transactions'] / $statistics['total_transactions']) * 100, 1) : 0 }}%</td>
                </tr>
                <tr>
                    <td><span class="badge badge-danger">{{ __('Rejected') }}</span></td>
                    <td class="text-right">{{ number_format($statistics['rejected_transactions']) }}</td>
                    <td class="text-right">{{ $statistics['total_transactions'] > 0 ? number_format(($statistics['rejected_transactions'] / $statistics['total_transactions']) * 100, 1) : 0 }}%</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Top Countries by Transaction Count') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Country') }}</th>
                    <th class="text-right">{{ __('Count') }}</th>
                    <th class="text-right">{{ __('Total Amount (USD)') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topCountries as $country)
                <tr>
                    <td>{{ $country->country ?? 'N/A' }}</td>
                    <td class="text-right">{{ number_format($country->count) }}</td>
                    <td class="text-right">${{ number_format($country->total_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Transaction Types') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Type') }}</th>
                    <th class="text-right">{{ __('Count') }}</th>
                    <th class="text-right">{{ __('Total Amount (USD)') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($transactionTypes as $type)
                <tr>
                    <td>{{ $type->transactionType->name ?? 'N/A' }}</td>
                    <td class="text-right">{{ number_format($type->count) }}</td>
                    <td class="text-right">${{ number_format($type->total_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Monthly Transaction Trends') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Month') }}</th>
                    <th class="text-right">{{ __('Count') }}</th>
                    <th class="text-right">{{ __('Total Amount (USD)') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyData as $month)
                <tr>
                    <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $month->month)->format('F Y') }}</td>
                    <td class="text-right">{{ number_format($month->count) }}</td>
                    <td class="text-right">${{ number_format($month->total_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="footer">
        <p>{{ __('This report was generated automatically by the AIPT Patent Management System') }}</p>
        <p>{{ __('For questions or support, please contact the system administrator') }}</p>
    </div>
</body>
</html>
