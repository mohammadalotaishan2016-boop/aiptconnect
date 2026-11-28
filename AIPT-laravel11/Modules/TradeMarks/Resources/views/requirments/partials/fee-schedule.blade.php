{{-- Live quotation. Amounts come from Fee Management; blank cells have no current catalog fee. --}}
<table class="requirement-fee-table">
    <thead>
        <tr>
            <th class="fee-procedure" rowspan="2">Procedure</th>
            <th class="fee-official">Official Fees</th>
            <th class="fee-attorney">Attorney Fees</th>
            @if($schedule['includeVat'])
                <th class="fee-vat">{{ $schedule['vatHeading'] }}</th>
            @endif
            <th class="fee-total">TOTAL (US$)</th>
        </tr>
        <tr class="fee-unit-row">
            <th>"{{ $schedule['billingUnit'] }}"</th>
            <th>"{{ $schedule['billingUnit'] }}"</th>
            @if($schedule['includeVat'])
                <th class="fee-vat-note">on Attorney Fees</th>
            @endif
            <th>"{{ $schedule['billingUnit'] }}"</th>
        </tr>
    </thead>
    <tbody>
        @foreach($schedule['rows'] as $row)
            <tr>
                <td class="fee-procedure-cell">{{ $row['label'] }}</td>
                <td>{{ $row['official'] }}</td>
                <td>{{ $row['attorney'] }}</td>
                @if($schedule['includeVat'])
                    <td>{{ $row['vat'] }}</td>
                @endif
                <td class="fee-total-cell">{{ $row['total'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="fee-catalog-note">
    Current Fee Management amounts as of {{ $schedule['asOf'] }}.
    @foreach($schedule['rows'] as $row)
        @if($row['officialCatalog'])
            Official fee catalogued as {{ $row['officialCatalog'] }}.
        @endif
        @if(!$row['hasAttorney'])
            Attorney fee is not in the catalog for this country, so the total stays blank.
        @elseif($row['attorneyCatalog'])
            Attorney fee catalogued as {{ $row['attorneyCatalog'] }}.
            @if(($row['attorneyStatus'] ?? null) === 'draft')
                That attorney fee is still a draft.
            @endif
        @endif
    @endforeach
</p>
