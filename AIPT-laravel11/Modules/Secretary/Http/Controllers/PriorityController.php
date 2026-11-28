<?php

namespace Modules\Secretary\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Secretary\Entities\Priority;
use Illuminate\Support\Facades\Validator;

class PriorityController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:secretary-settings-view', ['only' => ['index']]);
        $this->middleware('permission:secretary-settings-update', ['only' => ['store', 'update', 'destroy', 'toggleStatus']]);
    }

    /**
     * Display a listing of priorities
     */
    public function index()
    {
        $priorities = Priority::ordered()->get();
        return view('secretary::settings.priorities', compact('priorities'));
    }

    /**
     * Store a newly created priority
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:priorities,name',
            'description' => 'nullable|string|max:1000',
            'color' => 'required|string|in:secondary,primary,success,warning,danger,dark,info',
            'response_time_hours' => 'required|integer|min:1|max:8760', // Max 1 year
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
            $priority = Priority::create([
                'name' => $request->name,
                'description' => $request->description,
                'color' => $request->color,
                'response_time_hours' => $request->response_time_hours,
                'sort_order' => $request->sort_order ?? Priority::max('sort_order') + 1,
                'is_active' => true
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Priority created successfully',
                'priority' => $priority
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create priority: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified priority
     */
    public function update(Request $request, $id)
    {
        $priority = Priority::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:priorities,name,' . $id,
            'description' => 'nullable|string|max:1000',
            'color' => 'required|string|in:secondary,primary,success,warning,danger,dark,info',
            'response_time_hours' => 'required|integer|min:1|max:8760',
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
            $priority->update([
                'name' => $request->name,
                'description' => $request->description,
                'color' => $request->color,
                'response_time_hours' => $request->response_time_hours,
                'sort_order' => $request->sort_order ?? $priority->sort_order
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Priority updated successfully',
                'priority' => $priority->fresh()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update priority: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified priority
     */
    public function destroy($id)
    {
        try {
            $priority = Priority::findOrFail($id);
            
            // Check if priority is being used by tickets
            if ($priority->isUsedByTickets()) {
                $ticketCount = \Modules\Secretary\Entities\SecretaryTicket::where('priority', $priority->name)->count();
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete priority. It is being used by ' . $ticketCount . ' ticket(s).'
                ], 422);
            }

            $priority->delete();

            return response()->json([
                'success' => true,
                'message' => 'Priority deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete priority: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle priority status
     */
    public function toggleStatus($id)
    {
        try {
            \Log::info('Toggle status called for ID: ' . $id);
            
            $priority = Priority::findOrFail($id);
            \Log::info('Priority found: ' . $priority->name . ', Current status: ' . ($priority->is_active ? 'true' : 'false'));
            
            $oldStatus = $priority->is_active;
            $priority->is_active = !$priority->is_active;
            $result = $priority->save();
            
            \Log::info('Save result: ' . ($result ? 'true' : 'false'));
            \Log::info('New status: ' . ($priority->is_active ? 'true' : 'false'));

            return response()->json([
                'success' => true,
                'message' => 'Priority status updated successfully',
                'priority' => $priority->fresh()
            ]);

        } catch (\Exception $e) {
            \Log::error('Toggle status error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update priority status: ' . $e->getMessage()
            ], 500);
        }
    }
}
