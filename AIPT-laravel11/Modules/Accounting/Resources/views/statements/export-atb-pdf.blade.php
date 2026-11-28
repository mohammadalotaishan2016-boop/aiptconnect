<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $statement->client->name ?? 'Statement' }} - Statement {{ $statement->id }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 15px;
            font-size: 11px;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 18px;
            font-weight: bold;
            margin: 0;
        }
        .client-info {
            margin-bottom: 15px;
            border: 1px solid #000;
            padding: 10px;
        }
        table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 10px;
        }
        th, td {
            border: 1px solid #000;
            padding: 5px 4px;
            text-align: left;
            vertical-align: top;
        }
        th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        .row-number { width: 4%; text-align: center; }
        .date-column { width: 9%; }
        .invoice-column { width: 10%; }
        .filing-column { width: 16%; }
        .particulars-column { width: 14%; }
        .debit-column { width: 5%; text-align: right; }
        .credit-column { width: 5%; text-align: right; }
        .balance-sar-column { width: 6%; text-align: right; }
        .debit-usd-column { width: 5%; text-align: right; }
        .credit-usd-column { width: 5%; text-align: right; }
        .balance-usd-column { width: 6%; text-align: right; }
        .client-ref-column { width: 7%; }
        .remarks-column { width: 15%; word-wrap: break-word; overflow-wrap: break-word; }
    </style>
</head>
<body>

<div class="header">
    <h1>{{ $statement->client->name ?? 'Statement' }}</h1>
</div>

<div class="client-info">
    <div class="row">
        <div class="col-md-6">
            <strong>Client Reference:</strong> {{ $statement->client->reference ?? '-' }}
        </div>
        <div class="col-md-6">
            <strong>Country:</strong> {{ $statement->country->country_name ?? '-' }}
        </div>
    </div>
</div>

<table>
    <thead>
    <tr>
        <th class="row-number">#</th>
        <th class="date-column">INVOICE DATE</th>
        <th class="invoice-column">INVOICE NO.</th>
        <th class="filing-column">FILING NO.</th>
        <th class="particulars-column">PARTICULARS</th>
        <th class="debit-column">DEBIT (SAR)</th>
        <th class="credit-column">CREDIT (SAR)</th>
        <th class="balance-sar-column">BALANCE (SAR)</th>
        <th class="debit-usd-column">DEBIT (USD)</th>
        <th class="credit-usd-column">CREDIT (USD)</th>
        <th class="balance-usd-column">BALANCE (USD)</th>
        <th class="client-ref-column">Client Ref</th>
        <th class="remarks-column">REMARKS</th>
    </tr>
    </thead>

    <tbody>

    @php $lineNumber = 1; $runningBalanceUsd = 0; $runningBalanceSar = 0; @endphp

    @foreach($statement->statementLines as $line)

        @php
            $remarksValue = trim((string) ($line->remarks ?? ''));
            $refDate = $line->invoice->renewal_date ?? $line->invoice->invoice_date ?? $line->date ?? null;

            // لون الرقم التسلسلي حسب الفرق بالأشهر
            $serialColor = 'background-color:#ffffff;'; // افتراضي أبيض
            if($refDate){
                $months = (int) \Carbon\Carbon::parse($refDate)->diffInMonths(now(), true);
                if($months >= 6){
                    $serialColor = 'background-color:red;color:white;font-weight:bold;';
                } elseif($months >= 4){
                    $serialColor = 'background-color:orange;color:white;font-weight:bold;';
                } elseif($months >= 3){
                    $serialColor = 'background-color:#e6b800;color:white;font-weight:bold;';
                }
            }
            
            // Calculate SAR and USD values and running balances
            $debitSar = (float) ($line->total_fees ?? 0);
            $creditSar = (float) ($line->payment_sar ?? 0);
            $debitUsd = (float) ($line->debit_usd ?? 0);
            $creditUsd = (float) ($line->credit_usd ?? 0);
            $rate = (float) ($line->exchange_rate ?? 0);
            if ($debitUsd == 0.0 && $rate > 0) {
                $debitUsd = $debitSar / $rate;
            }
            if ($creditUsd == 0.0 && $rate > 0 && $creditSar > 0) {
                $creditUsd = $creditSar / $rate;
            }
            $runningBalanceUsd += ($debitUsd - $creditUsd);
            $runningBalanceSar += ($debitSar - $creditSar);
        @endphp

        <tr style="{{ $remarksValue !== '' ? 'background-color:#d9ecff;' : 'background-color:#ffffff;' }}">
<td class="row-number" style="{{ $serialColor }}">{{ $lineNumber }}</td>
            <td class="date-column">
                @if($line->invoice && $line->invoice->invoice_date)
                    {{ $line->invoice->invoice_date->format('m/d/Y') }}
                @elseif($line->date)
                    {{ $line->date->format('m/d/Y') }}
                @else
                    N/A
                @endif
            </td>

            <td class="invoice-column">
                @if($line->invoice)
                    {{ $line->invoice->invoice_number }}
                @else
                    N/A
                @endif
            </td>
  <td class="filing-column">
                {{ $line->filing_no ?? 'N/A' }}
            </td>
            <td class="particulars-column">
                {{ $line->particulars ?? 'N/A' }}
            </td>

            <td class="debit-column">
                {{ number_format($debitSar, 0) }}
            </td>

            <td class="credit-column">
                {{ number_format($creditSar, 0) }}
            </td>

            <td class="balance-sar-column">
                {{ number_format($runningBalanceSar, 2) }}
            </td>

            <td class="debit-usd-column">
                {{ number_format($debitUsd, 2) }}
            </td>

            <td class="credit-usd-column">
                {{ number_format($creditUsd, 2) }}
            </td>

            <td class="balance-usd-column">
                {{ number_format($runningBalanceUsd, 2) }}
            </td>

            <td class="client-ref-column">
                @if($line->invoice)
                    {{ $line->invoice->client_ref ?? $statement->client->reference ?? '-' }}
                @else
                    {{ $statement->client->reference ?? '-' }}
                @endif
            </td>

            <td class="remarks-column">
                @php
                    $remarks = $line->remarks;
                    $remarks = $remarks !== null ? trim((string) $remarks) : '';
                @endphp

                {{ $remarks }}
            </td>
        </tr>

        @php $lineNumber++; @endphp

    @endforeach

    </tbody>
</table>

<div style="margin-top: 20px; font-size: 10px; color: #666;">
    <p><strong>Statement Information:</strong></p>
    <p>Statement ID: {{ $statement->id }}</p>
    <p>Client: {{ $statement->client->name ?? 'N/A' }}</p>
    <p>Period: {{ $statement->period_start->format('M d, Y') }} - {{ $statement->period_end ? $statement->period_end->format('M d, Y') : 'Ongoing' }}</p>
    <p>Total Lines: {{ $statement->statementLines->count() }}</p>
    @php
        $totalsSarDebit = (float) $statement->statementLines->sum('total_fees');
        $totalsSarCredit = (float) $statement->statementLines->sum('payment_sar');
        $totalsSarBalance = $totalsSarDebit - $totalsSarCredit;

        $usdTotals = $statement->statementLines->reduce(function (array $carry, $line) {
            $rate = (float) ($line->exchange_rate ?? 0);
            $debitSar = (float) ($line->total_fees ?? 0);
            $creditSar = (float) ($line->payment_sar ?? 0);

            $debitUsd = (float) ($line->debit_usd ?? 0);
            if ($debitUsd == 0.0 && $rate > 0) {
                $debitUsd = $debitSar / $rate;
            }

            $creditUsd = (float) ($line->credit_usd ?? 0);
            if ($creditUsd == 0.0 && $rate > 0 && $creditSar > 0) {
                $creditUsd = $creditSar / $rate;
            }

            $carry['debit_usd'] += $debitUsd;
            $carry['credit_usd'] += $creditUsd;
            $carry['balance_usd'] += ($debitUsd - $creditUsd);
            return $carry;
        }, ['debit_usd' => 0.0, 'credit_usd' => 0.0, 'balance_usd' => 0.0]);
    @endphp

    <p><strong>Totals (SAR):</strong></p>
    <p>Total Debit (SAR): {{ number_format($totalsSarDebit, 2) }}</p>
    <p>Total Credit (SAR): {{ number_format($totalsSarCredit, 2) }}</p>
    <p>Balance (SAR) (Debit - Credit): {{ number_format($totalsSarBalance, 2) }}</p>

    <p><strong>Totals (USD):</strong></p>
    <p>Total Debit (USD): {{ number_format($usdTotals['debit_usd'], 2) }}</p>
    <p>Total Credit (USD): {{ number_format($usdTotals['credit_usd'], 2) }}</p>
    <p>Balance (USD) (Debit - Credit): {{ number_format($usdTotals['balance_usd'], 2) }}</p>
    <p>Generated: {{ now()->format('M d, Y g:i A') }}</p>
</div>

</body>
</html>