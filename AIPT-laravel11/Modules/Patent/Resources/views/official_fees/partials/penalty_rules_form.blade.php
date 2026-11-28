@php
    $penaltyConfig = isset($rule)
        ? \Modules\Patent\Support\OfficialFeePenaltyCalculator::normalizeConfig($rule->penalty_rules)
        : \Modules\Patent\Support\OfficialFeePenaltyCalculator::normalizeConfig(
            old('penalty_enabled') ? [
                'enabled' => true,
                'period_unit' => old('penalty_period_unit', 'months'),
                'count_from' => old('penalty_count_from', 'due_date'),
                'period_calculation' => old('penalty_period_calculation', 'thirty_day_buckets'),
                'tiers' => old('penalty_tiers', []),
            ] : ($penaltyDefaults ?? \Modules\Patent\Support\OfficialFeePenaltyCalculator::defaultConfig())
        );

    $penaltyEnabled = old('penalty_enabled', $penaltyConfig['enabled'] ?? false);
    $tiers = !empty(old('penalty_tiers')) ? old('penalty_tiers') : ($penaltyConfig['tiers'] ?? []);
    if (empty($tiers)) {
        $tiers = ($penaltyDefaults ?? \Modules\Patent\Support\OfficialFeePenaltyCalculator::defaultConfig())['tiers'];
    }
@endphp

<div class="card border-warning mt-4 mb-0" id="penalty-rules-card">
    <div class="card-header bg-warning bg-opacity-25 d-flex justify-content-between align-items-center">
        <div>
            <h5 class="mb-0"><i class="fas fa-exclamation-triangle me-2"></i>{{ __('Late Payment Penalty Rules') }}</h5>
            <small class="text-muted">{{ __('Define tiered periods after the due date: normal window first, then penalty tiers') }}</small>
        </div>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="penalty_enabled" name="penalty_enabled" value="1"
                {{ $penaltyEnabled ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold" for="penalty_enabled">{{ __('Enable penalties') }}</label>
        </div>
    </div>

    <div class="card-body" id="penalty-rules-body" style="{{ $penaltyEnabled ? '' : 'display:none;' }}">
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label for="penalty_period_unit" class="form-label">{{ __('Period unit') }}</label>
                <select name="penalty_period_unit" id="penalty_period_unit" class="form-select">
                    <option value="months" {{ old('penalty_period_unit', $penaltyConfig['period_unit'] ?? 'months') === 'months' ? 'selected' : '' }}>{{ __('Months') }}</option>
                    <option value="days" {{ old('penalty_period_unit', $penaltyConfig['period_unit'] ?? '') === 'days' ? 'selected' : '' }}>{{ __('Days') }}</option>
                </select>
            </div>
            <div class="col-md-4">
                <label for="penalty_count_from" class="form-label">{{ __('Count periods from') }}</label>
                <select name="penalty_count_from" id="penalty_count_from" class="form-select">
                    <option value="due_date" {{ old('penalty_count_from', $penaltyConfig['count_from'] ?? 'due_date') === 'due_date' ? 'selected' : '' }}>{{ __('Due Date') }}</option>
                    <option value="grace_period_end" {{ old('penalty_count_from', $penaltyConfig['count_from'] ?? '') === 'grace_period_end' ? 'selected' : '' }}>{{ __('Grace Period End') }}</option>
                </select>
            </div>
            <div class="col-md-4" id="penalty-calculation-wrap">
                <label for="penalty_period_calculation" class="form-label">{{ __('Month calculation') }}</label>
                <select name="penalty_period_calculation" id="penalty_period_calculation" class="form-select">
                    <option value="thirty_day_buckets" {{ old('penalty_period_calculation', $penaltyConfig['period_calculation'] ?? 'thirty_day_buckets') === 'thirty_day_buckets' ? 'selected' : '' }}>30-day buckets (days 1–30, 31–60…)</option>
                    <option value="calendar_months" {{ old('penalty_period_calculation', $penaltyConfig['period_calculation'] ?? '') === 'calendar_months' ? 'selected' : '' }}>{{ __('Calendar months (due month = period 1)') }}</option>
                    <option value="calendar_months_inclusive" {{ old('penalty_period_calculation', $penaltyConfig['period_calculation'] ?? '') === 'calendar_months_inclusive' ? 'selected' : '' }}>{{ __('Calendar months inclusive (same as above)') }}</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-2" id="penalty-tiers-table">
                <thead class="table-light">
                    <tr>
                        <th style="width:10%">{{ __('From') }} <span class="period-unit-label">month</span></th>
                        <th style="width:10%">To <span class="period-unit-label">month</span></th>
                        <th style="width:18%">{{ __('Calculation') }}</th>
                        <th style="width:12%">{{ __('Value') }}</th>
                        <th>{{ __('Label') }}</th>
                        <th style="width:8%"></th>
                    </tr>
                </thead>
                <tbody id="penalty-tiers-body">
                    @foreach($tiers as $index => $tier)
                        @include('patent::official_fees.partials.penalty_tier_row', ['index' => $index, 'tier' => $tier])
                    @endforeach
                </tbody>
            </table>
        </div>

        <button type="button" class="btn btn-outline-warning btn-sm mb-3" id="add-penalty-tier">
            <i class="fas fa-plus me-1"></i>{{ __('Add tier') }}
        </button>

        <div class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="penalty_preview_due_date" class="form-label">{{ __('Preview due date') }}</label>
                <input type="date" class="form-control" id="penalty_preview_due_date"
                    value="{{ old('penalty_preview_due_date', date('Y-m-d')) }}">
            </div>
            <div class="col-md-3">
                <label for="penalty_preview_as_of" class="form-label">{{ __('Preview payment date') }}</label>
                <input type="date" class="form-control" id="penalty_preview_as_of"
                    value="{{ old('penalty_preview_as_of', date('Y-m-d', strtotime('+120 days'))) }}">
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-outline-primary w-100" id="btn-preview-penalty">
                    <i class="fas fa-calculator me-1"></i>{{ __('Preview penalty') }}
                </button>
            </div>
            <div class="col-md-12">
                <div class="alert alert-info mb-0 d-none" id="penalty-preview-result"></div>
            </div>
        </div>

        <div class="small text-muted mt-2" id="penalty-type-help">
            <strong>{{ __('Multiplier') }}</strong> — total = base × value (2.0 = double, 3.0 = triple).<br>
            <strong>Surcharge % on base</strong> — total = base + (base × value ÷ 100). Example: base 1,000 + 10% = 1,100.<br>
            <strong>{{ __('Fixed surcharge') }}</strong> — total = base + fixed amount. Example: base 1,000 + 100 = 1,100.<br>
            <strong>{{ __('Fixed total') }}</strong> — total = exact value entered (replaces base). Use only when the law sets an absolute fee.<br>
            {{ __('Example') }}: {{ __('months 1–3 → base fee (normal); months 4–6 → 2× / surcharge (penalty); later tiers as needed') }}
        </div>
    </div>
</div>

<template id="penalty-tier-row-template">
    @include('patent::official_fees.partials.penalty_tier_row', ['index' => '__INDEX__', 'tier' => [
        'from' => 1, 'to' => 3, 'type' => 'multiplier', 'value' => 1, 'label' => ''
    ]])
</template>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const enabledToggle = document.getElementById('penalty_enabled');
    const body = document.getElementById('penalty-rules-body');
    const tiersBody = document.getElementById('penalty-tiers-body');
    const periodUnit = document.getElementById('penalty_period_unit');
    const calcWrap = document.getElementById('penalty-calculation-wrap');
    const previewUrl = @json(route('patent.official-fees.api.preview-penalty'));
    const csrf = @json(csrf_token());

    function togglePenaltySection() {
        body.style.display = enabledToggle.checked ? '' : 'none';
    }

    function updatePeriodLabels() {
        const unit = periodUnit.value === 'days' ? 'day' : 'month';
        document.querySelectorAll('.period-unit-label').forEach(el => el.textContent = unit);
        calcWrap.style.display = periodUnit.value === 'months' ? '' : 'none';
    }

    function updateValueHints(row) {
        const typeSelect = row.querySelector('.penalty-tier-type');
        const hint = row.querySelector('.penalty-value-hint');
        if (!typeSelect || !hint) return;
        const hints = {
            multiplier: '× base (2 = double)',
            surcharge_percent: '% added on base (10 = +10%)',
            fixed_surcharge: 'flat amount added to base',
            total_fee: 'exact total due (replaces base)',
        };
        hint.textContent = hints[typeSelect.value] || '';
    }

    function updateAllValueHints() {
        tiersBody.querySelectorAll('tr').forEach(updateValueHints);
    }

    function reindexTierRows() {
        tiersBody.querySelectorAll('tr').forEach((row, idx) => {
            row.querySelectorAll('[name]').forEach(input => {
                input.name = input.name.replace(/penalty_tiers\[\d+]/, 'penalty_tiers[' + idx + ']');
            });
        });
    }

    function addTierRow() {
        const index = tiersBody.querySelectorAll('tr').length;
        const html = document.getElementById('penalty-tier-row-template').innerHTML.replace(/__INDEX__/g, index);
        tiersBody.insertAdjacentHTML('beforeend', html);
        updateValueHints(tiersBody.querySelectorAll('tr')[index]);
    }

    enabledToggle.addEventListener('change', togglePenaltySection);
    periodUnit.addEventListener('change', updatePeriodLabels);

    tiersBody.addEventListener('change', function (e) {
        if (e.target.classList.contains('penalty-tier-type')) {
            updateValueHints(e.target.closest('tr'));
        }
    });

    document.getElementById('add-penalty-tier').addEventListener('click', addTierRow);

    tiersBody.addEventListener('click', function (e) {
        if (e.target.closest('.remove-penalty-tier')) {
            const rows = tiersBody.querySelectorAll('tr');
            if (rows.length <= 1) {
                alert('At least one penalty tier is required.');
                return;
            }
            e.target.closest('tr').remove();
            reindexTierRows();
        }
    });

    document.getElementById('btn-preview-penalty').addEventListener('click', function () {
        const officialFee = parseFloat(document.getElementById('official_fee').value) || 0;
        const dueDate = document.getElementById('penalty_preview_due_date').value;
        const asOfDate = document.getElementById('penalty_preview_as_of').value;
        const resultBox = document.getElementById('penalty-preview-result');

        if (!dueDate || !asOfDate) {
            alert('Please set preview dates.');
            return;
        }

        const formData = new FormData();
        formData.append('_token', csrf);
        formData.append('official_fee', officialFee);
        formData.append('due_date', dueDate);
        formData.append('as_of_date', asOfDate);
        formData.append('penalty_enabled', enabledToggle.checked ? '1' : '0');
        formData.append('penalty_period_unit', periodUnit.value);
        formData.append('penalty_count_from', document.getElementById('penalty_count_from').value);
        formData.append('penalty_period_calculation', document.getElementById('penalty_period_calculation').value);

        tiersBody.querySelectorAll('tr').forEach((row, idx) => {
            ['from', 'to', 'type', 'value', 'label'].forEach(field => {
                const input = row.querySelector('[name$="[' + field + ']"]');
                if (input) {
                    formData.append('penalty_tiers[' + idx + '][' + field + ']', input.value);
                }
            });
        });

        fetch(previewUrl, { method: 'POST', body: formData, headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                resultBox.classList.remove('d-none', 'alert-danger', 'alert-info');
                if (!data.success) {
                    resultBox.classList.add('alert-danger');
                    resultBox.textContent = data.message || 'Preview failed';
                    return;
                }
                const d = data.data;
                const unit = d.period_unit === 'days' ? 'days' : 'months';
                const tierRange = d.tier_from
                    ? ('Tier ' + d.tier_from + (d.tier_to ? '–' + d.tier_to : '+') + ' ' + unit)
                    : '';
                resultBox.classList.add('alert-info');
                let html = '<strong>Preview:</strong> ' + d.periods_elapsed + ' ' + unit + ' after due date';
                const calcMode = document.getElementById('penalty_period_calculation')?.value || '';
                if (calcMode === 'calendar_months') {
                    html += ' <span class="text-muted">(calendar month boundaries)</span>';
                } else if (calcMode === 'thirty_day_buckets') {
                    html += ' <span class="text-muted">(30-day buckets)</span>';
                }
                if (tierRange) {
                    html += ' → <strong>' + tierRange + '</strong>';
                }
                html += '<br>Base <strong>' + d.base_official_fee.toFixed(2) + '</strong>';
                if (d.tier_type === 'surcharge_percent') {
                    const pct = parseFloat(d.active_tier?.value || 0);
                    html += ', Surcharge <strong>+' + pct + '%</strong>';
                    if (d.penalty_amount > 0) {
                        html += ' (<strong>+' + d.penalty_amount.toFixed(2) + '</strong>)';
                    }
                } else if (d.tier_type === 'fixed_surcharge') {
                    html += ', Surcharge <strong>+' + parseFloat(d.active_tier?.value || 0).toFixed(2) + '</strong>';
                } else if (d.tier_type === 'multiplier') {
                    const mult = parseFloat(d.active_tier?.value || 1);
                    html += ', Multiplier <strong>' + mult + '×</strong>';
                    if (d.penalty_amount > 0) {
                        html += ', Penalty <strong>+' + d.penalty_amount.toFixed(2) + '</strong>';
                    }
                } else if (d.penalty_amount > 0) {
                    html += ', Penalty <strong>+' + d.penalty_amount.toFixed(2) + '</strong>';
                } else if (d.adjustment_amount < 0) {
                    html += ', Adjustment <strong>' + d.adjustment_amount.toFixed(2) + '</strong>';
                }
                html += ', Total <strong>' + d.total_official_fee.toFixed(2) + '</strong>';
                if (d.effect_description) {
                    html += '<br><span class="text-muted">' + d.effect_description + '</span>';
                }
                if (d.tier_label) {
                    html += ' <em>(' + d.tier_label + ')</em>';
                }
                if (d.tier_type === 'multiplier' && parseFloat(d.active_tier?.value || 0) > 1) {
                    html += '<br><span class="text-muted">Formula: ' + d.base_official_fee.toFixed(2) + ' × ' + parseFloat(d.active_tier.value) + ' = ' + d.total_official_fee.toFixed(2) + '</span>';
                }
                if (d.tier_type === 'multiplier' && d.active_tier?.label && /doubl/i.test(d.active_tier.label) && parseFloat(d.active_tier.value) !== 2) {
                    html += '<br><span class="text-warning"><i class="fas fa-exclamation-triangle"></i> Label says "doubled" but multiplier is ' + parseFloat(d.active_tier.value) + ' — use <strong>2</strong> for double (2× base).</span>';
                }
                resultBox.innerHTML = html;
            })
            .catch(() => {
                resultBox.classList.remove('d-none');
                resultBox.classList.add('alert-danger');
                resultBox.textContent = 'Could not calculate preview.';
            });
    });

    togglePenaltySection();
    updatePeriodLabels();
    updateAllValueHints();
});
</script>
@endpush
