<?php

namespace Modules\FeeManagement\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\FeeManagement\Entities\AttorneyFee;
use Modules\FeeManagement\Entities\FeeType;
use Modules\FeeManagement\Http\Requests\AttorneyFeeRequest;
use Modules\FeeManagement\Services\FeeHistoryService;
use Modules\Patent\Entities\Country;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;
use Modules\FeeManagement\Exports\AttorneyFeesAdvancedExport;
use Maatwebsite\Excel\Facades\Excel;
class AttorneyFeeController extends Controller
{
    /**
     * Restrict actions based on Fee Management permissions.
     */
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:feemanagement-reports-export', ['only' => ['advancedExport']]);

        $this->middleware('permission:feemanagement-attorney-list', ['only' => ['index']]);
        $this->middleware('permission:feemanagement-attorney-view', ['only' => ['show', 'exportPdf', 'exportWord']]);
        $this->middleware('permission:feemanagement-attorney-create', ['only' => ['create', 'store', 'showImport', 'import', 'downloadTemplate']]);
        $this->middleware('permission:feemanagement-attorney-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:feemanagement-attorney-delete', ['only' => ['destroy']]);
        $this->middleware('permission:feemanagement-attorney-approve', ['only' => ['approve']]);
        $this->middleware('permission:feemanagement-reports-export', ['only' => ['export']]);
        $this->middleware('permission:feemanagement-attorney-create|feemanagement-attorney-edit', ['only' => ['fetchCurrencies']]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $query = AttorneyFee::with(['feeType.category', 'country', 'creator']);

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

            if ($request->filled('pricing_model')) {
                $query->where('pricing_model', $request->pricing_model);
            }

            if ($request->filled('service_tier')) {
                $query->where('service_tier', $request->service_tier);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('service_tier', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            // Only show current fees by default (unless status filter is used)
            if (!$request->has('show_all') && !$request->filled('status')) {
                $query->current();
            }

            $fees = $query->latest()->paginate(20);

            $feeTypes = FeeType::active()->get();
            $countries = Country::orderBy('name')->get();

            if ($request->ajax()) {
                return response()->json($fees);
            }

            return view('feemanagement::attorney-fees.index', compact('fees', 'feeTypes', 'countries'));
        } catch (\Exception $e) {
            Log::error('Error loading attorney fees: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            if ($request->ajax()) {
                return response()->json(['error' => 'Failed to load attorney fees'], 500);
            }
            
            // In development, show the actual error
            if (config('app.debug')) {
                throw $e;
            }
            
            return back()->with('error', 'Failed to load attorney fees. Please check the logs for details.');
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

        return view('feemanagement::attorney-fees.create', compact('feeTypes', 'countries', 'currencies'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttorneyFeeRequest $request)
    {
        try {
            DB::beginTransaction();

            $data = $request->validated();
            $data['created_by'] = auth()->id();
            $data['updated_by'] = auth()->id();

            if (!isset($data['currency'])) {
                $data['currency'] = 'SAR';
            }

            if ($data['currency'] === 'SAR' && !isset($data['exchange_rate'])) {
                $data['exchange_rate'] = 1.00000000;
            }

            $attorneyFee = AttorneyFee::create($data);

            // Log the creation
            FeeHistoryService::logCreation(
                AttorneyFee::class,
                $attorneyFee->id,
                $attorneyFee->toArray()
            );

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Attorney fee created successfully.',
                    'data' => $attorneyFee
                ], 201);
            }

            return redirect()
                ->route('feemanagement.attorney-fees.index')
                ->with('success', 'Attorney fee created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating attorney fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create attorney fee.'
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'An error occurred while creating the attorney fee.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(AttorneyFee $attorneyFee)
    {
        try {
            $attorneyFee->load([
                'feeType.category', 
                'country', 
                'creator', 
                'updater', 
                'approver',
                'supersedes',
                'supersededBy'
            ]);

            $history = FeeHistoryService::getHistory(AttorneyFee::class, $attorneyFee->id);
            $applications = $attorneyFee->applications()->with('relatable')->latest()->limit(10)->get();

            return view('feemanagement::attorney-fees.show', compact('attorneyFee', 'history', 'applications'));
        } catch (\Exception $e) {
            Log::error('Error displaying attorney fee: ' . $e->getMessage());
            
            return back()->with('error', 'Failed to load attorney fee details.');
        }
    }

    /**
     * Export a single attorney fee as a styled PDF.
     */
    public function exportPdf(AttorneyFee $attorneyFee)
    {
        try {
            $attorneyFee->load(['feeType.category', 'country', 'creator', 'updater', 'approver']);

            $fileName = 'attorney_fee_' . $attorneyFee->id . '_' . now()->format('Y-m-d') . '.pdf';

            $pdf = Pdf::loadView('feemanagement::attorney-fees.export', [
                'attorneyFee' => $attorneyFee,
            ])->setPaper('a4', 'portrait');

            return $pdf->download($fileName);
        } catch (\Exception $e) {
            Log::error('Attorney Fee PDF Export Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to export PDF.');
        }
    }

    /**
     * Export a single attorney fee as a Word-compatible document.
     */
    public function exportWord(AttorneyFee $attorneyFee)
    {
        try {
            $attorneyFee->load(['feeType.category', 'country', 'creator', 'updater', 'approver']);

            $html = view('feemanagement::attorney-fees.export', [
                'attorneyFee' => $attorneyFee,
            ])->render();

            // Word opens HTML saved as .doc with this MIME type
            $fileName = 'attorney_fee_' . $attorneyFee->id . '_' . now()->format('Y-m-d') . '.doc';

            return response($html)
                ->header('Content-Type', 'application/msword')
                ->header('Content-Disposition', 'attachment; filename="' . $fileName . '"')
                ->header('Cache-Control', 'max-age=0');
        } catch (\Exception $e) {
            Log::error('Attorney Fee Word Export Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to export Word document.');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AttorneyFee $attorneyFee)
    {
        $feeTypes = FeeType::active()->with('category')->get();
        $countries = Country::orderBy('name')->get();
        $currencies = $this->getCurrencies();

        return view('feemanagement::attorney-fees.edit', compact('attorneyFee', 'feeTypes', 'countries', 'currencies'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttorneyFeeRequest $request, AttorneyFee $attorneyFee)
    {
        try {
            DB::beginTransaction();

            $oldValues = $attorneyFee->toArray();
            $data = $request->validated();
            $data['updated_by'] = auth()->id();
$data['approved_by'] = null;
$data['approved_at'] = null;
            $data['status'] = 'draft';

            $attorneyFee->update($data);

            // Log the update
            FeeHistoryService::logUpdate(
                AttorneyFee::class,
                $attorneyFee->id,
                $oldValues,
                $attorneyFee->fresh()->toArray(),
                $request->input('update_reason')
            );

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Attorney fee updated successfully.',
                    'data' => $attorneyFee
                ]);
            }

            return redirect()
                ->route('feemanagement.attorney-fees.index')
                ->with('success', 'Attorney fee updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating attorney fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to update attorney fee.'
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'An error occurred while updating the attorney fee.');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, AttorneyFee $attorneyFee)
    {
        try {
            DB::beginTransaction();

            if ($attorneyFee->applications()->count() > 0) {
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
                AttorneyFee::class,
                $attorneyFee->id,
                $request->input('delete_reason')
            );

            $attorneyFee->delete();

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Attorney fee deleted successfully.'
                ]);
            }

            return redirect()
                ->route('feemanagement.attorney-fees.index')
                ->with('success', 'Attorney fee deleted successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error deleting attorney fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete attorney fee.'
                ], 500);
            }

            return back()->with('error', 'An error occurred while deleting the attorney fee.');
        }
    }

    /**
     * Approve an attorney fee.
     */
    public function approve(Request $request, AttorneyFee $attorneyFee)
    {
        try {
            DB::beginTransaction();

            $attorneyFee->update([
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'status' => 'active',
                'updated_by' => auth()->id()
            ]);

            FeeHistoryService::logApproval(AttorneyFee::class, $attorneyFee->id);

            DB::commit();

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Attorney fee approved successfully.'
                ]);
            }

            return back()->with('success', 'Attorney fee approved successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error approving attorney fee: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to approve attorney fee.'
                ], 500);
            }

            return back()->with('error', 'Failed to approve attorney fee.');
        }
    }

    /**
     * Get available currencies.
     */
    /**
     * Show import form.
     */
    public function showImport()
    {
        return view('feemanagement::attorney-fees.import');
    }

    /**
     * Import attorney fees from Excel.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240', // Max 10MB
        ]);

        try {
            $file = $request->file('file');
            
            $import = new \Modules\FeeManagement\Imports\AttorneyFeesImport();
            $import->import($file);

            $successCount = $import->getSuccessCount();
            $errors = $import->getErrors();
            $failures = $import->getFailures();

            $message = "Import completed! Successfully imported {$successCount} attorney fees.";

            if (count($errors) > 0 || count($failures) > 0) {
                $errorCount = count($errors) + count($failures);
                $message .= " {$errorCount} rows had errors.";
                
                // Store errors in session for display
                session()->flash('import_errors', array_merge($errors, array_map(function($f) {
                    return "Row {$f['row']}: " . implode(', ', $f['errors']);
                }, $failures)));
            }

            FeeHistoryService::log(
                AttorneyFee::class,
                0,
                'bulk_import',
                null,
                ['count' => $successCount, 'file' => $file->getClientOriginalName()],
                "Bulk import of {$successCount} attorney fees"
            );

            return redirect()->route('feemanagement.attorney-fees.index')
                ->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Attorney Fee Import Error: ' . $e->getMessage());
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
                new \Modules\FeeManagement\Exports\AttorneyFeesTemplateExport(),
                'attorney_fees_import_template.xlsx'
            );
        } catch (\Exception $e) {
            Log::error('Template Download Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to download template.');
        }
    }

    /**
     * Export attorney fees to Excel.
     */
    public function export(Request $request)
    {
        try {
            $query = AttorneyFee::with(['feeType', 'country']);

            // Apply same filters as index
            if ($request->filled('fee_type_id')) {
                $query->where('fee_type_id', $request->fee_type_id);
            }

            if ($request->filled('service_tier')) {
                $query->where('service_tier', $request->service_tier);
            }

            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            $fees = $query->get();

            return \Maatwebsite\Excel\Facades\Excel::download(
                new \Modules\FeeManagement\Exports\AttorneyFeesExport($fees),
                'attorney_fees_' . now()->format('Y-m-d') . '.xlsx'
            );

        } catch (\Exception $e) {
            Log::error('Attorney Fees Export Error: ' . $e->getMessage());
            return back()->with('error', 'Failed to export attorney fees.');
        }
    }

public function advancedExport(Request $request)


{
    $request->validate([
    'columns' => 'required|array|min:1',
], [
    'columns.required' => 'Please select at least one column to export.',
    'columns.min'      => 'Please select at least one column to export.',
]);

    $query = AttorneyFee::with(['feeType', 'country']);

    // نفس الفلاتر الموجودة في صفحة الـ Index
    if ($request->filled('fee_type_id')) {
        $query->where('fee_type_id', $request->fee_type_id);
    }

    if ($request->filled('pricing_model')) {
        $query->where('pricing_model', $request->pricing_model);
    }

    if ($request->filled('service_tier')) {
        $query->where('service_tier', $request->service_tier);
    }

    if ($request->filled('status')) {
        $query->where('status', $request->status);
    }

    $fees = $query->get();

    $columns = $request->input('columns', []);

    return Excel::download(
        new AttorneyFeesAdvancedExport($fees, $columns),
        'attorney-fees-' . now()->format('Y-m-d_H-i-s') . '.xlsx'
    );
}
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

