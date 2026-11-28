<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Http\Requests\FeeTypeRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeeTypeController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        $this->middleware('permission:feemanagement-feetype-list', ['only' => ['index']]);
        $this->middleware('permission:feemanagement-feetype-view', ['only' => ['show']]);
        $this->middleware('permission:feemanagement-feetype-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:feemanagement-feetype-edit', ['only' => ['edit', 'update', 'toggleStatus']]);
        $this->middleware('permission:feemanagement-feetype-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        try {
            $query = FeeType::with([
                'category', 
                'creator',
                'officialFees' => function($q) {
                    $q->select('fee_type_id', 'country_id')
                      ->distinct()
                      ->whereNotNull('country_id')
                      ->with('country:id,name');
                },
                'attorneyFees' => function($q) {
                    $q->select('fee_type_id', 'country_id')
                      ->distinct()
                      ->whereNotNull('country_id')
                      ->with('country:id,name');
                }
            ]);

            if ($request->filled('category_id')) {
                $query->where('category_id', $request->category_id);
            }

            if ($request->filled('classification')) {
                $query->where('classification', $request->classification);
            }

            if ($request->filled('is_active')) {
                $query->where('is_active', $request->is_active);
            }

            $feeTypes = $query->latest()->paginate(20);
            $categories = FeeCategory::active()->ordered()->get();

            return view('feemanagement::fee-types.index', compact('feeTypes', 'categories'));
        } catch (\Exception $e) {
            Log::error('Error loading fee types: ' . $e->getMessage());
            return back()->with('error', 'Failed to load fee types.');
        }
    }

    public function create()
    {
        $categories = FeeCategory::active()->ordered()->get();
        return view('feemanagement::fee-types.create', compact('categories'));
    }

    public function store(FeeTypeRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();
            
            // Set default classification if not provided (allow all uses)
            if (!isset($data['classification'])) {
                $data['classification'] = 'both';
            }

            $feeType = FeeType::create($data);

            DB::commit();

            return redirect()
                ->route('feemanagement.fee-types.index')
                ->with('success', 'Fee type created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating fee type: ' . $e->getMessage());
            return back()->withInput()->with('error', 'An error occurred while creating the fee type.');
        }
    }

    public function show(FeeType $feeType)
    {
        $feeType->load(['category', 'creator', 'updater', 'officialFees', 'attorneyFees']);
        return view('feemanagement::fee-types.show', compact('feeType'));
    }

    public function edit(FeeType $feeType)
    {
        $categories = FeeCategory::active()->ordered()->get();
        return view('feemanagement::fee-types.edit', compact('feeType', 'categories'));
    }

    public function update(FeeTypeRequest $request, FeeType $feeType)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['updated_by'] = auth()->id();
            
            // Set default classification if not provided (allow all uses)
            if (!isset($data['classification'])) {
                $data['classification'] = 'both';
            }

            $feeType->update($data);

            DB::commit();

            return redirect()
                ->route('feemanagement.fee-types.index')
                ->with('success', 'Fee type updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating fee type: ' . $e->getMessage());
            return back()->withInput()->with('error', 'An error occurred while updating the fee type.');
        }
    }

    public function destroy(Request $request, FeeType $feeType)
    {
        try {
            DB::beginTransaction();

            $officialFeesCount = $feeType->officialFees()->count();
            $attorneyFeesCount = $feeType->attorneyFees()->count();

            if ($officialFeesCount > 0 || $attorneyFeesCount > 0) {
                DB::rollBack();
                
                $message = "Cannot delete this fee type because it has associated fees: ";
                if ($officialFeesCount > 0) {
                    $message .= "{$officialFeesCount} official fee(s)";
                }
                if ($attorneyFeesCount > 0) {
                    if ($officialFeesCount > 0) $message .= " and ";
                    $message .= "{$attorneyFeesCount} attorney fee(s)";
                }
                $message .= ". Please delete or reassign these fees first.";
                
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'details' => [
                            'official_fees_count' => $officialFeesCount,
                            'attorney_fees_count' => $attorneyFeesCount
                        ]
                    ], 422);
                }
                
                return back()->with('error', $message);
            }

            $feeType->delete();

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fee type deleted successfully.'
                ]);
            }

            return redirect()
                ->route('feemanagement.fee-types.index')
                ->with('success', 'Fee type deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting fee type: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'An error occurred while deleting the fee type.'
                ], 500);
            }
            
            return back()->with('error', 'An error occurred while deleting the fee type.');
        }
    }

    public function toggleStatus(Request $request, FeeType $feeType)
    {
        try {
            $feeType->update([
                'is_active' => !$feeType->is_active,
                'updated_by' => auth()->id()
            ]);

            return back()->with('success', 'Fee type status updated successfully.');
        } catch (\Exception $e) {
            Log::error('Error toggling fee type status: ' . $e->getMessage());
            return back()->with('error', 'Failed to update fee type status.');
        }
    }
}

