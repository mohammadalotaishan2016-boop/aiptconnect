<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('Patent Transaction Detailed Report') }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.3;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 15px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #333;
        }
        .header p {
            margin: 3px 0;
            color: #666;
        }
        .filters {
            background-color: #f8f9fa;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 3px;
        }
        .filters h3 {
            margin-top: 0;
            color: #333;
            font-size: 12px;
        }
        .filters p {
            margin: 2px 0;
            font-size: 9px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 4px;
            text-align: left;
            font-size: 9px;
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
            padding: 1px 4px;
            border-radius: 2px;
            font-size: 8px;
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
        .badge-primary {
            background-color: #007bff;
            color: white;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 8px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
        .page-break {
            page-break-before: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('Patent Transaction Detailed Report') }}</h1>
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
        @if($filters['bill_status'])
        <p><strong>Bill Status:</strong> {{ ucfirst(str_replace('_', ' ', $filters['bill_status'])) }}</p>
        @endif
        @if($filters['country'])
        <p><strong>{{ __('Country:') }}</strong> {{ $filters['country'] }}</p>
        @endif
        @if($filters['transaction_type_id'])
        <p><strong>{{ __('Transaction Type:') }}</strong> {{ $filters['transaction_type_id'] }}</p>
        @endif
        @if($filters['patent_id'])
        <p><strong>Patent ID:</strong> {{ $filters['patent_id'] }}</p>
        @endif
        @if($filters['invoice_no'])
        <p><strong>Invoice Number:</strong> {{ $filters['invoice_no'] }}</p>
        @endif
        @if($filters['bill_number'])
        <p><strong>Bill Number:</strong> {{ $filters['bill_number'] }}</p>
        @endif
    </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>{{ __('Reference') }}</th>
                <th>{{ __('AIPT Ref') }}</th>
                <th>{{ __('Patent Title') }}</th>
                <th>{{ __('Type') }}</th>
                <th>{{ __('Country') }}</th>
                 <th >{{ __('Filing No') }}</th>
                <th >{{ __('Filing Date') }}</th>
                <th class="text-right">{{ __('Amount (USD)') }}</th>
                <th class="text-right">Amount (Orig)</th>
                <th>{{ __('Currency') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ __('Bill Status') }}</th>
                <th>Bill No.</th>
                <th>Invoice No.</th>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Created By') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transactions as $transaction)
            <tr>
                <td>{{ $transaction->reference_no }}</td>
                <td><span class="badge badge-primary">{{ $transaction->aipt_ref }}</span></td>
                <td style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                    {{ $transaction->patent->application_title ?? 'N/A' }}
                </td>
                <td>{{ $transaction->transactionType->name ?? 'N/A' }}</td>
                <td>{{ $transaction->country ?? 'N/A' }}</td>
                <td>{{ $transaction->filing_no ?? 'N/A' }}</td>
                <td>{{ $transaction->filing_date ?? 'N/A' }}</td>
                                       
                                           

                <td class="text-right">${{ number_format($transaction->amount_usd, 2) }}</td>
                <td class="text-right">{{ number_format($transaction->amount, 2) }}</td>
                <td>{{ $transaction->currency }}</td>
                <td>
                    <span class="badge badge-{{ $transaction->status == 'paid' ? 'success' : ($transaction->status == 'pending' ? 'warning' : ($transaction->status == 'approved' ? 'info' : 'danger')) }}">
                        {{ ucfirst($transaction->status) }}
                    </span>
                </td>
                <td>
                    <span class="badge badge-{{ $transaction->bill_status == 'paid' ? 'success' : ($transaction->bill_status == 'billed' ? 'warning' : 'secondary') }}">
                        {{ ucfirst(str_replace('_', ' ', $transaction->bill_status ?? 'N/A')) }}
                    </span>
                </td>
                <td>{{ $transaction->transaction_reference ?? 'N/A' }}</td>
                <td>{{ $transaction->invoice_no ?? 'N/A' }}</td>
                <td>{{ $transaction->transaction_date ? $transaction->transaction_date->format('M d, Y') : 'N/A' }}</td>
                <td>{{ $transaction->creator->name ?? 'N/A' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>Total Transactions: {{ $transactions->count() }} | 
           Total Amount: ${{ number_format($transactions->sum('amount_usd'), 2) }} | 
           Generated on: {{ $generated_at->format('F d, Y \a\t H:i:s') }}</p>
        <p>{{ __('This report was generated automatically by the AIPT Patent Management System') }}</p>
    </div>
</body>
</html>
