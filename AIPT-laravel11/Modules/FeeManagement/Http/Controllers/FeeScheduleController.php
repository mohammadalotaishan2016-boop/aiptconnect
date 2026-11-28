<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\FeeManagement\Entities\FeeSchedule;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Http\Requests\FeeScheduleRequest;
use Modules\Accounting\Entities\Client;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeeScheduleController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        $this->middleware('permission:feemanagement-schedule-list', ['only' => ['index']]);
        $this->middleware('permission:feemanagement-schedule-view', ['only' => ['show']]);
        $this->middleware('permission:feemanagement-schedule-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:feemanagement-schedule-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:feemanagement-schedule-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        try {
            $query = FeeSchedule::with(['category', 'client', 'creator']);

            if ($request->filled('schedule_type')) {
                $query->where('schedule_type', $request->schedule_type);
            }

            if ($request->filled('is_active')) {
                $query->where('is_active', $request->is_active);
            }

            $schedules = $query->latest()->paginate(20);
            $categories = FeeCategory::active()->ordered()->get();

            return view('feemanagement::schedules.index', compact('schedules', 'categories'));
        } catch (\Exception $e) {
            Log::error('Error loading fee schedules: ' . $e->getMessage());
            return back()->with('error', 'Failed to load fee schedules.');
        }
    }

    public function create()
    {
        $categories = FeeCategory::active()->ordered()->get();
        $clients = Client::orderBy('name')->get();
        return view('feemanagement::schedules.create', compact('categories', 'clients'));
    }

    public function store(FeeScheduleRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();

            $schedule = FeeSchedule::create($data);

            DB::commit();

            return redirect()
                ->route('feemanagement.schedules.index')
                ->with('success', 'Fee schedule created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating fee schedule: ' . $e->getMessage());
            return back()->withInput()->with('error', 'An error occurred while creating the fee schedule.');
        }
    }

    public function show(FeeSchedule $schedule)
    {
        $schedule->load(['category', 'client', 'creator', 'updater', 'items.officialFee', 'items.attorneyFee']);
        return view('feemanagement::schedules.show', compact('schedule'));
    }

    public function edit(FeeSchedule $schedule)
    {
        $categories = FeeCategory::active()->ordered()->get();
        $clients = Client::orderBy('name')->get();
        return view('feemanagement::schedules.edit', compact('schedule', 'categories', 'clients'));
    }

    public function update(FeeScheduleRequest $request, FeeSchedule $schedule)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['updated_by'] = auth()->id();

            $schedule->update($data);

            DB::commit();

            return redirect()
                ->route('feemanagement.schedules.index')
                ->with('success', 'Fee schedule updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating fee schedule: ' . $e->getMessage());
            return back()->withInput()->with('error', 'An error occurred while updating the fee schedule.');
        }
    }

    public function destroy(Request $request, FeeSchedule $schedule)
    {
        try {
            DB::beginTransaction();

            if ($schedule->applications()->count() > 0) {
                DB::rollBack();
                return back()->with('error', 'Cannot delete this schedule because it has been applied to transactions.');
            }

            $schedule->delete();

            DB::commit();

            return redirect()
                ->route('feemanagement.schedules.index')
                ->with('success', 'Fee schedule deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting fee schedule: ' . $e->getMessage());
            return back()->with('error', 'An error occurred while deleting the fee schedule.');
        }
    }
}

