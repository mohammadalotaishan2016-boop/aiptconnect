@php
    $cfg = old('due_base_date')
        ? null
        : (isset($rule) ? $rule->due_date_config : ($dueDateDefaults ?? \Modules\Patent\Support\OfficialFeeDueDateCalculator::defaultConfig()));

    $baseDate = old('due_base_date', $cfg['base_date'] ?? 'filing_date');
    $fallbacks = old('due_base_fallbacks', $cfg['base_date_fallbacks'] ?? ['pct_date', 'priority_date']);
    $yearsFormula = old('due_years_formula', $cfg['years_formula'] ?? 'fee_year');
    $yearsOffset = old('due_years_offset', $cfg['years_offset'] ?? 0);
    $monthsOffset = old('due_months_offset', $cfg['months_offset'] ?? 0);
    $daysOffset = old('due_days_offset', $cfg['days_offset'] ?? 0);
    $dayRule = old('due_day_rule', $cfg['day_rule'] ?? 'same_day');
    $fixedDay = old('due_fixed_day', $cfg['fixed_day'] ?? '');
    <!-- $forceMonth = old('due_force_month', $cfg['force_month'] ?? (isset($rule) ? $rule->due_date_month : '')); -->
    $forceMonth =old('due_force_month', $cfg['force_month'] ?? '');
    $graceEnabled = old('due_grace_enabled', ($cfg['grace_period']['enabled'] ?? false) ? '1' : '0');
    $graceUnit = old('due_grace_unit', $cfg['grace_period']['unit'] ?? 'months');
    $graceAmount = old('due_grace_amount', $cfg['grace_period']['amount'] ?? 0);
    $graceEndRule = old('due_grace_end_rule', $cfg['grace_period']['end_rule'] ?? 'same_day');
    $ruleNotes = old('due_rule_notes', $cfg['notes'] ?? '');

    $calcClass = \Modules\Patent\Support\OfficialFeeDueDateCalculator::class;
    $dueCases = old('due_base_date') !== null
        ? $calcClass::normalizeCases($calcClass::casesFromInput(['due_cases' => old('due_cases', [])]))
        : ($cfg['cases'] ?? []);
    $caseIssues = $calcClass::analyzeCases(['cases' => $dueCases]);
    $blankCase = $calcClass::normalizeCases([[
        'key' => '__KEY__',
        'label' => '',
        'base_date_fallbacks' => ['pct_date', 'priority_date'],
    ]])[0];
@endphp

<div class="card border-primary mt-4" id="due-date-rules-card">
    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <strong><i class="fas fa-calendar-alt me-1"></i>{{ __('Due Date Calculation Rules') }}</strong>
            <div class="small opacity-75">{{ __('Configure how annuity due dates are computed for this country (filing / PCT / grant / priority, offsets, day alignment).') }}</div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <select id="due_preset" class="form-select form-select-sm" style="min-width: 240px;">
                <option value="">{{ __('— Apply a preset template —') }}</option>
                @foreach(($dueDatePresets ?? []) as $key => $preset)
                    <option value="{{ $key }}">{{ $preset['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="card-body">
        <div class="alert alert-light border small mb-3" id="due-preset-help">
            {{ __('Presets cover common office patterns (EPO end-of-month, PCT anniversary, grant-based, PCT+2, legacy fixed month). Adjust any field after applying a preset.') }}
        </div>

        <h6 class="fw-bold mb-1"><i class="fas fa-layer-group me-1"></i>{{ __('Default calculation') }}</h6>
        <div class="form-text mb-3">{{ __('Used for every application when no case below matches (or when there are no cases).') }}</div>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="due_base_date">{{ __('Primary base date') }} <span class="text-danger">*</span></label>
                <select name="due_base_date" id="due_base_date" class="form-select" required>
                    @foreach(($dueBaseOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ $baseDate === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">{{ __('Fallback base dates') }}</label>
                <select name="due_base_fallbacks[]" id="due_base_fallbacks" class="form-select" multiple size="4">
                    @foreach(($dueBaseOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ in_array($key, (array) $fallbacks, true) ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="form-text">{{ __('Used when the primary date is missing on the filing. Hold Ctrl/Cmd to select multiple.') }}</div>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="due_years_formula">{{ __('Years formula') }} <span class="text-danger">*</span></label>
                <select name="due_years_formula" id="due_years_formula" class="form-select" required>
                    @foreach(($dueFormulaOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ $yearsFormula === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="due_years_offset">{{ __('Years offset') }}</label>
                <input type="number" name="due_years_offset" id="due_years_offset" class="form-control"
                       value="{{ $yearsOffset }}" min="-20" max="20">
                <div class="form-text">{{ __('For “fee year + offset”, e.g. 1 → PCT+2 for year 1.') }}</div>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="due_months_offset">{{ __('Months ±') }}</label>
                <input type="number" name="due_months_offset" id="due_months_offset" class="form-control"
                       value="{{ $monthsOffset }}" min="-24" max="24">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="due_days_offset">{{ __('Days ±') }}</label>
                <input type="number" name="due_days_offset" id="due_days_offset" class="form-control"
                       value="{{ $daysOffset }}" min="-365" max="365">
            </div>

            <div class="col-md-4">
                <label class="form-label" for="due_day_rule">{{ __('Day alignment') }} <span class="text-danger">*</span></label>
                <select name="due_day_rule" id="due_day_rule" class="form-select" required>
                    @foreach(($dueDayRuleOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ $dayRule === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4" id="due-fixed-day-wrap">
                <label class="form-label" for="due_fixed_day">{{ __('Fixed day of month') }}</label>
                <input type="number" name="due_fixed_day" id="due_fixed_day" class="form-control"
                       value="{{ $fixedDay }}" min="1" max="31" placeholder="1–31">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="due_force_month">{{ __('Force calendar month (optional)') }}</label>
                <select name="due_force_month" id="due_force_month" class="form-select">
                    <option value="">{{ __('— None (use anniversary month) —') }}</option>
                    @foreach(($months ?? []) as $num => $name)
                        <option value="{{ $num }}" {{ (string) $forceMonth === (string) $num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
                <div class="form-text">{{ __('Legacy behaviour: keep anniversary year but force e.g. always April.') }}</div>
            </div>

            {{-- Keep due_date_month in sync for DB NOT NULL legacy column --}}
            <input type="hidden" name="due_date_month" id="due_date_month" value="{{ $forceMonth ?: (isset($rule) ? $rule->due_date_month : 1) }}">

            <div class="col-12">
                <div class="border rounded p-3 bg-light">
                    <div class="form-check form-switch mb-2">
                        <input type="hidden" name="due_grace_enabled" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" id="due_grace_enabled"
                               name="due_grace_enabled" value="1" {{ $graceEnabled == '1' || $graceEnabled === true || $graceEnabled === 1 ? 'checked' : '' }}>
                        <label class="form-check-label" for="due_grace_enabled">{{ __('Enable grace period after due date') }}</label>
                    </div>
                    <div class="row g-2" id="due-grace-fields">
                        <div class="col-md-3">
                            <label class="form-label" for="due_grace_amount">{{ __('Grace amount') }}</label>
                            <input type="number" name="due_grace_amount" id="due_grace_amount" class="form-control"
                                   value="{{ $graceAmount }}" min="0" max="365">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="due_grace_unit">{{ __('Unit') }}</label>
                            <select name="due_grace_unit" id="due_grace_unit" class="form-select">
                                <option value="months" {{ $graceUnit === 'months' ? 'selected' : '' }}>{{ __('Months') }}</option>
                                <option value="days" {{ $graceUnit === 'days' ? 'selected' : '' }}>{{ __('Days') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="due_grace_end_rule">{{ __('Grace end rule') }}</label>
                            <select name="due_grace_end_rule" id="due_grace_end_rule" class="form-select">
                                <option value="same_day" {{ $graceEndRule === 'same_day' ? 'selected' : '' }}>{{ __('Same day after offset') }}</option>
                                <option value="end_of_month" {{ $graceEndRule === 'end_of_month' ? 'selected' : '' }}>{{ __('Last day of that month (EPO-style)') }}</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-12">
                <label class="form-label" for="due_rule_notes">{{ __('Rule notes (internal)') }}</label>
                <input type="text" name="due_rule_notes" id="due_rule_notes" class="form-control"
                       value="{{ $ruleNotes }}" maxlength="500" placeholder="e.g. EPO Rule 51 / SA practice">
            </div>

            <div class="col-12">
                <hr class="my-2">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <h6 class="fw-bold mb-1"><i class="fas fa-random me-1"></i>{{ __('Cases — different calculation per situation') }}
                            <span class="badge bg-secondary ms-1" id="due-cases-count">{{ count($dueCases) }}</span>
                        </h6>
                        <div class="form-text mt-0">
                            {{ __('Use cases when the same fee year is calculated differently depending on the application, e.g. PCT vs regular filing, main vs divisional, granted vs not granted, or filings before a law change. Cases are checked top to bottom; the first one whose conditions all match is used, otherwise the default calculation above applies.') }}
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary" id="btn-add-due-case">
                        <i class="fas fa-plus me-1"></i>{{ __('Add case') }}
                    </button>
                </div>

                <div id="due-case-issues">
                    @foreach($caseIssues as $issue)
                        <div class="alert alert-{{ $issue['level'] === 'error' ? 'danger' : 'warning' }} py-2 small mb-2">
                            <i class="fas fa-exclamation-triangle me-1"></i>{{ $issue['message'] }}
                        </div>
                    @endforeach
                </div>

                <div id="due-cases-list">
                    @foreach($dueCases as $i => $case)
                        @include('patent::official_fees.partials.due_case_card', ['case' => $case, 'idx' => $i])
                    @endforeach
                </div>
                <div id="due-cases-empty" class="text-muted small border rounded p-3 text-center {{ count($dueCases) ? 'd-none' : '' }}">
                    {{ __('No cases — every application uses the default calculation.') }}
                </div>

                <template id="due-case-template">
                    @include('patent::official_fees.partials.due_case_card', ['case' => $blankCase, 'idx' => '__INDEX__'])
                </template>
            </div>

            <div class="col-12">
                <div class="form-check">
                    <input type="hidden" name="apply_due_rules_to_all_years" value="0">
                    <input class="form-check-input" type="checkbox" id="apply_due_rules_to_all_years"
                           name="apply_due_rules_to_all_years" value="1">
                    <label class="form-check-label" for="apply_due_rules_to_all_years">
                        <strong>{{ __('Apply these due-date rules (default + all cases) to ALL fee years for this country + applicant type') }}</strong>
                    </label>
                    <div class="form-text">{{ __('Recommended: offices usually use the same due-date logic for every year; only the fee amount changes. Fee amounts are not copied.') }}</div>
                </div>
            </div>
        </div>

        <hr class="my-4">

        <div class="row g-3 align-items-end">
            <div class="col-12">
                <h6 class="mb-0"><i class="fas fa-flask me-1"></i>{{ __('Live preview with sample dates') }}</h6>
                <div class="form-text mb-2">{{ __('Enter sample dates as they would appear on a country filing. Preview does not save.') }}</div>
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('Filing date') }}</label>
                <input type="date" id="preview_filing_date" class="form-control" value="{{ date('Y-m-d', strtotime('-3 years')) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('PCT date') }}</label>
                <input type="date" id="preview_pct_date" class="form-control" value="{{ date('Y-m-d', strtotime('-4 years')) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('Priority date') }}</label>
                <input type="date" id="preview_priority_date" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('Grant date') }}</label>
                <input type="date" id="preview_grant_date" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('Publication date') }}</label>
                <input type="date" id="preview_publication_date" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label">{{ __('National-phase entry') }}</label>
                <input type="date" id="preview_national_phase_entry_date" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Route') }}</label>
                <select id="preview_route" class="form-select">
                    <option value="">{{ __('— Unknown —') }}</option>
                    @foreach(($dueRouteOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ $key === 'PCT' ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('Application') }}</label>
                <select id="preview_is_divisional" class="form-select">
                    <option value="0">{{ __('Main application') }}</option>
                    <option value="1">{{ __('Divisional / sub-application') }}</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('From year') }}</label>
                <input type="number" id="preview_from_year" class="form-control" value="1" min="1" max="20">
            </div>
            <div class="col-md-3">
                <label class="form-label">{{ __('To year') }}</label>
                <input type="number" id="preview_to_year" class="form-control" value="5" min="1" max="20">
            </div>
            <div class="col-md-6 mt-md-4 pt-md-2">
                <button type="button" class="btn btn-outline-primary" id="btn-preview-due-dates">
                    <i class="fas fa-calculator me-1"></i>{{ __('Preview due dates') }}
                </button>
            </div>
            <div class="col-12">
                <div id="due-preview-summary" class="small text-muted mb-2"></div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0" id="due-preview-table">
                        <thead class="table-light">
                            <tr>
                                <th>{{ __('Year') }}</th>
                                <th>{{ __('Case used') }}</th>
                                <th>{{ __('Due date') }}</th>
                                <th>{{ __('Grace ends') }}</th>
                                <th>{{ __('Base used') }}</th>
                                <th>{{ __('Explanation') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="6" class="text-muted text-center">{{ __('Click “Preview due dates” to calculate.') }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
window.OFFICIAL_FEE_DUE_PRESETS = @json($dueDatePresets ?? []);
window.OFFICIAL_FEE_PREVIEW_URL = @json(route('patent.official-fees.api.preview-due-dates'));
</script>
<script>
(function () {
    const presets = window.OFFICIAL_FEE_DUE_PRESETS || {};
    const previewUrl = window.OFFICIAL_FEE_PREVIEW_URL;

    function syncForceMonthHidden() {
        const force = document.getElementById('due_force_month');
        const hidden = document.getElementById('due_date_month');
        if (!force || !hidden) return;
        hidden.value = force.value || hidden.value || '1';
    }

    function toggleFixedDay() {
        const rule = document.getElementById('due_day_rule')?.value;
        const wrap = document.getElementById('due-fixed-day-wrap');
        if (wrap) wrap.style.display = rule === 'fixed_day' ? '' : 'none';
    }

    function applyPreset(key) {
        const preset = presets[key];
        if (!preset || !preset.config) return;
        const c = preset.config;
        const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
        setVal('due_base_date', c.base_date);
        setVal('due_years_formula', c.years_formula);
        setVal('due_years_offset', c.years_offset ?? 0);
        setVal('due_months_offset', c.months_offset ?? 0);
        setVal('due_days_offset', c.days_offset ?? 0);
        setVal('due_day_rule', c.day_rule);
        setVal('due_fixed_day', c.fixed_day ?? '');
        setVal('due_force_month', c.force_month ?? '');
        setVal('due_rule_notes', c.notes ?? '');
        const fb = document.getElementById('due_base_fallbacks');
        if (fb) {
            const wanted = c.base_date_fallbacks || [];
            Array.from(fb.options).forEach(opt => { opt.selected = wanted.includes(opt.value); });
        }
        const grace = c.grace_period || {};
        const graceCb = document.getElementById('due_grace_enabled');
        if (graceCb) graceCb.checked = !!grace.enabled;
        setVal('due_grace_amount', grace.amount ?? 0);
        setVal('due_grace_unit', grace.unit ?? 'months');
        setVal('due_grace_end_rule', grace.end_rule ?? 'same_day');
        const help = document.getElementById('due-preset-help');
        if (help) help.textContent = preset.description || '';
        toggleFixedDay();
        syncForceMonthHidden();
    }

    function collectPreviewPayload() {
        const fd = new FormData();
        const map = {
            due_base_date: 'due_base_date',
            due_years_formula: 'due_years_formula',
            due_years_offset: 'due_years_offset',
            due_months_offset: 'due_months_offset',
            due_days_offset: 'due_days_offset',
            due_day_rule: 'due_day_rule',
            due_fixed_day: 'due_fixed_day',
            due_force_month: 'due_force_month',
            due_grace_unit: 'due_grace_unit',
            due_grace_amount: 'due_grace_amount',
            due_grace_end_rule: 'due_grace_end_rule',
        };
        Object.keys(map).forEach(id => {
            const el = document.getElementById(id);
            if (el && el.value !== '') fd.append(map[id], el.value);
        });
        fd.append('due_grace_enabled', document.getElementById('due_grace_enabled')?.checked ? '1' : '0');
        const fb = document.getElementById('due_base_fallbacks');
        if (fb) Array.from(fb.selectedOptions).forEach(o => fd.append('due_base_fallbacks[]', o.value));

        const dates = {
            filing_date: 'preview_filing_date',
            pct_date: 'preview_pct_date',
            priority_date: 'preview_priority_date',
            grant_date: 'preview_grant_date',
            publication_date: 'preview_publication_date',
            national_phase_entry_date: 'preview_national_phase_entry_date',
        };
        Object.entries(dates).forEach(([key, id]) => {
            const el = document.getElementById(id);
            if (el && el.value) fd.append(key, el.value);
        });
        const route = document.getElementById('preview_route')?.value;
        if (route) fd.append('route', route);
        fd.append('is_divisional', document.getElementById('preview_is_divisional')?.value || '0');

        reindexCases();
        caseFields(document.getElementById('due-cases-list')).forEach(el => {
            if (el.type === 'checkbox' && !el.checked) return;
            if (el.tagName === 'SELECT' && el.multiple) {
                Array.from(el.selectedOptions).forEach(o => fd.append(el.name, o.value));
                return;
            }
            fd.append(el.name, el.value);
        });

        fd.append('from_year', document.getElementById('preview_from_year')?.value || '1');
        fd.append('to_year', document.getElementById('preview_to_year')?.value || '5');

        const token = document.querySelector('meta[name="csrf-token"]')?.content
            || document.querySelector('input[name="_token"]')?.value;
        if (token) fd.append('_token', token);
        return fd;
    }

    async function runPreview() {
        const tbody = document.querySelector('#due-preview-table tbody');
        const summary = document.getElementById('due-preview-summary');
        if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted">Calculating…</td></tr>';
        try {
            const res = await fetch(previewUrl, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                },
                body: collectPreviewPayload(),
            });
            const data = await res.json();
            if (!data.success) {
                const msg = data.message || Object.values(data.errors || {}).flat().join(' ') || 'Preview failed';
                if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-danger">${esc(msg)}</td></tr>`;
                if (summary) summary.textContent = '';
                return;
            }
            if (summary) summary.textContent = data.summary || '';
            renderIssues(data.issues || []);
            if (!tbody) return;
            if (!data.years || !data.years.length) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-muted text-center">No rows</td></tr>';
                return;
            }
            tbody.innerHTML = data.years.map(y => {
                if (y.error) {
                    return `<tr><td>${y.fee_year}</td><td colspan="5" class="text-danger">${esc(y.error)}</td></tr>`;
                }
                const warn = (y.warnings && y.warnings.length)
                    ? `<div class="text-warning small">${esc(y.warnings.join(' '))}</div>` : '';
                const isCase = y.case_index !== null && y.case_index !== undefined;
                const caseBadge = `<span class="badge ${isCase ? 'bg-primary' : 'bg-secondary'}">${isCase ? '#' + (y.case_index + 1) + ' ' : ''}${esc(y.case_label || 'Default')}</span>`
                    + ((y.case_reasons && y.case_reasons.length) ? `<div class="small text-muted">${esc(y.case_reasons.join(', '))}</div>` : '');
                let combine = '';
                if (y.combine && !y.combine.skipped) {
                    combine = `<div class="small text-muted">${y.combine.mode === 'later' ? 'Later' : 'Earlier'} of ${esc(y.combine.primary_due_date)} / ${esc(y.combine.secondary_due_date)}</div>`;
                }
                return `<tr>
                    <td><strong>${y.fee_year}</strong></td>
                    <td>${caseBadge}</td>
                    <td>${esc(y.due_date || '—')}${combine}</td>
                    <td>${esc(y.grace_period_end || '—')}</td>
                    <td><code>${esc(y.base_date_used || '')}</code><br><small>${esc(y.base_date_value || '')}</small></td>
                    <td><small>${esc(y.explanation || '')}</small>${warn}</td>
                </tr>`;
            }).join('');
        } catch (e) {
            if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="text-danger">${esc(e.message)}</td></tr>`;
        }
    }

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
    }

    function renderIssues(issues) {
        const box = document.getElementById('due-case-issues');
        if (!box) return;
        box.innerHTML = issues.map(i => `<div class="alert alert-${i.level === 'error' ? 'danger' : 'warning'} py-2 small mb-2">
            <i class="fas fa-exclamation-triangle me-1"></i>${esc(i.message)}</div>`).join('');
    }

    /* ---------- Cases manager ---------- */
    const casesList = document.getElementById('due-cases-list');
    const caseTemplate = document.getElementById('due-case-template');
    const dateLabels = @json($dueBaseOptions ?? []);

    function caseCards() {
        return casesList ? Array.from(casesList.querySelectorAll(':scope > [data-case-card]')) : [];
    }

    /** Named case inputs; plain string matching because brackets inside attribute selectors are fragile. */
    function caseFields(scope) {
        return scope ? Array.from(scope.querySelectorAll('[name]')).filter(el => el.name.startsWith('due_cases[')) : [];
    }

    function field(card, suffix) {
        const matches = caseFields(card).filter(el => el.name.endsWith(suffix));
        return matches.find(el => el.type !== 'hidden') || matches[0] || null;
    }

    function reindexCases() {
        caseCards().forEach((card, i) => {
            caseFields(card).forEach(el => {
                el.name = el.name.replace(/^due_cases\[[^\]]*\]/, `due_cases[${i}]`);
            });
            const num = card.querySelector('.due-case-number');
            if (num) num.textContent = '#' + (i + 1);
        });
        const count = caseCards().length;
        const badge = document.getElementById('due-cases-count');
        if (badge) badge.textContent = count;
        document.getElementById('due-cases-empty')?.classList.toggle('d-none', count > 0);
    }

    function newKey() {
        return 'case_' + Math.random().toString(36).slice(2, 10);
    }

    function buildCardFromTemplate() {
        const wrap = document.createElement('div');
        wrap.innerHTML = caseTemplate.innerHTML.replaceAll('__INDEX__', String(caseCards().length));
        const card = wrap.firstElementChild;
        card.querySelector('[data-case-key]').value = newKey();
        return card;
    }

    /** name suffix after due_cases[i] → value (string or array), skipping checkbox companion hiddens. */
    function readCard(card) {
        const data = {};
        caseFields(card).forEach(el => {
            const suffix = el.name.replace(/^due_cases\[[^\]]*\]/, '');
            if (el.type === 'hidden') return;
            if (el.type === 'checkbox') { data[suffix] = el.checked; return; }
            if (el.tagName === 'SELECT' && el.multiple) { data[suffix] = Array.from(el.selectedOptions).map(o => o.value); return; }
            data[suffix] = el.value;
        });
        return data;
    }

    function writeCard(card, data) {
        caseFields(card).forEach(el => {
            const suffix = el.name.replace(/^due_cases\[[^\]]*\]/, '');
            if (el.type === 'hidden' || !(suffix in data)) return;
            const val = data[suffix];
            if (el.type === 'checkbox') { el.checked = !!val; return; }
            if (el.tagName === 'SELECT' && el.multiple) {
                const wanted = (Array.isArray(val) ? val : []).map(String);
                Array.from(el.options).forEach(o => { o.selected = wanted.includes(o.value); });
                return;
            }
            el.value = val ?? '';
        });
    }

    function refreshCard(card) {
        const dayRule = card.querySelector('[data-day-rule]')?.value;
        card.querySelector('[data-fixed-day-wrap]')?.classList.toggle('d-none', dayRule !== 'fixed_day');

        const graceOn = card.querySelector('[data-grace-enabled]')?.checked;
        card.querySelectorAll('[data-grace-field]').forEach(el => el.classList.toggle('d-none', !graceOn));

        const combineOn = (card.querySelector('[data-combine-mode]')?.value || 'none') !== 'none';
        card.querySelectorAll('[data-combine-field]').forEach(el => el.classList.toggle('d-none', !combineOn));
        const combineDay = card.querySelector('[data-combine-day-rule]')?.value;
        if (combineOn) {
            card.querySelector('[data-combine-fixed-day-wrap]')?.classList.toggle('d-none', combineDay !== 'fixed_day');
        }

        const enabled = card.querySelector('[data-case-enabled]')?.checked;
        card.classList.toggle('opacity-75', !enabled);

        const summary = card.querySelector('.due-case-summary');
        if (summary) summary.textContent = describeCard(card);
    }

    function describeCard(card) {
        const d = readCard(card);
        const parts = [];
        if ((d['[routes][]'] || []).length) parts.push('route ' + d['[routes][]'].join(' or '));
        if (d['[application_kind]'] === 'main') parts.push('main application');
        if (d['[application_kind]'] === 'divisional') parts.push('divisional');
        (d['[dates_present][]'] || []).forEach(k => parts.push('has ' + (dateLabels[k] || k)));
        (d['[dates_absent][]'] || []).forEach(k => parts.push('no ' + (dateLabels[k] || k)));
        if (d['[range_field]'] && (d['[range_from]'] || d['[range_to]'])) {
            parts.push((dateLabels[d['[range_field]']] || d['[range_field]'])
                + (d['[range_from]'] ? ' from ' + d['[range_from]'] : '')
                + (d['[range_to]'] ? ' until ' + d['[range_to]'] : ''));
        }
        return 'When: ' + (parts.length ? parts.join(' AND ') : 'always (no conditions)');
    }

    function applyPresetToCard(card, key) {
        const preset = presets[key];
        if (!preset || !preset.config) return;
        const c = preset.config;
        const g = c.grace_period || {};
        writeCard(card, {
            '[base_date]': c.base_date,
            '[base_date_fallbacks][]': c.base_date_fallbacks || [],
            '[years_formula]': c.years_formula,
            '[years_offset]': c.years_offset ?? 0,
            '[months_offset]': c.months_offset ?? 0,
            '[days_offset]': c.days_offset ?? 0,
            '[day_rule]': c.day_rule,
            '[fixed_day]': c.fixed_day ?? '',
            '[force_month]': c.force_month ?? '',
            '[grace_enabled]': !!g.enabled,
            '[grace_amount]': g.amount ?? 0,
            '[grace_unit]': g.unit ?? 'months',
            '[grace_end_rule]': g.end_rule ?? 'same_day',
        });
        const label = field(card, '[label]');
        if (label && !label.value.trim()) label.value = preset.label;
        notifyValuesChanged(card);
        refreshCard(card);
    }

    function notifyValuesChanged(card) {
        card.dispatchEvent(new CustomEvent('due-case:values-changed', { bubbles: true }));
    }

    function addCase(afterCard, data) {
        if (caseCards().length >= {{ \Modules\Patent\Support\OfficialFeeDueDateCalculator::MAX_CASES }}) {
            alert('Maximum number of cases reached.');
            return;
        }
        const card = buildCardFromTemplate();
        if (data) writeCard(card, data);
        if (afterCard) afterCard.after(card); else casesList.appendChild(card);
        reindexCases();
        refreshCard(card);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        field(card, '[label]')?.focus();
    }

    if (casesList && caseTemplate) {
        document.getElementById('btn-add-due-case')?.addEventListener('click', () => addCase(null, null));

        casesList.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-case-action]');
            if (!btn) return;
            const card = btn.closest('[data-case-card]');
            const action = btn.dataset.caseAction;
            if (action === 'up' && card.previousElementSibling) {
                card.previousElementSibling.before(card);
            } else if (action === 'down' && card.nextElementSibling) {
                card.nextElementSibling.after(card);
            } else if (action === 'duplicate') {
                const data = readCard(card);
                data['[label]'] = (data['[label]'] || 'Case') + ' (copy)';
                addCase(card, data);
                return;
            } else if (action === 'remove') {
                if (!confirm('Remove this case?')) return;
                card.remove();
            }
            reindexCases();
        });

        casesList.addEventListener('change', function (e) {
            const card = e.target.closest('[data-case-card]');
            if (!card) return;
            if (e.target.classList.contains('due-case-preset')) {
                if (e.target.value) applyPresetToCard(card, e.target.value);
                return;
            }
            refreshCard(card);
        });
        casesList.addEventListener('input', function (e) {
            const card = e.target.closest('[data-case-card]');
            if (card && e.target.type === 'date') refreshCard(card);
        });

        caseCards().forEach(refreshCard);
        reindexCases();
    }

    document.getElementById('due_preset')?.addEventListener('change', function () {
        if (this.value) applyPreset(this.value);
    });
    document.getElementById('due_day_rule')?.addEventListener('change', toggleFixedDay);
    document.getElementById('due_force_month')?.addEventListener('change', syncForceMonthHidden);
    document.getElementById('btn-preview-due-dates')?.addEventListener('click', runPreview);
    document.getElementById('due-date-rules-card')?.closest('form')?.addEventListener('submit', function () {
        syncForceMonthHidden();
        reindexCases();
    });

    toggleFixedDay();
    syncForceMonthHidden();
})();
</script>
