<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Patents Staff Work Report - PDF') }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: center; }
        th { background-color: #0d6efd; color: #fff; }
        tr:nth-child(even) { background-color: #f8f9fa; }
        h3 { text-align: center; margin-bottom: 20px; }
        .section { margin-top: 15px; }
    </style>
</head>
<body>
    <h3>📊 Staff Work Report - Patents</h3>

    <table>
        <thead>
            <tr>
                <th>{{ __('Staff Name') }}</th>
                <th>{{ __('Total Tickets') }}</th>
                <th>{{ __('Total Adds') }}</th>
                <th>{{ __('Total Updates') }}</th>
                <th>{{ __('Today Adds') }}</th>
                <th>{{ __('Today Updates') }}</th>
                <th>{{ __('Week Adds') }}</th>
                <th>{{ __('Week Updates') }}</th>
                <th>{{ __('Month Adds') }}</th>
                <th>{{ __('Month Updates') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($staffStats as $staff)
                <tr>
                    <td>{{ $staff->user_name }}</td>
                    <td>{{ $staff->total_tickets }}</td>
                    <td>{{ $staff->total_adds }}</td>
                    <td>{{ $staff->total_updates }}</td>
                    <td>{{ $staff->adds_today }}</td>
                    <td>{{ $staff->updates_today }}</td>
                    <td>{{ $staff->adds_week }}</td>
                    <td>{{ $staff->updates_week }}</td>
                    <td>{{ $staff->adds_month }}</td>
                    <td>{{ $staff->updates_month }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">No staff activity available.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
