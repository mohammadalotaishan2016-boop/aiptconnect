{{--
  Read-only rows matching secretary-prep-rows-core.blade.php layout.
  @var array $block  Field values for this prefix (c / a / g)
  @var string $partyKind  clients|agents|general
  @var string $partyLabel
--}}
@php
    $pdfMode = ! empty($pdfMode ?? false);
    $b = is_array($block ?? null) ? $block : [];
    $cell = static function ($key) use ($b) {
        $v = $b[$key] ?? null;
        if ($v === null || $v === '') {
            return '—';
        }
        return $v;
    };
    $status = $b['status'] ?? '';
    $statusLine = $status === 'solved' ? __('Solved') . ' ✓' : ($status === 'not_solved' ? __('Not Solved') . ' ✗' : '—');
    $contract = $b['contract_status'] ?? $b['agent_contract_status'] ?? '';
    $contractMap = ['signed' => __('Signed'), 'pending' => __('Pending'), 'no_contract' => __('No Contract')];
    $contractLine = $contract !== '' ? ($contractMap[$contract] ?? $contract) : '—';
@endphp
<tr class="prep-bg-reply">
    <td colspan="3" class="text-center prep-pdf-reply-label">
        <span lang="ar" dir="rtl">رد الموظف المختص</span><span lang="{{ app()->getLocale() }}" dir="ltr"> / {{ __('Reply') }}</span>
    </td>
</tr>
<tr>
    <td colspan="3" dir="auto" lang="ar" class="{{ $pdfMode ? 'prep-pdf-reply-content' : 'prep-reply-value p-2' }}">{!! nl2br(e($cell('reply_ar'))) !!}</td>
</tr>
<tr class="prep-bg-status">
    <td class="prep-label-main text-center">{{ __('Status') }}</td>
    <td colspan="2" class="prep-pdf-status-cell">
        @if($pdfMode)
            @if($status === 'solved')
                <span class="prep-pdf-toggle prep-pdf-toggle-solved">{{ __('Solved') }} ✓</span>
            @elseif($status === 'not_solved')
                <span class="prep-pdf-toggle prep-pdf-toggle-not">{{ __('Not Solved') }} ✗</span>
            @else
                —
            @endif
        @else
            {{ $statusLine }}
        @endif
    </td>
</tr>
<tr class="prep-bg-problem">
    <td class="text-center font-weight-bold">{{ __('Problem') }}</td>
    <td>{{ __('Delay') }}</td>
    <td>{{ $cell('problem_delay') }}</td>
</tr>
<tr class="prep-bg-problem">
    <td></td>
    <td>{{ __('Reminders') }}</td>
    <td>{{ $cell('reminders') }}</td>
</tr>
<tr class="prep-bg-blue">
    <td class="font-weight-bold">{{ __('Reference') }}</td>
    <td colspan="2">{{ $cell('reference') }}</td>
</tr>
<tr class="prep-bg-blue">
    <td class="font-weight-bold">{{ __('Receiving Date') }}</td>
    <td colspan="2">{{ $cell('receiving_date') }}</td>
</tr>
<tr class="prep-bg-blue">
    <td rowspan="2" class="prep-label-main text-center align-middle">{{ __('Procedure') }}</td>
    <td>{{ __('Type') }}</td>
    <td>{{ $cell('procedure_type') }}</td>
</tr>
<tr class="prep-bg-blue">
    <td>{{ __('Country') }}</td>
    <td>{{ $cell('procedure_country') }}</td>
</tr>
<tr class="prep-bg-blue">
    <td class="font-weight-bold">{{ __('Transaction Deadline') }}</td>
    <td colspan="2">{{ $cell('transaction_deadline') }}</td>
</tr>
<tr>
    <td rowspan="3" class="prep-label-main text-center align-middle">{{ __('Performing Office and Address') }}</td>
    <td class="prep-label-sub">{{ __('AIP&T Company') }}</td>
    <td class="prep-bg-blue">{{ $cell('office_company') }}</td>
</tr>
<tr>
    <td class="prep-label-sub">{{ __('AIP&T Sub-Office') }}</td>
    <td class="prep-bg-blue">{{ $cell('sub_office') }}</td>
</tr>
<tr>
    <td class="prep-label-sub">{{ __('AIP&T Associate') }}</td>
    <td class="prep-bg-blue">{{ $cell('associate') }}</td>
</tr>
<tr>
    <td rowspan="2" class="prep-label-main text-center align-middle">{{ __('Subject') }}</td>
    <td class="prep-label-sub">{{ __('EN') }}</td>
    <td class="prep-bg-blue p-2">{!! nl2br(e($cell('subject_en'))) !!}</td>
</tr>
<tr>
    <td class="prep-label-sub">{{ __('AR') }}</td>
    <td class="prep-bg-blue p-2" dir="auto" lang="ar">{!! nl2br(e($cell('subject_ar'))) !!}</td>
</tr>

@if($partyKind === 'clients')
    <tr class="prep-client-head">
        <td rowspan="7" class="text-center align-middle font-weight-bold">{{ $partyLabel }}</td>
        <td>{{ __('Name') }}</td>
        <td class="prep-bg-blue">{{ $cell('client_name') }}</td>
    </tr>
    <tr>
        <td>{{ __('Country') }}</td>
        <td class="prep-bg-blue">{{ $cell('client_country') }}</td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Payment Level') }}</td>
        <td>{{ $cell('payment_level') }}</td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Transactions') }}</td>
        <td>{{ $cell('transactions_count') }}</td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Debit') }} (USD)</td>
        <td>{{ $cell('debit') }}</td>
    </tr>
    <tr class="prep-bg-blue">
        <td>{{ __('Starting Date') }}</td>
        <td>{{ $cell('starting_date') }}</td>
    </tr>
    <tr class="prep-bg-blue">
        <td>{{ __('Contract Status') }}</td>
        <td>{{ $contractLine }}</td>
    </tr>
@elseif($partyKind === 'agents')
    <tr class="prep-client-head">
        <td rowspan="5" class="text-center align-middle font-weight-bold">{{ $partyLabel }}</td>
        <td>{{ __('Name') }}</td>
        <td class="prep-bg-blue">{{ $cell('agent_name') }}</td>
    </tr>
    <tr>
        <td>{{ __('Country') }}</td>
        <td class="prep-bg-blue">{{ $cell('agent_country') }}</td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Attorney fees') }}</td>
        <td>{{ $cell('attorney_fees') }}</td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Evaluation') }}</td>
        <td>{{ $cell('evaluation') }}</td>
    </tr>
    <tr class="prep-bg-blue">
        <td>{{ __('Contract Status') }}</td>
        <td>{{ $contractLine }}</td>
    </tr>
@else
    <tr class="prep-bg-reply">
        <td colspan="3" class="text-center font-weight-bold">{{ __('General notes') }}</td>
    </tr>
    <tr>
        <td colspan="3" class="p-2" dir="auto">{!! nl2br(e($cell('general_notes'))) !!}</td>
    </tr>
@endif
