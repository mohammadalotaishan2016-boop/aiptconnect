{{-- Shared by the preview page and the PDF. Expects $rows and $billingUnit. With $editable, attorney cells are inputs posted by the PDF form; otherwise they show $row->attorneyText. Amounts show their currency (always USD here), blank when missing. --}}
@php
    $usd = fn ($amount) => $amount === null ? '' : 'US$ ' . rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
    $unitText = $billingUnit === '' ? '' : '"' . $billingUnit . '"';
@endphp
<table class="quotation-table">
    <thead>
        <tr>
            <th class="procedure-col">Procedure</th>
            <th>Official Fees</th>
            <th>Attorney Fees</th>
            <th>Total (US$)</th>
        </tr>
        <tr class="unit-row">
            <th></th>
            <th class="billing-unit">{{ $unitText }}</th>
            <th class="billing-unit">{{ $unitText }}</th>
            <th class="billing-unit">{{ $unitText }}</th>
        </tr>
    </thead>
    <tbody>
        @foreach($rows as $i => $row)
            <tr data-fee-type-id="{{ $row->feeType->id }}" data-official-usd="{{ $row->officialUsd }}" data-catalog-total="{{ $usd($row->totalUsd) }}">
                <td class="procedure-cell">{{ $row->feeType->name }}</td>
                <td class="official-cell">{{ $usd($row->officialUsd) }}</td>
                @if($editable ?? false)
                    <td class="attorney-cell"><input type="text" name="rows[{{ $i }}][attorney_text]" form="schedulePdfForm" class="attorney-input" value="{{ $usd($row->attorneyUsd) }}" data-catalog="{{ $usd($row->attorneyUsd) }}" maxlength="255" aria-label="Attorney fee for {{ $row->feeType->name }}" autocomplete="off"></td>
                @else
                    <td class="attorney-cell">{{ $row->attorneyText }}</td>
                @endif
                <td class="total-cell">{{ $usd($row->totalUsd) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
