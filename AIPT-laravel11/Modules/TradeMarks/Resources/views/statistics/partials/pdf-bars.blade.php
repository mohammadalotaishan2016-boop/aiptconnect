@php $max = max(1, ...array_column($rows, 'total')); @endphp
<table class="list">
    <tr><th class="l">{{ $label }}</th><th style="width:45%"></th><th>Total</th><th>Share</th></tr>
    @foreach ($rows as $row)
        <tr class="{{ $loop->even ? 'alt' : '' }}">
            <td class="l name">{{ \Illuminate\Support\Str::limit($row['label'], 40) }}</td>
            <td class="l"><div class="bar-track"><div class="bar {{ $color }}" style="width:{{ round($row['total'] * 100 / $max) }}%"></div></div></td>
            <td>{{ number_format($row['total']) }}</td>
            <td>{{ $row['share'] }}%</td>
        </tr>
    @endforeach
</table>
