<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\FeeManagement\Entities\OfficialFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Entities\FeeCategory;
use Modules\FeeManagement\Http\Requests\OfficialFeeRequest;
use Modules\FeeManagement\Services\FeeHistoryService;
use Modules\Patent\Entities\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Modules\FeeManagement\Exports\OfficialFeesAdvancedExport;
use Maatwebsite\Excel\Facades\Excel;
class OfficialFeeController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:feemanagement-reports-export', ['only' => ['advancedExport']]);

        $this->middleware('permission:feemanagement-official-list', ['only' => ['index']]);
        $this->middleware('permission:feemanagement-official-view', ['only' => ['show']]);
        $this->middleware('permission:feemanagement-official-create', ['only' => ['create', 'store', 'showImport', 'import', 'downloadTemplate']]);
        $this->middleware('permission:feemanagement-official-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:feemanagement-official-delete', ['only' => ['destroy']]);
        $this->middleware('permission:feemanagement-official-approve', ['only' => ['approve']]);
        $this->middleware('permission:feemanagement-official-supersede', ['only' => ['supersede']]);
        $this->middleware('permission:feemanagement-reports-export', ['only' => ['export']]);
        $this->middleware('permission:feemanagement-official-create|feemanagement-official-edit', ['only' => ['fetchCurrencies']]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $query = OfficialFee::with(['feeType.category', 'country', 'creator']);

            // Apply filters
            if ($request->filled('fee_type_id')) {
                $query->where('fee_type_id', $request->fee_type_id);
            }

            if ($request->filled('country_id')) {
                $query->where('country_id', $request->country_id);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            if ($request->filled('currency')) {
                $query->where('currency', $request->currency);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('official_body', 'like', "%{$search}%")
                      ->orWhere('reference_number', 'like', "%{$search}%")
                      ->orWhere('notes', 'like', "%{$search}%");
                });
            }

            // Only show current fees by default (unless status filter is used)
            if (!$request->has('show_all') && !$request->filled('status')) {
                $query->current();
            }

            $fees = $query->latest()->paginate(20);

            $feeTypes = FeeType::active()->get();
            $countries = Country::orderBy('name')->get();
            $categories = FeeCategory::active()->ordered()->get();

            if ($request->ajax()) {
                return response()->json($fees);
            }

            return view('feemanagement::official-fees.index', compact('fees', 'feeTypes', 'countries', 'categories'));
        } catch (\Exception $e) {
            Log::error('Error loading official fees: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json(['error' => 'Failed to load official fees'], 500);
            }
            
            return back()->with('error', 'Failed to load official fees.');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $feeTypes = FeeType::active()->with('category')->get();
        $countries = Country::orderBy('name')->get();
        $currencies = $this->getCurrencies();

        return view('feemanagement::official-fees.create', compact('feeTypes', 'countries', 'currencies'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(OfficialFeeRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();

            // Set default currency if not provided
            if (!isset($data['currency'])) {
                $data['currency'] = 'SAR';
            }

            // Set default exchange rate for SAR
            if ($data['currency'] === 'SAR' && !isset($data['exchange_rate'])) {
                $data['exchange_rate'] = 1.00000000;
            }

            $officialFee = OfficialFee::create($data);

            // Log the creation
            FeeHistoryService::logCreation(
                OfficialFee::class,
                $officialFee->id,
                $officialFee->toArray()
            );

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Official fee created successfully.',
                    'data' => $officialFee
                ], 201);
            }

            return redirect()
                ->route('feemanagement.official-fees.index')
                ->with('success', 'Official fee created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating official fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create official fee.'
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'An error occurred while creating the official fee.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(OfficialFee $officialFee)
    {
        try {
            $officialFee->load([
                'feeType.category', 
                'country', 
                'creator', 
                'updater', 
                'approver',
                'supersedes',
                'supersededBy'
            ]);

            $history = FeeHistoryService::getHistory(OfficialFee::class, $officialFee->id);
            $applications = $officialFee->applications()->with('relatable')->latest()->limit(10)->get();

            return view('feemanagement::official-fees.show', compact('officialFee', 'history', 'applications'));
        } catch (\Exception $e) {
            Log::error('Error displaying official fee: ' . $e->getMessage());
            
            return back()->with('error', 'Failed to load official fee details.');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(OfficialFee $officialFee)
    {
        $feeTypes = FeeType::active()->with('category')->get();
        $countries = Country::orderBy('name')->get();
        $currencies = $this->getCurrencies();

        return view('feemanagement::official-fees.edit', compact('officialFee', 'feeTypes', 'countries', 'currencies'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(OfficialFeeRequest $request, OfficialFee $officialFee)
    {
        try {
            DB::beginTransaction();

            $oldValues = $officialFee->toArray();
            $data = $request->validated();
            $data['updated_by'] = auth()->id();
            $data['approved_by'] = null;
            $data['approved_at'] = null;
            $data['status'] = 'draft';

            

            $officialFee->update($data);

            // Log the update
            FeeHistoryService::logUpdate(
                OfficialFee::class,
                $officialFee->id,
                $oldValues,
                $officialFee->fresh()->toArray(),
                $request->input('update_reason')
            );

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Official fee updated successfully.',
                    'data' => $officialFee
                ]);
            }

            return redirect()
                ->route('feemanagement.official-fees.index')
                ->with('success', 'Official fee updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating official fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update official fee.'
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'An error occurred while updating the official fee.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, OfficialFee $officialFee)
    {
        try {
            DB::beginTransaction();

            // Check if fee has been applied to any transactions
            if ($officialFee->applications()->count() > 0) {
                DB::rollBack();
                
                $message = 'Cannot delete this fee because it has been applied to transactions.';
                
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message
                    ], 422);
                }
                
                return back()->with('error', $message);
            }

            // Log the deletion
            FeeHistoryService::logDeletion(
                OfficialFee::class,
                $officialFee->id,
                $request->input('delete_reason')
            );

            $officialFee->delete();

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Official fee deleted successfully.'
                ]);
            }

            return redirect()
                ->route('feemanagement.official-fees.index')
                ->with('success', 'Official fee deleted successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting official fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete official fee.'
                ], 500);
            }

            return back()->with('error', 'An error occurred while deleting the official fee.');
        }
    }

    /**
     * Approve an official fee.
     */
    public function approve(Request $request, OfficialFee $officialFee)
    {
        try {
            DB::beginTransaction();

            $officialFee->update([
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'status' => 'active',
                'updated_by' => auth()->id()
            ]);

            // Log the approval
            FeeHistoryService::logApproval(OfficialFee::class, $officialFee->id);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Official fee approved successfully.'
                ]);
            }

            return back()->with('success', 'Official fee approved successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error approving official fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to approve official fee.'
                ], 500);
            }

            return back()->with('error', 'Failed to approve official fee.');
        }
    }

    /**
     * Supersede an official fee with a new one.
     */
    public function supersede(Request $request, OfficialFee $officialFee)
    {
        $request->validate([
            'new_fee_id' => 'required|exists:official_fees,id',
            'reason' => 'nullable|string|max:1000'
        ]);

        try {
            DB::beginTransaction();

            $officialFee->update([
                'status' => 'superseded',
                'superseded_by' => $request->new_fee_id,
                'updated_by' => auth()->id()
            ]);

            // Log the supersession
            FeeHistoryService::logSupersession(
                OfficialFee::class,
                $officialFee->id,
                $request->new_fee_id,
                $request->reason
            );

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Official fee superseded successfully.'
                ]);
            }

            return back()->with('success', 'Official fee superseded successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error superseding official fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to supersede official fee.'
                ], 500);
            }

            return back()->with('error', 'Failed to supersede official fee.');
        }
    }

    /**
     * Show import form.
     */
    public function showImport()
    {
        return view('feemanagement::official-fees.import');
    }

    /**
     * Import official fees from Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240', // Max 10MB
        ]);

        try {
            $file = $request->file('file');
            
            $import = new \Modules\FeeManagement\Imports\OfficialFeesImport();
            $import->import($file);

            $successCount = $import->getSuccessCount();
            $errors = $import->getErrors();
            $failures = $import->getFailures();

            $message = "Import completed! Successfully imported {$successCount} official fees.";

            if (count($errors) > 0 || count($failures) > 0) {
                $errorCount = count($errors) + count($failures);
                $message .= " {$errorCount} rows had errors.";
                
                // Store errors in session for display
                session()->flash('import_errors', array_merge($errors, array_map(function($f) {
                    return "Row {$f['row']}: " . implode(', ', $f['errors']);
                }, $failures)));
            }

            FeeHistoryService::log(
                OfficialFee::class,
                0,
                'bulk_import',
                null,
                ['count' => $successCount, 'file' => $file->getClientOriginalName()],
                "Bulk import of {$successCount} official fees"
            );

            return redirect()->route('feemanagement.official-fees.index')
                ->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Official Fee Import Error: ' . $e->getMessage());
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    /**
     * Download import template.
     */
    public function downloadTemplate()
    {
        try {
            return \Maatwebsite\Excel\Facades\Excel::download(
                new \Modules\FeeManagement\Exports\OfficialFeesTemplateExport(),
                'official_fees_import_template.xlsx'
            );
        } catch (\Exception $e) {
            Log::error('Template Download Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to download template.');
        }
    }

    /**
     * Export official fees to Excel.
     */
    public function export(Request $request)
    {
        try {
            $query = OfficialFee::with(['feeType', 'country']);

            // Apply same filters as index
            if ($request->filled('fee_type_id')) {
                $query->where('fee_type_id', $request->fee_type_id);
            }

            if ($request->filled('country_id')) {
                $query->where('country_id', $request->country_id);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $fees = $query->get();

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \Modules\FeeManagement\Exports\OfficialFeesExport($fees),
                'official_fees_' . now()->format('Y-m-d') . '.xlsx'
            );

        } catch (\Exception $e) {
            Log::error('Official Fees Export Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to export official fees.');
        }
    }
public function advancedExport(Request $request)
{
// Validate columns
    if (!$request->has('columns') || count($request->columns) == 0) {
        return back()->with('error', 'Please select at least one column to export.');
    }

    $query = OfficialFee::with(['feeType', 'country']);

    // Procedure Filter
    if ($request->filled('fee_type_id')) {
        $query->where('fee_type_id', $request->fee_type_id);
    }

    // Country Filter
    if ($request->filled('country_id')) {
        $query->where('country_id', $request->country_id);
    }

    // Status Filter
    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    // Currency Filter
    if ($request->filled('currency')) {
        $query->where('currency', $request->currency);
    }

    $fees = $query->get();

    return Excel::download(
        new OfficialFeesAdvancedExport($fees, $request->columns),
        'official-fees.xlsx'
    );
}
    /**
     * Get available currencies (fallback for create/edit forms).
     */
    private function getCurrencies()
    {
        return [
            'SAR' => 'Saudi Riyal (SAR)',
            'USD' => 'US Dollar (USD)',
            'EUR' => 'Euro (EUR)',
            'GBP' => 'British Pound (GBP)',
            'AED' => 'UAE Dirham (AED)',
            'QAR' => 'Qatari Riyal (QAR)',
            'KWD' => 'Kuwaiti Dinar (KWD)',
            'BHD' => 'Bahraini Dinar (BHD)',
            'OMR' => 'Omani Rial (OMR)',
            'EGP' => 'Egyptian Pound (EGP)',
            'JOD' => 'Jordanian Dinar (JOD)',
        ];
    }

    /**
     * Fetch currencies from API.
     */
    public function fetchCurrencies()
    {
        try {
            $response = Http::timeout(10)->get('https://open.er-api.com/v6/latest/USD');

            if ($response->successful()) {
                $json = $response->json();

                if (isset($json['rates'])) {
                    // Format currencies for display
                    $formattedCurrencies = [];
                    $priorityCurrencies = ['SAR', 'USD', 'EUR', 'GBP', 'AED', 'QAR', 'KWD', 'BHD', 'OMR', 'EGP', 'JOD'];
                    
                    // Add priority currencies first
                    foreach ($priorityCurrencies as $code) {
                        if (isset($json['rates'][$code])) {
                            $formattedCurrencies[$code] = $code;
                        }
                    }
                    
                    // Add remaining currencies
                    foreach ($json['rates'] as $code => $rate) {
                        if (!in_array($code, $priorityCurrencies)) {
                            $formattedCurrencies[$code] = $code;
                        }
                    }

                    return response()->json([
                        'success' => true,
                        'base' => 'USD',
                        'currencies' => $formattedCurrencies,
                        'rates' => $json['rates']
                    ]);
                }
            }

            // Return fallback currencies if API fails
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch from API, using fallback',
                'currencies' => $this->getCurrencies(),
                'rates' => []
            ]);

        } catch (\Exception $e) {
            Log::error('Currency API Error: ' . $e->getMessage());
            
            // Return fallback currencies
            return response()->json([
                'success' => false,
                'message' => 'Server error, using fallback',
                'currencies' => $this->getCurrencies(),
                'rates' => []
            ]);
        }
    }
}

