<?php

namespace Modules\HR\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Modules\HR\Entities\OfficialHoliday;
use Modules\HR\Support\HrRole;

/**
 * Official holidays: paid days off that working-day leave types do not count.
 */
class OfficialHolidayController extends Controller
{
    /**
     * Display the holidays of a year
     */
    public function index(Request $request)
    {
        $employee = Auth::user()->hrEmployee;

        if (!$employee) {
            abort(403, 'Access denied');
        }

        $year = (int) $request->input('year', Carbon::now()->year);
        $canManage = HrRole::isHrTeam($employee->hr_role);
        $holidays = OfficialHoliday::query()
            ->when(!$canManage, fn ($q) => $q->active())
            ->overlapping(Carbon::create($year, 1, 1), Carbon::create($year, 12, 31))
            ->orderBy('start_date')
            ->get();
        $years = range(Carbon::now()->year - 2, Carbon::now()->year + 1);

        return view('hr::official-holidays.index', compact('holidays', 'year', 'years', 'canManage'));
    }

    /**
     * Store a new holiday
     */
    public function store(Request $request)
    {
        $this->authorizeHrTeam();

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $holiday = OfficialHoliday::create(array_merge($this->data($request), [
            'created_by' => Auth::id(),
        ]));

        return redirect()->route('hr.official-holidays.index', ['year' => $holiday->start_date->year])
            ->with('success', 'Official holiday added successfully');
    }

    /**
     * Show the form for editing a holiday
     */
    public function edit(OfficialHoliday $officialHoliday)
    {
        $this->authorizeHrTeam();

        return view('hr::official-holidays.edit', ['holiday' => $officialHoliday]);
    }

    /**
     * Update a holiday
     */
    public function update(Request $request, OfficialHoliday $officialHoliday)
    {
        $this->authorizeHrTeam();

        $validator = Validator::make($request->all(), $this->rules());

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $officialHoliday->update($this->data($request));

        return redirect()->route('hr.official-holidays.index', ['year' => $officialHoliday->start_date->year])
            ->with('success', 'Official holiday updated successfully');
    }

    /**
     * Delete a holiday
     */
    public function destroy(OfficialHoliday $officialHoliday)
    {
        $this->authorizeHrTeam();

        $year = $officialHoliday->start_date->year;
        $officialHoliday->delete();

        return redirect()->route('hr.official-holidays.index', ['year' => $year])
            ->with('success', 'Official holiday deleted successfully');
    }

    private function rules(): array
    {
        return [
            'name_en' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    private function data(Request $request): array
    {
        return [
            'name_en' => $request->name_en,
            'name_ar' => $request->name_ar,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date ?: $request->start_date,
            'notes' => $request->notes,
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    private function authorizeHrTeam(): void
    {
        $employee = Auth::user()->hrEmployee;

        if (!$employee || !HrRole::isHrTeam($employee->hr_role)) {
            abort(403, 'Access denied');
        }
    }
}
