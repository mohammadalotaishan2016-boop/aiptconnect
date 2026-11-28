<?php

namespace Modules\Secretary\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Secretary\Entities\Category;
use Illuminate\Support\Facades\Validator;

class CategoryController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:secretary-settings-view', ['only' => ['index']]);
        $this->middleware('permission:secretary-settings-update', ['only' => ['store', 'update', 'destroy', 'toggleStatus']]);
    }

    /**
     * Display a listing of categories
     */
    public function index()
    {
        $categories = Category::ordered()->get();
        return view('secretary::settings.categories', compact('categories'));
    }

    /**
     * Store a newly created category
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:categories,category_name',
            'description' => 'nullable|string|max:1000',
            'color' => 'required|string|in:primary,secondary,success,danger,warning,info,dark',
            'sort_order' => 'nullable|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $category = Category::create([
                'category_name' => $request->name,
                'description' => $request->description,
                'color' => $request->color,
                'sort_order' => $request->sort_order ?? Category::max('sort_order') + 1,
                'is_active' => true
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Category created successfully',
                'category' => $category
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified category
     */
    public function update(Request $request, $id)
    {
        $category = Category::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:categories,category_name,' . $id,
            'description' => 'nullable|string|max:1000',
            'color' => 'required|string|in:primary,secondary,success,danger,warning,info,dark',
            'sort_order' => 'nullable|integer|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $category->update([
                'category_name' => $request->name,
                'description' => $request->description,
                'color' => $request->color,
                'sort_order' => $request->sort_order
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Category updated successfully',
                'category' => $category
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified category
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);

        if ($category->hasTickets()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete category because it is associated with existing tickets.'
            ], 409);
        }

        try {
            $category->delete();

            return response()->json([
                'success' => true,
                'message' => 'Category deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete category: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle the active status of the specified category
     */
    public function toggleStatus($id)
    {
        $category = Category::findOrFail($id);

        try {
            $category->is_active = !$category->is_active;
            $category->save();

            $status = $category->is_active ? 'activated' : 'deactivated';

            return response()->json([
                'success' => true,
                'message' => "Category {$status} successfully",
                'category' => $category
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to toggle category status: ' . $e->getMessage()
            ], 500);
        }
    }
}
