<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Patent\Services\OfficialFeeService;
use Modules\Patent\Support\Currencies;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;

class OfficialFeeController extends Controller
{
    public function __construct(protected OfficialFeeService $officialFeeService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-official-fees-list', ['only' => ['index', 'getByCountryAndType', 'tutorial', 'show']]);
        $this->middleware('permission:patents-official-fees-create', ['only' => ['store', 'create']]);
        $this->middleware('permission:patents-official-fees-edit', ['only' => ['previewDueDates', 'previewPenalty', 'update', 'edit']]);
        $this->middleware('permission:patents-official-fees-delete', ['only' => ['destroy']]);

    }

    /**
     * Display a listing of the official fee rules.
     */
    public function index(Request $request)
    {
        $filters = array_filter(
            $request->only(['country_id', 'applicant_type', 'fee_year', 'status', 'search']),
            fn ($value) => filled($value)
        );

        $rules = $this->officialFeeService->paginate($filters);

        $countries = $this->officialFeeService->countries();
        $applicantTypes = ['corporate' => 'Corporate', 'individual' => 'Individual'];
        $statuses = ['active' => 'Active', 'inactive' => 'Inactive'];
        $years = range(1, 20);

        return view('patent::official_fees.index', compact(
            'rules',
            'countries',
            'applicantTypes',
            'statuses',
            'years'
        ));
    }

    public function create()
    {
        return view('patent::official_fees.create', $this->formOptions());
    }

    /**
     * Arabic illustrated tutorial + interactive sandbox.
     */
    public function tutorial()
    {
        return view('patent::official_fees.tutorial', [
            'dueDatePresets' => OfficialFeeDueDateCalculator::presets(),
            'dueBaseOptions' => OfficialFeeDueDateCalculator::baseDateOptions(),
            'dueFormulaOptions' => OfficialFeeDueDateCalculator::formulaOptions(),
            'dueDayRuleOptions' => OfficialFeeDueDateCalculator::dayRuleOptions(),
            'months' => [
                1 => 'يناير', 2 => 'فبراير', 3 => 'مارس', 4 => 'أبريل',
                5 => 'مايو', 6 => 'يونيو', 7 => 'يوليو', 8 => 'أغسطس',
                9 => 'سبتمبر', 10 => 'أكتوبر', 11 => 'نوفمبر', 12 => 'ديسمبر',
            ],
            'previewUrl' => route('patent.official-fees.api.preview-due-dates'),
            'sandboxScenarios' => [
                [
                    'id' => 'sa_filing',
                    'title' => 'سيناريو 1: ذكرى الإيداع',
                    'goal' => 'احسب سنوات 1–5 من تاريخ إيداع 15/03/2020 بنفس اليوم.',
                    'hint' => 'الأساس = الإيداع · الصيغة = سنة الرسوم · اليوم = نفس اليوم',
                    'expect_year3' => '2023-03-15',
                    'config' => [
                        'due_base_date' => 'filing_date',
                        'due_years_formula' => 'fee_year',
                        'due_years_offset' => 0,
                        'due_day_rule' => 'same_day',
                        'due_force_month' => '',
                        'due_grace_enabled' => false,
                    ],
                    'dates' => [
                        'filing_date' => '2020-03-15',
                        'pct_date' => '2019-06-10',
                        'grant_date' => '',
                    ],
                ],
                [
                    'id' => 'epo',
                    'title' => 'سيناريو 2: أسلوب EPO',
                    'goal' => 'السنة 3 يجب أن تكون 31/03/2022 مع سماح حتى 30/09/2022.',
                    'hint' => 'صيغة N−1 · آخر يوم بالشهر · سماح 6 أشهر بنهاية الشهر',
                    'expect_year3' => '2022-03-31',
                    'expect_grace3' => '2022-09-30',
                    'config' => [
                        'due_base_date' => 'filing_date',
                        'due_years_formula' => 'fee_year_minus_one',
                        'due_years_offset' => 0,
                        'due_day_rule' => 'end_of_month',
                        'due_force_month' => '',
                        'due_grace_enabled' => true,
                        'due_grace_amount' => 6,
                        'due_grace_unit' => 'months',
                        'due_grace_end_rule' => 'end_of_month',
                    ],
                    'dates' => [
                        'filing_date' => '2020-03-15',
                        'pct_date' => '',
                        'grant_date' => '',
                    ],
                ],
                [
                    'id' => 'pct_plus2',
                    'title' => 'سيناريو 3: PCT + سنتان',
                    'goal' => 'السنة 1 = 10/06/2021 (PCT 10/06/2019 + سنتان).',
                    'hint' => 'الأساس = PCT · الصيغة = سنة الرسوم + إزاحة 1',
                    'expect_year1' => '2021-06-10',
                    'config' => [
                        'due_base_date' => 'pct_date',
                        'due_years_formula' => 'fee_year_plus_offset',
                        'due_years_offset' => 1,
                        'due_day_rule' => 'same_day',
                        'due_force_month' => '',
                        'due_grace_enabled' => false,
                    ],
                    'dates' => [
                        'filing_date' => '2020-01-01',
                        'pct_date' => '2019-06-10',
                        'grant_date' => '',
                    ],
                ],
                [
                    'id' => 'grant_fallback',
                    'title' => 'سيناريو 4: المنح مع احتياطي',
                    'goal' => 'اترك المنح فارغاً — يجب أن يستخدم الإيداع كاحتياطي ويظهر تحذير.',
                    'hint' => 'الأساس = المنح · احتياطي = الإيداع · بدون تاريخ منح',
                    'expect_year1' => '2019-01-20',
                    'expect_warning' => true,
                    'config' => [
                        'due_base_date' => 'grant_date',
                        'due_base_fallbacks' => ['filing_date', 'pct_date'],
                        'due_years_formula' => 'fee_year',
                        'due_years_offset' => 0,
                        'due_day_rule' => 'same_day',
                        'due_force_month' => '',
                        'due_grace_enabled' => false,
                    ],
                    'dates' => [
                        'filing_date' => '2018-01-20',
                        'pct_date' => '2017-05-01',
                        'grant_date' => '',
                    ],
                ],
                [
                    'id' => 'legacy_april',
                    'title' => 'سيناريو 5: شهر أبريل الإجباري',
                    'goal' => 'السنة 2 من إيداع 28/11/2020 يجب أن تكون 28/04/2022.',
                    'hint' => 'فرض شهر أبريل مع الإبقاء على يوم الإيداع',
                    'expect_year2' => '2022-04-28',
                    'config' => [
                        'due_base_date' => 'filing_date',
                        'due_years_formula' => 'fee_year',
                        'due_years_offset' => 0,
                        'due_day_rule' => 'same_day',
                        'due_force_month' => 4,
                        'due_grace_enabled' => false,
                    ],
                    'dates' => [
                        'filing_date' => '2020-11-28',
                        'pct_date' => '',
                        'grant_date' => '',
                    ],
                ],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validator = $this->baseValidator($request);

        if ($this->officialFeeService->duplicateExists($request->all())) {
            $validator->errors()->add('fee_year', 'A rule already exists for this country, type, and year combination.');
            return redirect()->back()->withErrors($validator)->withInput();
        }

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // The due-date and penalty builders read many optional keys, so they get the whole input.
        $result = $this->officialFeeService->create($request->all(), $request->user());

        if (($result['reason'] ?? null) === 'invalid') {
            return redirect()->back()
                ->with('error', $result['error'])
                ->withInput();
        }

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error creating official fee rule: ' . $result['error'])
                ->withInput();
        }

        $applied = $result['applied'];

        $message = 'Official fee rule created successfully.';
        if ($applied > 0) {
            $message .= " Due-date rules also applied to {$applied} other year(s) for this country/type.";
        }

        return redirect()->route('patent.official-fees.index')
            ->with('success', $message);
    }

    public function show(int $id)
    {
        $rule = $this->officialFeeService->findWithAuthors($id);

        return view('patent::official_fees.show', array_merge(
            $this->formOptions(),
            compact('rule')
        ));
    }

    public function edit(int $id)
    {
        $rule = $this->officialFeeService->find($id);

        return view('patent::official_fees.edit', array_merge(
            $this->formOptions(),
            ['rule' => $rule]
        ));
    }

    public function update(Request $request, int $id)
    {
        $rule = $this->officialFeeService->find($id);
        $validator = $this->baseValidator($request);

        if ($this->officialFeeService->duplicateExists($request->all(), $id)) {
            $validator->errors()->add('fee_year', 'A rule already exists for this country, type, and year combination.');
            return redirect()->back()->withErrors($validator)->withInput();
        }

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $result = $this->officialFeeService->update($rule, $request->all(), $request->user());

        if (($result['reason'] ?? null) === 'invalid') {
            return redirect()->back()
                ->with('error', $result['error'])
                ->withInput();
        }

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error updating official fee rule: ' . $result['error'])
                ->withInput();
        }

        $applied = $result['applied'];

        $message = 'Official fee rule updated successfully.';
        if ($applied > 0) {
            $message .= " Due-date rules also applied to {$applied} other year(s) for this country/type.";
        }

        return redirect()->route('patent.official-fees.index')
            ->with('success', $message);
    }

    public function destroy($id)
    {
        $result = $this->officialFeeService->delete($id);

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error deleting official fee rule: ' . $result['error']);
        }

        return redirect()->route('patent.official-fees.index')
            ->with('success', 'Official fee rule deleted successfully.');
    }

    public function getByCountryAndType(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'country_id' => 'required|exists:pt_countries,id',
            'applicant_type' => 'required|in:corporate,individual',
            'fee_year' => 'nullable|integer|min:1|max:20',
            'start_year' => 'nullable|integer|min:1|max:20',
            'count' => 'nullable|integer|min:1|max:20',
            'country_detail_id' => 'nullable|integer',
            'route' => 'nullable|string|max:30',
            'is_divisional' => 'nullable|boolean',
            'filing_date' => 'nullable|date',
            'pct_date' => 'nullable|date',
            'priority_date' => 'nullable|date',
            'grant_date' => 'nullable|date',
            'publication_date' => 'nullable|date',
            'national_phase_entry_date' => 'nullable|date',
            'custom_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        return response()->json($this->officialFeeService->rulesForApplication($request->all()));
    }

    /**
     * AJAX: preview due dates for form config + sample dates (years 1–N).
     */
    public function previewDueDates(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'fee_year' => 'nullable|integer|min:1|max:20',
            'from_year' => 'nullable|integer|min:1|max:20',
            'to_year' => 'nullable|integer|min:1|max:20',
            'route' => 'nullable|string|max:30',
            'is_divisional' => 'nullable|boolean',
            'filing_date' => 'nullable|date',
            'pct_date' => 'nullable|date',
            'priority_date' => 'nullable|date',
            'grant_date' => 'nullable|date',
            'publication_date' => 'nullable|date',
            'national_phase_entry_date' => 'nullable|date',
            'custom_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $result = $this->officialFeeService->tryPreviewDueDates($request->all());

        if (($result['reason'] ?? null) === 'invalid') {
            // Also covers "Provide at least one sample date …"
            return response()->json(['success' => false, 'message' => $result['error']], 422);
        }

        if (! $result['success']) {
            return response()->json(['success' => false, 'message' => $result['error']], 500);
        }

        return response()->json($result);
    }

    /**
     * AJAX: preview penalty for a base fee + due date + optional tiers from form.
     */
    public function previewPenalty(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'official_fee' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'as_of_date' => 'nullable|date',
            'grace_period_end' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $result = $this->officialFeeService->tryPreviewPenalty($request->all());

        if (($result['reason'] ?? null) === 'invalid') {
            return response()->json(['success' => false, 'message' => $result['error']], 422);
        }

        return response()->json($result);
    }

    protected function formOptions(): array
    {
        return [
            'countries' => $this->officialFeeService->countries(),
            'applicantTypes' => ['corporate' => 'Corporate', 'individual' => 'Individual'],
            'statuses' => ['active' => 'Active', 'inactive' => 'Inactive'],
            'years' => range(1, 20),
            'months' => [
                1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December',
            ],
            'currencies' => Currencies::all(),
            'penaltyDefaults' => OfficialFeePenaltyCalculator::defaultConfig(),
            'dueDateDefaults' => OfficialFeeDueDateCalculator::defaultConfig(),
            'dueDatePresets' => OfficialFeeDueDateCalculator::presets(),
            'dueBaseOptions' => OfficialFeeDueDateCalculator::baseDateOptions(),
            'dueFormulaOptions' => OfficialFeeDueDateCalculator::formulaOptions(),
            'dueDayRuleOptions' => OfficialFeeDueDateCalculator::dayRuleOptions(),
            'dueRouteOptions' => OfficialFeeDueDateCalculator::routeOptions(),
            'dueKindOptions' => OfficialFeeDueDateCalculator::applicationKindOptions(),
            'dueCombineOptions' => OfficialFeeDueDateCalculator::combineModeOptions(),
        ];
    }

    protected function baseValidator(Request $request)
    {
        return Validator::make($request->all(), [
            'country_id' => 'required|exists:pt_countries,id',
            'applicant_type' => 'required|in:corporate,individual',
            'fee_year' => 'required|integer|min:1|max:20',
            'due_date_month' => 'nullable|integer|min:1|max:12',
            'official_fee' => 'required|numeric|min:0',
            'currency' => ['required', 'string', 'size:3', Rule::in(Currencies::codes())],
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:1000',
            'due_base_date' => 'nullable|string',
            'due_base_fallbacks' => 'nullable|array',
            'due_base_fallbacks.*' => 'nullable|string',
            'due_years_formula' => 'nullable|string',
            'due_years_offset' => 'nullable|integer|min:-20|max:20',
            'due_months_offset' => 'nullable|integer|min:-24|max:24',
            'due_days_offset' => 'nullable|integer|min:-365|max:365',
            'due_day_rule' => 'nullable|string',
            'due_fixed_day' => 'nullable|integer|min:1|max:31',
            'due_force_month' => 'nullable|integer|min:1|max:12',
            'due_grace_enabled' => 'nullable|boolean',
            'due_grace_unit' => 'nullable|in:days,months',
            'due_grace_amount' => 'nullable|integer|min:0|max:365',
            'due_grace_end_rule' => 'nullable|in:same_day,end_of_month',
            'apply_due_rules_to_all_years' => 'nullable|boolean',
            'due_cases' => 'nullable|array|max:' . OfficialFeeDueDateCalculator::MAX_CASES,
            'due_cases.*.label' => 'nullable|string|max:120',
            'due_cases.*.routes' => 'nullable|array',
            'due_cases.*.routes.*' => ['nullable', Rule::in(array_keys(OfficialFeeDueDateCalculator::routeOptions()))],
            'due_cases.*.application_kind' => ['nullable', Rule::in(array_keys(OfficialFeeDueDateCalculator::applicationKindOptions()))],
            'due_cases.*.dates_present' => 'nullable|array',
            'due_cases.*.dates_absent' => 'nullable|array',
            'due_cases.*.range_from' => 'nullable|date',
            'due_cases.*.range_to' => 'nullable|date',
            'due_cases.*.years_offset' => 'nullable|integer|min:-20|max:20',
            'due_cases.*.months_offset' => 'nullable|integer|min:-24|max:24',
            'due_cases.*.days_offset' => 'nullable|integer|min:-365|max:365',
            'due_cases.*.fixed_day' => 'nullable|integer|min:1|max:31',
            'due_cases.*.force_month' => 'nullable|integer|min:1|max:12',
            'due_cases.*.grace_amount' => 'nullable|integer|min:0|max:365',
            'due_cases.*.combine_mode' => ['nullable', Rule::in(array_keys(OfficialFeeDueDateCalculator::combineModeOptions()))],
            'due_cases.*.combine_years_offset' => 'nullable|integer|min:-20|max:20',
            'due_cases.*.combine_months_offset' => 'nullable|integer|min:-24|max:24',
            'due_cases.*.combine_days_offset' => 'nullable|integer|min:-365|max:365',
            'due_cases.*.combine_fixed_day' => 'nullable|integer|min:1|max:31',
            'penalty_enabled' => 'nullable|boolean',
            'penalty_period_unit' => 'nullable|in:months,days',
            'penalty_count_from' => 'nullable|in:due_date,grace_period_end',
            'penalty_period_calculation' => 'nullable|in:thirty_day_buckets,calendar_months,calendar_months_inclusive',
            'penalty_tiers' => 'nullable|array',
            'penalty_tiers.*.from' => 'nullable|integer|min:1',
            'penalty_tiers.*.to' => 'nullable|integer|min:1',
            'penalty_tiers.*.type' => 'nullable|in:multiplier,surcharge_percent,fixed_surcharge,total_fee',
            'penalty_tiers.*.value' => 'nullable|numeric|min:0',
            'penalty_tiers.*.label' => 'nullable|string|max:255',
        ]);
    }
}
