<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Document;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Branch;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Position;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class DocumentController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of documents
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Document::with(['documentable.department', 'uploadedBy', 'branch']);

        // Filter by document type
        if ($request->filled('document_type')) {
            $query->where('category', $request->document_type);
        }

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by branch
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        // Filter by employee
        if ($request->filled('employee_id')) {
            $query->where('documentable_type', 'Modules\HR\Entities\Employee')
                ->where('documentable_id', $request->employee_id);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->where('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('created_at', '<=', $request->end_date);
        }

        if (!$employee) {
            // For development, show all documents
            $documents = $query->orderBy('created_at', 'desc')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $documents = $query->orderBy('created_at', 'desc')->paginate(15);
                    break;
                case 'manager':
                    $documents = $query->whereHas('documentable', function ($q) use ($employee) {
                        if ($q->getModel() instanceof Employee) {
                            $q->where('department_id', $employee->department_id);
                        }
                    })->orderBy('created_at', 'desc')->paginate(15);
                    break;
                case 'employee':
                    $documents = $query->where('documentable_type', 'Modules\HR\Entities\Employee')
                        ->where('documentable_id', $employee->id)
                        ->orderBy('created_at', 'desc')
                        ->paginate(15);
                    break;
                default:
                    $documents = collect();
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $documentTypes = ['contract', 'id_card', 'certificate', 'policy', 'form', 'report', 'template', 'procedure', 'other'];
        $categories = ['personal', 'employment', 'legal', 'training', 'performance', 'other'];

        return view('hr::documents.index', compact('documents', 'employees', 'branches', 'documentTypes', 'categories'));
    }

    /**
     * Document templates: the document list filtered to the template category
     */
    public function templates()
    {
        return redirect()->route('hr.documents.index', ['document_type' => 'template']);
    }

    /**
     * Show the form for creating a new document
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $positions = \Modules\HR\Entities\Position::where('status', 'active')->get();
        $documentTypes = ['contract', 'id_card', 'certificate', 'policy', 'form', 'report', 'template', 'procedure', 'other'];
        $categories = ['personal', 'employment', 'legal', 'training', 'performance', 'other'];
        $statuses = ['draft', 'active', 'archived', 'expired'];

        return view('hr::documents.create', compact('employees', 'branches', 'departments', 'positions', 'documentTypes', 'categories', 'statuses'));
    }

    /**
     * Store a newly created document
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'document_type' => 'required|in:contract,id_document,certificate,policy,form,report,other',
            'category' => 'required|in:personal,employment,legal,training,performance,other',
            'status' => 'required|in:draft,active,archived,expired',
            'documentable_type' => 'required|in:Modules\HR\Entities\Employee,Modules\HR\Entities\Department,Modules\HR\Entities\Position',
            'documentable_id' => 'required|integer',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png|max:10240',
            'expiry_date' => 'nullable|date|after:today',
            'tags' => 'nullable|string',
            'is_public' => 'boolean',
            'requires_signature' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Handle file upload (optional)
            $file = $request->file('file');
            $filePath = null;
            $fileName = null;
            $fileSize = null;
            $fileType = null;

            if ($file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('hr/documents', $fileName, 'public');
                $fileSize = $file->getSize();
                $fileType = $file->getMimeType();
            }

            $document = Document::create([
                'title' => $request->title,
                'description' => $request->description,
                'document_type' => $request->document_type,
                'category' => $request->category,
                'status' => $request->status,
                'documentable_type' => $request->documentable_type,
                'documentable_id' => $request->documentable_id,
                'file_path' => $filePath,
                'file_name' => $fileName,
                'file_size' => $fileSize,
                'file_type' => $fileType,
                'expiry_date' => $request->expiry_date,
                'tags' => $request->tags,
                'is_public' => $request->boolean('is_public'),
                'requires_signature' => $request->boolean('requires_signature'),
                'notes' => $request->notes,
                'uploaded_by' => $employee->id,
            ]);

            DB::commit();

            $message = $file ? 'Document uploaded successfully.' : 'Document created successfully.';
            return redirect()->route('hr.documents.show', $document->id)
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            // Clean up uploaded file if document creation fails
            if (isset($filePath) && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            return redirect()->back()
                ->with('error', 'Failed to upload document: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified document
     */
    public function show($id)
    {
        $document = Document::with(['documentable', 'uploadedBy'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all documents
                    break;
                case 'manager':
                    // Managers can see documents related to their department
                    if ($document->documentable_type === 'Modules\HR\Entities\Employee') {
                        if ($document->documentable->department_id !== $employee->department_id) {
                            return view('hr::access-denied');
                        }
                    }
                    break;
                case 'employee':
                    // Employees can only see their own documents or public documents
                    if ($document->documentable_type === 'Modules\HR\Entities\Employee') {
                        if ($document->documentable_id !== $employee->id && !$document->is_public) {
                            return view('hr::access-denied');
                        }
                    } elseif (!$document->is_public) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        return view('hr::documents.show', compact('document'));
    }

    /**
     * Download the document file
     */
    public function download($id)
    {
        $document = Document::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can download all documents
                    break;
                case 'manager':
                    // Managers can download documents related to their department
                    if ($document->documentable_type === 'Modules\HR\Entities\Employee') {
                        if ($document->documentable->department_id !== $employee->department_id) {
                            return view('hr::access-denied');
                        }
                    }
                    break;
                case 'employee':
                    // Employees can only download their own documents or public documents
                    if ($document->documentable_type === 'Modules\HR\Entities\Employee') {
                        if ($document->documentable_id !== $employee->id && !$document->is_public) {
                            return view('hr::access-denied');
                        }
                    } elseif (!$document->is_public) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        // Check if file exists
        if (!$document->file_path) {
            return redirect()->back()->with('error', 'No file attached to this document.');
        }
        
        if (!Storage::disk('public')->exists($document->file_path)) {
            return redirect()->back()->with('error', 'File not found or file path is invalid.');
        }

        // Note: Download tracking columns (download_count, last_downloaded_at) 
        // are not available in the current database schema

        return Storage::disk('public')->download($document->file_path, $document->file_name);
    }

    /**
     * Preview the specified document
     */
    public function preview($id)
    {
        $document = Document::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can preview all documents
                    break;
                case 'manager':
                    // Managers can preview documents related to their department
                    if ($document->documentable_type === 'Modules\HR\Entities\Employee') {
                        if ($document->documentable->department_id !== $employee->department_id) {
                            return view('hr::access-denied');
                        }
                    }
                    break;
                case 'employee':
                    // Employees can only preview their own documents or public documents
                    if ($document->documentable_type === 'Modules\HR\Entities\Employee') {
                        if ($document->documentable_id !== $employee->id && !$document->is_public) {
                            return view('hr::access-denied');
                        }
                    } elseif (!$document->is_public) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        if (!$document->file_path || !Storage::disk('public')->exists($document->file_path)) {
            return redirect()->back()->with('error', 'File not found or no file attached.');
        }

        // Check if document is previewable
        if (!$document->isPreviewable()) {
            return redirect()->back()->with('error', 'This document type cannot be previewed.');
        }

        // Get file content for preview
        $filePath = Storage::disk('public')->path($document->file_path);
        $fileContent = file_get_contents($filePath);
        $mimeType = mime_content_type($filePath);

        return view('hr::documents.preview', compact('document', 'fileContent', 'mimeType'));
    }

    /**
     * Show the form for editing the specified document
     */
    public function edit($id)
    {
        $document = Document::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $departments = Department::where('status', 'active')->get();
        $positions = Position::where('status', 'active')->get();
        $documentTypes = ['contract', 'id_card', 'certificate', 'policy', 'form', 'report', 'template', 'procedure', 'other'];
        $categories = ['personal', 'employment', 'legal', 'training', 'performance', 'other'];
        $statuses = ['draft', 'active', 'archived', 'expired'];

        return view('hr::documents.edit', compact('document', 'employees', 'branches', 'departments', 'positions', 'documentTypes', 'categories', 'statuses'));
    }

    /**
     * Update the specified document
     */
    public function update(Request $request, $id)
    {
        $document = Document::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'document_type' => 'required|in:contract,id_document,certificate,policy,form,report,other',
            'category' => 'required|in:personal,employment,legal,training,performance,other',
            'status' => 'required|in:draft,active,archived,expired',
            'documentable_type' => 'required|in:Modules\HR\Entities\Employee,Modules\HR\Entities\Department,Modules\HR\Entities\Position',
            'documentable_id' => 'required|integer',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'file' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,jpg,jpeg,png|max:10240',
            'expiry_date' => 'nullable|date|after:today',
            'tags' => 'nullable|string',
            'is_public' => 'boolean',
            'requires_signature' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $data = $request->except('file');

            // Handle file upload if new file is provided
            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('hr/documents', $fileName, 'public');

                // Delete old file
                if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                    Storage::disk('public')->delete($document->file_path);
                }

                $data['file_path'] = $filePath;
                $data['file_name'] = $fileName;
                $data['file_size'] = $file->getSize();
                $data['file_type'] = $file->getMimeType();
            }

            $document->update($data);

            DB::commit();

            return redirect()->route('hr.documents.show', $document->id)
                ->with('success', 'Document updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update document: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified document
     */
    public function destroy($id)
    {
        $document = Document::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        try {
            DB::beginTransaction();

            // Delete file from storage
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            $document->delete();

            DB::commit();

            return redirect()->route('hr.documents.index')
                ->with('success', 'Document deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete document: ' . $e->getMessage());
        }
    }

    /**
     * Update document status
     */
    public function updateStatus(Request $request, $id)
    {
        $document = Document::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:draft,active,archived,expired'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $document->update(['status' => $request->status]);
            
            return response()->json([
                'success' => true,
                'message' => 'Document status updated successfully',
                'status' => $document->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Show document dashboard
     */
    public function dashboard()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        switch ($employee->hr_role) {
            case 'hr_team':
                case 'director':
                return $this->hrTeamDashboard();
            case 'manager':
                return $this->managerDashboard($employee);
            case 'employee':
                return $this->employeeDashboard($employee);
            default:
                return view('hr::access-denied');
        }
    }

    /**
     * HR Team Document Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_documents' => Document::count(),
            'active_documents' => Document::where('status', 'active')->count(),
            'expired_documents' => Document::where('expiry_date', '<', Carbon::now())->count(),
            'total_size' => Document::sum('file_size'),
            'documents_by_type' => Document::selectRaw('document_type, COUNT(*) as count')
                ->groupBy('document_type')
                ->get(),
            'documents_by_category' => Document::selectRaw('category, COUNT(*) as count')
                ->groupBy('category')
                ->get(),
            'recent_uploads' => Document::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', Carbon::now()->subDays(30))
                ->groupBy('date')
                ->orderBy('date', 'desc')
                ->get(),
        ];

        $recentDocuments = Document::with(['documentable', 'uploadedBy'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $expiringDocuments = Document::where('expiry_date', '>=', Carbon::now())
            ->where('expiry_date', '<=', Carbon::now()->addDays(30))
            ->with(['documentable'])
            ->orderBy('expiry_date')
            ->limit(10)
            ->get();

        return view('hr::documents.dashboard.hr-team', compact('stats', 'recentDocuments', 'expiringDocuments'));
    }

    /**
     * Manager Document Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'department_documents' => Document::whereHas('documentable', function ($q) use ($employee) {
                if ($q->getModel() instanceof Employee) {
                    $q->where('department_id', $employee->department_id);
                }
            })->count(),
            'active_department_documents' => Document::whereHas('documentable', function ($q) use ($employee) {
                if ($q->getModel() instanceof Employee) {
                    $q->where('department_id', $employee->department_id);
                }
            })->where('status', 'active')->count(),
            'expiring_department_documents' => Document::whereHas('documentable', function ($q) use ($employee) {
                if ($q->getModel() instanceof Employee) {
                    $q->where('department_id', $employee->department_id);
                }
            })->where('expiry_date', '>=', Carbon::now())
                ->where('expiry_date', '<=', Carbon::now()->addDays(30))
                ->count(),
        ];

        $departmentDocuments = Document::whereHas('documentable', function ($q) use ($employee) {
            if ($q->getModel() instanceof Employee) {
                $q->where('department_id', $employee->department_id);
            }
        })->with(['documentable', 'uploadedBy'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('hr::documents.dashboard.manager', compact('stats', 'departmentDocuments'));
    }

    /**
     * Employee Document Dashboard
     */
    private function employeeDashboard($employee)
    {
        $personalDocuments = Document::where('documentable_type', 'Modules\HR\Entities\Employee')
            ->where('documentable_id', $employee->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $publicDocuments = Document::where('is_public', true)
            ->where('documentable_type', '!=', 'Modules\HR\Entities\Employee')
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'personal_documents' => $personalDocuments->count(),
            'public_documents' => $publicDocuments->count(),
            'expiring_documents' => $personalDocuments->where('expiry_date', '>=', Carbon::now())
                ->where('expiry_date', '<=', Carbon::now()->addDays(30))
                ->count(),
        ];

        return view('hr::documents.dashboard.employee', compact('personalDocuments', 'publicDocuments', 'stats'));
    }

    /**
     * Show document report
     */
    public function report(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $documentType = $request->get('document_type');
        $category = $request->get('category');

        $query = Document::with(['documentable', 'uploadedBy'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($documentType) {
            $query->where('document_type', $documentType);
        }

        if ($category) {
            $query->where('category', $category);
        }

        $documents = $query->get();

        $report = [
            'total_documents' => $documents->count(),
            'total_size' => $documents->sum('file_size'),
            'documents_by_type' => $documents->groupBy('document_type')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'size' => $group->sum('file_size'),
                    ];
                }),
            'documents_by_category' => $documents->groupBy('category')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'size' => $group->sum('file_size'),
                    ];
                }),
            'documents_by_status' => $documents->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'size' => $group->sum('file_size'),
                    ];
                }),
            'monthly_trends' => $documents->groupBy(function ($document) {
                return Carbon::parse($document->created_at)->format('Y-m');
            })->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'size' => $group->sum('file_size'),
                ];
            }),
        ];

        $documentTypes = ['contract', 'id_card', 'certificate', 'policy', 'form', 'report', 'template', 'procedure', 'other'];
        $categories = ['personal', 'employment', 'legal', 'training', 'performance', 'other'];

        return view('hr::documents.report', compact('report', 'startDate', 'endDate', 'documentTypes', 'documentType', 'categories', 'category'));
    }

    /**
     * Export document data
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $documentType = $request->get('document_type');
        $category = $request->get('category');

        $query = Document::with(['documentable', 'uploadedBy'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($documentType) {
            $query->where('document_type', $documentType);
        }

        if ($category) {
            $query->where('category', $category);
        }

        $documents = $query->get();

        $filename = "document_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($documents) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Title', 'Document Type', 'Category', 'Status', 'File Name', 'File Size (bytes)', 
                'Uploaded By', 'Created Date', 'Expiry Date', 'Downloads'
            ]);

            // Add data
            foreach ($documents as $document) {
                fputcsv($file, [
                    $document->title,
                    $document->document_type,
                    $document->category,
                    $document->status,
                    $document->file_name,
                    $document->file_size,
                    $document->uploadedBy ? $document->uploadedBy->first_name . ' ' . $document->uploadedBy->last_name : 'N/A',
                    $document->created_at->format('Y-m-d H:i:s'),
                    $document->expiry_date ?? 'N/A',
                    $document->download_count,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
