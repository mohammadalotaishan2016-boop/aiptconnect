<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Modules\HR\Entities\LeaveType;
use Modules\HR\Support\HrRole;

/**
 * Leave Types & Allowance Guide: everyone can read it, only the HR team can change it.
 */
class LeaveTypeController extends Controller
{
    /**
     * Display the leave types grouped by category
     */
    public function index()
    {
        $employee = Auth::user()->hrEmployee;

        if (!$employee) {
            abort(403, 'Access denied');
        }

        $canManage = HrRole::isHrTeam($employee->hr_role);
        $leaveTypes = LeaveType::ordered()
            ->when(!$canManage, fn ($q) => $q->active())
            ->get()
            ->groupBy('category');

        return view('hr::leave-types.index', compact('leaveTypes', 'canManage'));
    }

    /**
     * Show the form for editing a leave type
     */
    public function edit(LeaveType $leaveType)
    {
        $this->authorizeHrTeam();

        return view('hr::leave-types.edit', compact('leaveType'));
    }

    /**
     * Update a leave type
     */
    public function update(Request $request, LeaveType $leaveType)
    {
        $this->authorizeHrTeam();

        $validator = Validator::make($request->all(), [
            'name_en' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'category' => 'required|in:' . implode(',', array_keys(LeaveType::CATEGORIES)),
            'balance_mode' => 'required|in:annual,annual_deduct,granted,none',
            'yearly_cap' => 'nullable|numeric|min:0|max:366',
            'max_per_request' => 'nullable|integer|min:1|max:366',
            'max_per_request_unit' => 'required|in:days,months',
            'day_count' => 'required|in:working,calendar',
            'min_service_years' => 'nullable|integer|min:0|max:50',
            'gender' => 'nullable|in:male,female',
            'description_en' => 'nullable|string|max:2000',
            'description_ar' => 'nullable|string|max:2000',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Only one type may own the accrued annual balance.
        if ($request->balance_mode === 'annual' && $leaveType->code !== LeaveType::ANNUAL) {
            return redirect()->back()
                ->with('error', 'Only the annual leave type can use the "annual" balance mode.')
                ->withInput();
        }

        $leaveType->update(array_merge(
            $request->only([
                'name_en', 'name_ar', 'category', 'balance_mode', 'yearly_cap', 'max_per_request',
                'max_per_request_unit', 'day_count', 'min_service_years', 'gender', 'description_en', 'description_ar',
            ]),
            [
                'is_paid' => $request->boolean('is_paid'),
                'requires_attachment' => $request->boolean('requires_attachment'),
                'once_per_service' => $request->boolean('once_per_service'),
                // The annual type backs every balance calculation; it cannot be switched off.
                'is_active' => $leaveType->code === LeaveType::ANNUAL || $request->boolean('is_active'),
                'sort_order' => (int) $request->input('sort_order', $leaveType->sort_order),
            ]
        ));

        return redirect()->route('hr.leave-types.index')
            ->with('success', 'Leave type updated successfully');
    }

    private function authorizeHrTeam(): void
    {
        $employee = Auth::user()->hrEmployee;

        if (!$employee || !HrRole::isHrTeam($employee->hr_role)) {
            abort(403, 'Access denied');
        }
    }
}
