<!DOCTYPE html>
<html>
<head>
    <title>{{ __('Designs Report') }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background-color: #4472C4; color: white; font-weight: bold; }
        tr:nth-child(even) { background-color: #f2f2f2; }
        .header { text-align: center; margin-bottom: 20px; }
        .stats { margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ __('Designs Report') }}</h1>
        <p>Generated on: {{ date('Y-m-d H:i:s') }}</p>
    </div>

    @if(isset($stats))
    <div class="stats">
        <h3>{{ __('Statistics') }}</h3>
        <p>Total Designs: {{ $stats['total'] ?? 0 }}</p>
        <p>Total Transactions: ${{ number_format($stats['total_transactions'] ?? 0, 2) }}</p>
    </div>
    @endif

    <table>
        <thead>
            <tr>
                <th>{{ __('Service Type') }}</th>
                <th>{{ __('Activity') }}</th>
                <th>{{ __('Route') }}</th>
                <th>{{ __('Agent') }}</th>
                <th>{{ __('Client Ref') }}</th>
                <th>{{ __('AIPT Ref') }}</th>
                <th>{{ __('Application Title') }}</th>
                <th>{{ __('App No') }}</th>
                <th>{{ __('Date of Filing') }}</th>
                <th>{{ __('Priority No') }}</th>
                <th>{{ __('Priority Filing Date') }}</th>
                <th>{{ __('Applicant Name') }}</th>
                <th>{{ __('Application Status') }}</th>
                <th>{{ __('Granting No.') }}</th>
                <th>{{ __('Granting Date') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($designs as $design)
            <tr>
                <td>{{ $design['service_type'] }}</td>
                <td>{{ $design['activity'] }}</td>
                <td>{{ $design['route'] }}</td>
                <td>{{ $design['agent'] }}</td>
                <td>{{ $design['client_ref'] }}</td>
                <td>{{ $design['aipt_ref'] }}</td>
                <td>{{ $design['application_title'] }}</td>
                <td>{{ $design['app_no'] }}</td>
                <td>{{ $design['date_of_filing'] }}</td>
                <td>{{ $design['priority_no'] }}</td>
                <td>{{ $design['priority_filing_date'] }}</td>
                <td>{{ $design['applicant_name'] }}</td>
                <td>{{ $design['application_status'] }}</td>
                <td>{{ $design['granting_no'] }}</td>
                <td>{{ $design['granting_date'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>


