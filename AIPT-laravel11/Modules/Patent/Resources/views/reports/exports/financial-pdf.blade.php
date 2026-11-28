<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('Patent Transaction Financial Report') }}</title>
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
        .badge-primary {
            background-color: #007bff;
            color: white;
        }
        .badge-info {
            background-color: #17a2b8;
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
        <h1>{{ __('Patent Transaction Financial Report') }}</h1>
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
                <h3>${{ number_format($financialStats['total_revenue'], 2) }}</h3>
                <p>{{ __('Total Revenue') }}</p>
            </div>
            <div class="stats-cell">
                <h3>${{ number_format($financialStats['pending_revenue'], 2) }}</h3>
                <p>{{ __('Pending Revenue') }}</p>
            </div>
            <div class="stats-cell">
                <h3>${{ number_format($financialStats['approved_revenue'], 2) }}</h3>
                <p>{{ __('Approved Revenue') }}</p>
            </div>
            <div class="stats-cell">
                <h3>${{ number_format($financialStats['average_transaction_value'], 2) }}</h3>
                <p>{{ __('Average Transaction') }}</p>
            </div>
        </div>
    </div>

    <div class="section">
        <h2>{{ __('Transaction Range') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Metric') }}</th>
                    <th class="text-right">{{ __('Amount (USD)') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ __('Highest Transaction') }}</td>
                    <td class="text-right">${{ number_format($financialStats['highest_transaction'], 2) }}</td>
                </tr>
                <tr>
                    <td>{{ __('Lowest Transaction') }}</td>
                    <td class="text-right">${{ number_format($financialStats['lowest_transaction'], 2) }}</td>
                </tr>
                <tr>
                    <td>{{ __('Rejected Amount') }}</td>
                    <td class="text-right">${{ number_format($financialStats['rejected_amount'], 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Currency Breakdown') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Currency') }}</th>
                    <th class="text-right">{{ __('Count') }}</th>
                    <th class="text-right">Total (USD)</th>
                    <th class="text-right">Total (Original)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($currencyBreakdown as $currency)
                <tr>
                    <td><strong>{{ $currency->currency }}</strong></td>
                    <td class="text-right">{{ number_format($currency->count) }}</td>
                    <td class="text-right">${{ number_format($currency->total_amount_usd, 2) }}</td>
                    <td class="text-right">{{ number_format($currency->total_amount_original, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Payment Methods') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Payment Method') }}</th>
                    <th class="text-right">{{ __('Count') }}</th>
                    <th class="text-right">{{ __('Total Amount (USD)') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($paymentMethodStats as $method)
                <tr>
                    <td>{{ $method->payment_method ?? 'Not Specified' }}</td>
                    <td class="text-right">{{ number_format($method->count) }}</td>
                    <td class="text-right">${{ number_format($method->total_amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Top Earning Patents') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Rank') }}</th>
                    <th>{{ __('AIPT Reference') }}</th>
                    <th>{{ __('Patent Title') }}</th>
                    <th class="text-right">{{ __('Transaction Count') }}</th>
                    <th class="text-right">{{ __('Total Amount (USD)') }}</th>
                    <th class="text-right">{{ __('Average per Transaction') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($topEarningPatents as $index => $patent)
                <tr>
                    <td class="text-center"><span class="badge badge-primary">{{ $index + 1 }}</span></td>
                    <td><span class="badge badge-info">{{ $patent->patent->aipt_ref ?? 'N/A' }}</span></td>
                    <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        {{ $patent->patent->application_title ?? 'N/A' }}
                    </td>
                    <td class="text-right">{{ number_format($patent->transaction_count) }}</td>
                    <td class="text-right">${{ number_format($patent->total_amount, 2) }}</td>
                    <td class="text-right">${{ number_format($patent->total_amount / $patent->transaction_count, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>{{ __('Monthly Revenue Trends') }}</h2>
        <table>
            <thead>
                <tr>
                    <th>{{ __('Month') }}</th>
                    <th class="text-right">{{ __('Paid Amount') }}</th>
                    <th class="text-right">{{ __('Pending Amount') }}</th>
                    <th class="text-right">{{ __('Approved Amount') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($monthlyRevenue as $month)
                <tr>
                    <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $month->month)->format('F Y') }}</td>
                    <td class="text-right">${{ number_format($month->paid_amount, 2) }}</td>
                    <td class="text-right">${{ number_format($month->pending_amount, 2) }}</td>
                    <td class="text-right">${{ number_format($month->approved_amount, 2) }}</td>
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
