@php
    /** @var array $case normalized case (OfficialFeeDueDateCalculator::normalizeCases) */
    /** @var int|string $idx numeric index, or "__INDEX__" for the JS template */
    $n = "due_cases[{$idx}]";
    $cond = $case['conditions'];
    $grace = $case['grace_period'];
    $combine = $case['combine'];
    $isOn = fn ($v) => $v === true || $v === 1 || $v === '1';
    $dateOptions = $dueBaseOptions ?? [];
@endphp
<div class="card due-case-card mb-3 {{ $isOn($case['enabled']) ? '' : 'opacity-75' }}" data-case-card>
    <div class="card-header bg-light d-flex flex-wrap align-items-center gap-2 py-2">
        <span class="badge bg-primary due-case-number" title="{{ __('Checked in this order — first match wins') }}">#{{ is_numeric($idx) ? $idx + 1 : '' }}</span>
        <input type="hidden" name="{{ $n }}[key]" value="{{ $case['key'] }}" data-case-key>
        <input type="text" name="{{ $n }}[label]" value="{{ $case['label'] }}" maxlength="120"
               class="form-control form-control-sm fw-semibold" style="max-width: 280px;"
               placeholder="{{ __('Case name, e.g. PCT granted') }}">
        <div class="form-check form-switch mb-0 ms-1">
            <input type="hidden" name="{{ $n }}[enabled]" value="0">
            <input class="form-check-input" type="checkbox" name="{{ $n }}[enabled]" value="1" data-case-enabled
                   {{ $isOn($case['enabled']) ? 'checked' : '' }}>
            <label class="form-check-label small">{{ __('Enabled') }}</label>
        </div>
        <small class="text-muted flex-grow-1 due-case-summary"></small>
        <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-secondary" data-case-action="up" title="{{ __('Move up') }}"><i class="fas fa-arrow-up"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-case-action="down" title="{{ __('Move down') }}"><i class="fas fa-arrow-down"></i></button>
            <button type="button" class="btn btn-outline-secondary" data-case-action="duplicate" title="{{ __('Duplicate') }}"><i class="fas fa-copy"></i></button>
            <button type="button" class="btn btn-outline-danger" data-case-action="remove" title="{{ __('Remove') }}"><i class="fas fa-trash"></i></button>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-2">
            <div class="col-12">
                <div class="small fw-bold text-uppercase text-secondary mb-1">
                    <i class="fas fa-filter me-1"></i>{{ __('When — all selected conditions must be true') }}
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Route is any of') }}</label>
                <select name="{{ $n }}[routes][]" class="form-select form-select-sm" multiple data-placeholder="{{ __('Any route') }}">
                    @foreach(($dueRouteOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ in_array($key, $cond['routes'], true) ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Application') }}</label>
                <select name="{{ $n }}[application_kind]" class="form-select form-select-sm">
                    @foreach(($dueKindOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ $cond['application_kind'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Has these dates') }}</label>
                <select name="{{ $n }}[dates_present][]" class="form-select form-select-sm" multiple data-placeholder="{{ __('No requirement') }}">
                    @foreach($dateOptions as $key => $label)
                        <option value="{{ $key }}" {{ in_array($key, $cond['dates_present'], true) ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Is missing these dates') }}</label>
                <select name="{{ $n }}[dates_absent][]" class="form-select form-select-sm" multiple data-placeholder="{{ __('No requirement') }}">
                    @foreach($dateOptions as $key => $label)
                        <option value="{{ $key }}" {{ in_array($key, $cond['dates_absent'], true) ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Date range on') }}</label>
                <select name="{{ $n }}[range_field]" class="form-select form-select-sm">
                    <option value="">{{ __('— No date range —') }}</option>
                    @foreach($dateOptions as $key => $label)
                        <option value="{{ $key }}" {{ $cond['date_range']['field'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('From') }}</label>
                <input type="date" name="{{ $n }}[range_from]" value="{{ $cond['date_range']['from'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('To') }}</label>
                <input type="date" name="{{ $n }}[range_to]" value="{{ $cond['date_range']['to'] }}" class="form-control form-control-sm">
            </div>

            <div class="col-12 mt-3 d-flex flex-wrap align-items-center gap-2">
                <div class="small fw-bold text-uppercase text-secondary">
                    <i class="fas fa-calculator me-1"></i>{{ __('Then calculate the due date') }}
                </div>
                <select class="form-select form-select-sm due-case-preset" style="width: 300px;">
                    <option value="">{{ __('— Fill from a preset template —') }}</option>
                    @foreach(($dueDatePresets ?? []) as $key => $preset)
                        <option value="{{ $key }}">{{ $preset['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Primary base date') }}</label>
                <select name="{{ $n }}[base_date]" class="form-select form-select-sm">
                    @foreach($dateOptions as $key => $label)
                        <option value="{{ $key }}" {{ $case['base_date'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Fallback base dates') }}</label>
                <select name="{{ $n }}[base_date_fallbacks][]" class="form-select form-select-sm" multiple data-placeholder="{{ __('None') }}">
                    @foreach($dateOptions as $key => $label)
                        <option value="{{ $key }}" {{ in_array($key, $case['base_date_fallbacks'], true) ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small mb-1">{{ __('Years formula') }}</label>
                <select name="{{ $n }}[years_formula]" class="form-select form-select-sm">
                    @foreach(($dueFormulaOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ $case['years_formula'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('Years offset') }}</label>
                <input type="number" name="{{ $n }}[years_offset]" value="{{ $case['years_offset'] }}" min="-20" max="20" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('Months ±') }}</label>
                <input type="number" name="{{ $n }}[months_offset]" value="{{ $case['months_offset'] }}" min="-24" max="24" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('Days ±') }}</label>
                <input type="number" name="{{ $n }}[days_offset]" value="{{ $case['days_offset'] }}" min="-365" max="365" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">{{ __('Day alignment') }}</label>
                <select name="{{ $n }}[day_rule]" class="form-select form-select-sm" data-day-rule>
                    @foreach(($dueDayRuleOptions ?? []) as $key => $label)
                        <option value="{{ $key }}" {{ $case['day_rule'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1" data-fixed-day-wrap>
                <label class="form-label small mb-1">{{ __('Day') }}</label>
                <input type="number" name="{{ $n }}[fixed_day]" value="{{ $case['fixed_day'] }}" min="1" max="31" class="form-control form-control-sm">
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">{{ __('Force month') }}</label>
                <select name="{{ $n }}[force_month]" class="form-select form-select-sm">
                    <option value="">{{ __('— None —') }}</option>
                    @foreach(($months ?? []) as $num => $name)
                        <option value="{{ $num }}" {{ (string) $case['force_month'] === (string) $num ? 'selected' : '' }}>{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <div class="form-check form-switch mt-4">
                    <input type="hidden" name="{{ $n }}[grace_enabled]" value="0">
                    <input class="form-check-input" type="checkbox" name="{{ $n }}[grace_enabled]" value="1" data-grace-enabled
                           {{ $isOn($grace['enabled']) ? 'checked' : '' }}>
                    <label class="form-check-label small">{{ __('Grace period') }}</label>
                </div>
            </div>
            <div class="col-md-2" data-grace-field>
                <label class="form-label small mb-1">{{ __('Grace amount') }}</label>
                <input type="number" name="{{ $n }}[grace_amount]" value="{{ $grace['amount'] }}" min="0" max="365" class="form-control form-control-sm">
            </div>
            <div class="col-md-2" data-grace-field>
                <label class="form-label small mb-1">{{ __('Unit') }}</label>
                <select name="{{ $n }}[grace_unit]" class="form-select form-select-sm">
                    <option value="months" {{ $grace['unit'] === 'months' ? 'selected' : '' }}>{{ __('Months') }}</option>
                    <option value="days" {{ $grace['unit'] === 'days' ? 'selected' : '' }}>{{ __('Days') }}</option>
                </select>
            </div>
            <div class="col-md-5" data-grace-field>
                <label class="form-label small mb-1">{{ __('Grace end rule') }}</label>
                <select name="{{ $n }}[grace_end_rule]" class="form-select form-select-sm">
                    <option value="same_day" {{ $grace['end_rule'] === 'same_day' ? 'selected' : '' }}>{{ __('Same day after offset') }}</option>
                    <option value="end_of_month" {{ $grace['end_rule'] === 'end_of_month' ? 'selected' : '' }}>{{ __('Last day of that month (EPO-style)') }}</option>
                </select>
            </div>

            <div class="col-12 mt-3">
                <div class="border rounded p-2 bg-light">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label small mb-1 fw-bold">
                                <i class="fas fa-code-branch me-1"></i>{{ __('Compare with a second calculation') }}
                            </label>
                            <select name="{{ $n }}[combine_mode]" class="form-select form-select-sm" data-combine-mode>
                                @foreach(($dueCombineOptions ?? []) as $key => $label)
                                    <option value="{{ $key }}" {{ $combine['mode'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 small text-muted" data-combine-field>
                            {{ __('Example: later of the filing anniversary and grant date + 3 months. If the second base date is missing, the first calculation is used.') }}
                        </div>
                        <div class="col-md-4" data-combine-field>
                            <label class="form-label small mb-1">{{ __('Second base date') }}</label>
                            <select name="{{ $n }}[combine_base_date]" class="form-select form-select-sm">
                                @foreach($dateOptions as $key => $label)
                                    <option value="{{ $key }}" {{ $combine['base_date'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4" data-combine-field>
                            <label class="form-label small mb-1">{{ __('Its fallbacks') }}</label>
                            <select name="{{ $n }}[combine_base_date_fallbacks][]" class="form-select form-select-sm" multiple data-placeholder="{{ __('None (skip if missing)') }}">
                                @foreach($dateOptions as $key => $label)
                                    <option value="{{ $key }}" {{ in_array($key, $combine['base_date_fallbacks'], true) ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4" data-combine-field>
                            <label class="form-label small mb-1">{{ __('Years formula') }}</label>
                            <select name="{{ $n }}[combine_years_formula]" class="form-select form-select-sm">
                                @foreach(($dueFormulaOptions ?? []) as $key => $label)
                                    <option value="{{ $key }}" {{ $combine['years_formula'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2" data-combine-field>
                            <label class="form-label small mb-1">{{ __('Years offset') }}</label>
                            <input type="number" name="{{ $n }}[combine_years_offset]" value="{{ $combine['years_offset'] }}" min="-20" max="20" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2" data-combine-field>
                            <label class="form-label small mb-1">{{ __('Months ±') }}</label>
                            <input type="number" name="{{ $n }}[combine_months_offset]" value="{{ $combine['months_offset'] }}" min="-24" max="24" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-2" data-combine-field>
                            <label class="form-label small mb-1">{{ __('Days ±') }}</label>
                            <input type="number" name="{{ $n }}[combine_days_offset]" value="{{ $combine['days_offset'] }}" min="-365" max="365" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4" data-combine-field>
                            <label class="form-label small mb-1">{{ __('Day alignment') }}</label>
                            <select name="{{ $n }}[combine_day_rule]" class="form-select form-select-sm" data-combine-day-rule>
                                @foreach(($dueDayRuleOptions ?? []) as $key => $label)
                                    <option value="{{ $key }}" {{ $combine['day_rule'] === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2" data-combine-field data-combine-fixed-day-wrap>
                            <label class="form-label small mb-1">{{ __('Day') }}</label>
                            <input type="number" name="{{ $n }}[combine_fixed_day]" value="{{ $combine['fixed_day'] }}" min="1" max="31" class="form-control form-control-sm">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label small mb-1">{{ __('Notes') }}</label>
                <input type="text" name="{{ $n }}[notes]" value="{{ $case['notes'] }}" maxlength="500" class="form-control form-control-sm"
                       placeholder="{{ __('Legal basis, e.g. Art. 21 Patent Law') }}">
            </div>
        </div>
    </div>
</div>
