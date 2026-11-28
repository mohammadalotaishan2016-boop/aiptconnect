@php
    $p = $prefix;
    $id = function ($suffix) use ($p) {
        return 'prep_' . $p . '_' . $suffix;
    };
    $countryOptions = \Illuminate\Support\Facades\Cache::remember('secretary_prep_country_options_v2', 60 * 60 * 24, function () {
        try {
            $a = \Illuminate\Support\Facades\DB::table('countries')->select('country_name')->whereNotNull('country_name')->pluck('country_name')->all();
        } catch (\Throwable $e) {
            $a = [];
        }
        try {
            $b = \Illuminate\Support\Facades\DB::table('li_countries')->select('name')->whereNotNull('name')->pluck('name')->all();
        } catch (\Throwable $e) {
            $b = [];
        }
        $all = array_values(array_unique(array_filter(array_map('trim', array_merge($a, $b)), fn ($v) => is_string($v) && $v !== '')));
        sort($all, SORT_NATURAL | SORT_FLAG_CASE);

        return $all;
    });
@endphp
<tr class="prep-bg-reply">
    <td colspan="3" class="text-center">
        <span dir="rtl">رد الموظف المختص</span> / {{ __('Reply') }}
    </td>
</tr>
<tr>
    <td colspan="3" class="p-1">
        <textarea class="form-control form-control-sm border-0 rounded-0 js-summernote" data-height="140" id="{{ $id('reply_ar') }}" rows="3" dir="auto" placeholder="{{ __('Arabic / English reply…') }}"></textarea>
    </td>
</tr> 
<tr class="prep-bg-status">
    <td class="prep-label-main text-center">{{ __('Status') }}</td>
    <td colspan="2">
        <input type="hidden" id="{{ $id('status') }}" value="">
        <div class="btn-group btn-group-toggle btn-group-sm" role="group">
            <label class="btn btn-outline-success mb-0">
                <input type="radio" name="prep_{{ $p }}_status_radio" value="solved" autocomplete="off"> {{ __('Solved') }} ✓
            </label>
            <label class="btn btn-outline-danger mb-0">
                <input type="radio" name="prep_{{ $p }}_status_radio" value="not_solved" autocomplete="off"> {{ __('Not Solved') }} ✗
            </label>
        </div>
    </td>
</tr>
<tr class="prep-bg-problem">
    <td class="text-center font-weight-bold">{{ __('Problem') }}</td>
    <td>{{ __('Delay') }}</td>
    <td class="p-1">
        <input type="date" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('problem_delay') }}">
    </td>
</tr>
<tr class="prep-bg-problem">
    <td></td>
    <td>{{ __('Reminders') }}</td>
    <td class="p-1">
        <input type="number" min="0" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('reminders') }}" value="0">
    </td>
</tr>
<tr class="prep-bg-blue">
    <td class="font-weight-bold">{{ __('Reference') }}</td>
    <td colspan="2" class="p-1">
        <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('reference') }}" autocomplete="off">
    </td>
</tr>
<tr class="prep-bg-blue">
    <td class="font-weight-bold">{{ __('Receiving Date') }}</td>
    <td colspan="2" class="p-1">
        <input type="date" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('receiving_date') }}">
    </td>
</tr>
<tr class="prep-bg-blue">
    <td rowspan="2" class="prep-label-main text-center align-middle">{{ __('Procedure') }}</td>
    <td>{{ __('Type') }}</td>
    <td class="p-1">
        <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('procedure_type') }}" autocomplete="off">
    </td>
</tr>
<tr class="prep-bg-blue">
    <td>{{ __('Country') }}</td>
    <td class="p-1">
        <select class="form-control form-control-sm border-0 rounded-0 prep-country-select" id="{{ $id('procedure_country') }}">
            <option value="">{{ __('—') }}</option>
            @foreach($countryOptions as $c)
                <option value="{{ $c }}">{{ $c }}</option>
            @endforeach
        </select>
    </td>
</tr>
<tr class="prep-bg-blue">
    <td class="font-weight-bold">{{ __('Transaction Deadline') }}</td>
    <td colspan="2" class="p-1">
        <input type="date" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('transaction_deadline') }}">
    </td>
</tr>
<tr>
    <td rowspan="3" class="prep-label-main text-center align-middle">{{ __('Performing Office and Address') }}</td>
    <td class="prep-label-sub">{{ __('AIP&T Company') }}</td>
    <td class="p-1 prep-bg-blue">
        <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('office_company') }}" autocomplete="off">
    </td>
</tr>
<tr>
    <td class="prep-label-sub">{{ __('AIP&T Sub-Office') }}</td>
    <td class="p-1 prep-bg-blue">
        <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('sub_office') }}" autocomplete="off">
    </td>
</tr>
<tr>
    <td class="prep-label-sub">{{ __('AIP&T Associate') }}</td>
    <td class="p-1 prep-bg-blue">
        <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('associate') }}" autocomplete="off">
    </td>
</tr>
<tr>
    <td rowspan="2" class="prep-label-main text-center align-middle">{{ __('Subject') }}</td>
    <td class="prep-label-sub">{{ __('EN') }}</td>
    <td class="p-1 prep-bg-blue">
        <textarea class="form-control form-control-sm border-0 rounded-0 js-summernote" data-height="110" id="{{ $id('subject_en') }}" rows="2"></textarea>
    </td>
</tr>
<tr>
    <td class="prep-label-sub">{{ __('AR') }}</td>
    <td class="p-1 prep-bg-blue">
        <textarea class="form-control form-control-sm border-0 rounded-0 js-summernote" data-height="130" id="{{ $id('subject_ar') }}" rows="3" dir="auto"></textarea>
    </td>
</tr>

@if($partyKind === 'clients')
    <tr class="prep-client-head">
        <td rowspan="7" class="text-center align-middle font-weight-bold">{{ $partyLabel }}</td>
        <td>{{ __('Name') }}</td>
        <td class="p-1 prep-bg-blue">
<select id="{{ $id('client_name') }}" class="form-control form-control-sm border-0 rounded-0 select2">
    <option value="">— Select Client —</option>
    @foreach($clients as $client)
        <option value="{{ $client->name }}" 
                data-country="{{ $client->country->country_name ?? '' }}" 
                data-invoices="{{ $client->invoices_count ?? 0 }}">
            {{ $client->name }}
        </option>
    @endforeach
</select>        </td>
    </tr>
    <tr>
        <td>{{ __('Country') }}</td>
        <td class="p-1 prep-bg-blue">
            <select class="form-control form-control-sm border-0 rounded-0 prep-country-select"
        id="{{ $id('client_country') }}">
    <option value="">{{ __('—') }}</option>
    @foreach($countryOptions as $c)
        <option value="{{ $c }}">{{ $c }}</option>
    @endforeach
</select>
        </td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Payment Level') }}</td>
        <td class="p-1">
            <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('payment_level') }}" autocomplete="off">
        </td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Transactions') }}</td>
        <td class="p-1">
            <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('transactions_count') }}" autocomplete="off">
        </td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Debit') }} (USD)</td>
        <td class="p-1">
            <div class="input-group input-group-sm">
                <div class="input-group-prepend"><span class="input-group-text px-2 py-0">USD</span></div>
                <input type="text" class="form-control border-0 rounded-0" id="{{ $id('debit') }}" autocomplete="off">
            </div>
        </td>
    </tr>
    <tr class="prep-bg-blue">
        <td>{{ __('Starting Date') }}</td>
        <td class="p-1">
            <input type="date" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('starting_date') }}">
        </td>
    </tr>
    <tr class="prep-bg-blue">
        <td>{{ __('Contract Status') }}</td>
        <td class="p-1">
            <select class="form-control form-control-sm border-0 rounded-0" id="{{ $id('contract_status') }}">
                <option value="">{{ __('—') }}</option>
                <option value="signed">{{ __('Signed') }}</option>
                <option value="not_signed">{{ __('Not Signed') }}</option>
                <option value="no_contract">{{ __('No Contract') }}</option>
                <option value="block_list">{{ __('Block List') }}</option>
            </select>
        </td>
    </tr>
@elseif($partyKind === 'agents')
    <tr class="prep-client-head">
        <td rowspan="5" class="text-center align-middle font-weight-bold">{{ $partyLabel }}</td>
        <td>{{ __('Name') }}</td>
        <td class="p-1 prep-bg-blue">
            <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('agent_name') }}" autocomplete="off">
        </td>
    </tr>
    <tr>
        <td>{{ __('Country') }}</td>
        <td class="p-1 prep-bg-blue">
            <select class="form-control form-control-sm border-0 rounded-0 prep-country-select" id="{{ $id('agent_country') }}">
                <option value="">{{ __('—') }}</option>
                @foreach($countryOptions as $c)
                    <option value="{{ $c }}">{{ $c }}</option>
                @endforeach
            </select>
        </td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Attorney fees') }}</td>
        <td class="p-1">
            <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('attorney_fees') }}" autocomplete="off">
        </td>
    </tr>
    <tr class="prep-bg-problem">
        <td>{{ __('Evaluation') }}</td>
        <td class="p-1">
            <input type="text" class="form-control form-control-sm border-0 rounded-0" id="{{ $id('evaluation') }}" autocomplete="off">
        </td>
    </tr>
    <tr class="prep-bg-blue">
        <td>{{ __('Contract Status') }}</td>
        <td class="p-1">
            <select class="form-control form-control-sm border-0 rounded-0" id="{{ $id('agent_contract_status') }}">
                <option value="">{{ __('—') }}</option>
                <option value="signed">{{ __('Signed') }}</option>
                <option value="not_signed">{{ __('Not Signed') }}</option>
                <option value="no_contract">{{ __('No Contract') }}</option>
                <option value="block_list">{{ __('Block List') }}</option>
            </select>
        </td>
    </tr>
@else
    <tr class="prep-bg-reply">
        <td colspan="3" class="text-center font-weight-bold">{{ __('General notes') }}</td>
    </tr>
    <tr>
        <td colspan="3" class="p-1">
            <textarea class="form-control form-control-sm border-0 rounded-0 js-summernote" data-height="160" id="{{ $id('general_notes') }}" rows="4" placeholder="{{ __('Additional notes for this general ticket…') }}"></textarea>
        </td>
    </tr>
@endif
