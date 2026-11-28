<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Http\Requests\FeeCategoryRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FeeCategoryController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        $this->middleware('permission:feemanagement-category-list', ['only' => ['index']]);
        $this->middleware('permission:feemanagement-category-view', ['only' => ['show']]);
        $this->middleware('permission:feemanagement-category-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:feemanagement-category-edit', ['only' => ['edit', 'update', 'toggleStatus']]);
        $this->middleware('permission:feemanagement-category-delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $query = FeeCategory::with(['creator', 'updater'])
                ->withCount('feeTypes');

            // Apply filters
            if ($request->filled('type')) {
                $query->where('type', $request->type);
            }

            if ($request->filled('is_active')) {
                $query->where('is_active', $request->is_active);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $categories = $query->ordered()->paginate(15);

            if ($request->ajax()) {
                return response()->json($categories);
            }

            return view('feemanagement::categories.index', compact('categories'));
        } catch (\Exception $e) {
            Log::error('Error loading fee categories: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json(['error' => 'Failed to load categories'], 500);
            }
            
            return back()->with('error', 'Failed to load fee categories.');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('feemanagement::categories.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FeeCategoryRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();

            $category = FeeCategory::create($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fee category created successfully.',
                    'data' => $category
                ], 201);
            }

            return redirect()
                ->route('feemanagement.categories.index')
                ->with('success', 'Fee category created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating fee category: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create fee category.'
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'An error occurred while creating the fee category.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(FeeCategory $category)
    {
        try {
            $category->load(['creator', 'updater', 'feeTypes', 'activeFeeTypes']);

            return view('feemanagement::categories.show', compact('category'));
        } catch (\Exception $e) {
            Log::error('Error displaying fee category: ' . $e->getMessage());
            
            return back()->with('error', 'Failed to load fee category details.');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FeeCategory $category)
    {
        return view('feemanagement::categories.edit', compact('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(FeeCategoryRequest $request, FeeCategory $category)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['updated_by'] = auth()->id();

            $category->update($data);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fee category updated successfully.',
                    'data' => $category
                ]);
            }

            return redirect()
                ->route('feemanagement.categories.index')
                ->with('success', 'Fee category updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating fee category: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update fee category.'
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'An error occurred while updating the fee category.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, FeeCategory $category)
    {
        try {
            DB::beginTransaction();

            // Check if category has associated fee types
            if ($category->feeTypes()->count() > 0) {
                DB::rollBack();
                
                $message = 'Cannot delete this category because it has associated fee types.';
                
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message
                    ], 422);
                }
                
                return back()->with('error', $message);
            }

            $category->delete();

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Fee category deleted successfully.'
                ]);
            }

            return redirect()
                ->route('feemanagement.categories.index')
                ->with('success', 'Fee category deleted successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting fee category: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete fee category.'
                ], 500);
            }

            return back()->with('error', 'An error occurred while deleting the fee category.');
        }
    }

    /**
     * Toggle the active status of a category.
     */
    public function toggleStatus(Request $request, FeeCategory $category)
    {
        try {
            $category->update([
                'is_active' => !$category->is_active,
                'updated_by' => auth()->id()
            ]);

            $status = $category->is_active ? 'activated' : 'deactivated';

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "Fee category {$status} successfully.",
                    'is_active' => $category->is_active
                ]);
            }

            return back()->with('success', "Fee category {$status} successfully.");

        } catch (\Exception $e) {
            Log::error('Error toggling fee category status: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update status.'
                ], 500);
            }

            return back()->with('error', 'Failed to update category status.');
        }
    }
}

