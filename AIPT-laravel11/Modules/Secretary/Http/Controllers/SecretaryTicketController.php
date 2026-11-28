<?php

namespace Modules\Secretary\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Modules\Secretary\Entities\SecretaryTicket;
use Modules\Secretary\Entities\SecretaryTicketComment;
use Modules\Secretary\Http\Requests\StoreSecretaryTicketRequest;
use Modules\Secretary\Http\Requests\UpdateSecretaryTicketRequest;
use Modules\Secretary\Services\SecretaryPrepPdfRenderer;
use Modules\Secretary\Services\SecretaryTicketService;
use Modules\Tasks\Support\VoiceRecordingRules;

class SecretaryTicketController extends Controller
{
    protected $secretaryTicketService;

    public function __construct(SecretaryTicketService $secretaryTicketService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:secretary-ticket-list', ['only' => ['lookupLitigations', 'lookupPatents', 'lookupPrepAgents', 'lookupPrepClients', 'lookupPrepCountries', 'lookupTrademarks', 'lookupUsers']]);
        $this->middleware('permission:secretary-attachment-delete', ['only' => ['deleteAttachment']]);

        $this->secretaryTicketService = $secretaryTicketService;
        $this->middleware('permission:secretary-ticket-list', ['only' => ['index', 'show', 'exportPdf', 'downloadAttachment', 'exportJpg', 'downloadAttyInstructionRecording']]);
        $this->middleware('permission:secretary-ticket-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:secretary-ticket-edit', ['only' => ['edit', 'update', 'updateSuggestedSolutions', 'storeAttyInstructionRecording']]);
        $this->middleware('permission:secretary-ticket-delete', ['only' => ['destroy']]);
        $this->middleware('permission:secretary-ticket-assign', ['only' => ['assign']]);
        $this->middleware('permission:secretary-ticket-status-update', ['only' => ['updateStatus']]);
        $this->middleware('permission:secretary-ticket-priority-update', ['only' => ['updatePriority']]);
        $this->middleware('permission:secretary-dashboard-view', ['only' => ['dashboard']]);
        $this->middleware('permission:secretary-manager-tickets', ['only' => ['ticketManager']]);
        $this->middleware('permission:secretary-manager-dashboard', ['only' => ['dashbordmangeticket']]);
    }

    private function authorizeTicketDepartmentAccess(SecretaryTicket $ticket): void
    {
        $user = auth()->user();
        if (! $ticket->isVisibleToUser($user)) {
            abort(403);
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $query = SecretaryTicket::query()
            ->visibleToUser(auth()->user())
            ->with(['creator', 'assignee', 'department'])
            ->when($request->boolean('team'), function ($query) {
                // Manager view: only tickets created by direct reports
                $managerId = auth()->id();
                if (! $managerId) {
                    return $query->whereRaw('1 = 0');
                }

                return $query->whereHas('creator', function ($q) use ($managerId) {
                    $q->where('manger_id', $managerId);
                });
            })
            ->when($request->status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->when($request->priority, function ($query, $priority) {
                return $query->where('priority', $priority);
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                return $query->where('category_id', $request->category);
            })
            ->when($request->overdue, function ($query) {
                return $query->overdue();
            })
            ->when($request->assigned_to, function ($query, $assignedTo) {
                return $query->where('assigned_to', $assignedTo);
            })
            ->when($request->created_by, function ($query, $createdBy) {
                return $query->where('created_by', $createdBy);
            })
            ->when($request->filled('created_from'), function ($query) use ($request) {
                return $query->whereDate('created_at', '>=', $request->created_from);
            })
            ->when($request->filled('created_to'), function ($query) use ($request) {
                return $query->whereDate('created_at', '<=', $request->created_to);
            })
            ->when($request->filled('client'), function ($query) use ($request) {
                $term = trim((string) $request->get('client'));
                if ($term === '') {
                    return $query;
                }

                return $query->where(function ($q) use ($term) {
                    $like = "%{$term}%";
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.client_name')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.client_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.reference')) LIKE ?", [$like]);
                });
            })
            ->when($request->filled('agent'), function ($query) use ($request) {
                $term = trim((string) $request->get('agent'));
                if ($term === '') {
                    return $query;
                }

                return $query->where(function ($q) use ($term) {
                    $like = "%{$term}%";
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.agent_name')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.agent_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.reference')) LIKE ?", [$like]);
                });
            })
            ->when($request->filled('country'), function ($query) use ($request) {
                $term = trim((string) $request->get('country'));
                if ($term === '') {
                    return $query;
                }

                return $query->where(function ($q) use ($term) {
                    $like = "%{$term}%";
                    // Match country in client / agent identity and procedure country for any team.
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.client_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.agent_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.procedure_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.procedure_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.g.procedure_country')) LIKE ?", [$like]);
                });
            })
            ->when($request->search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('ticket_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('created_at', 'desc');

        if ($request->ajax()) {
            $tickets = $query->paginate(25);

            // Transform the data for AJAX response
            $tickets->getCollection()->transform(function ($ticket) {
                return [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'title' => $ticket->title,
                    'is_private' => (bool) $ticket->is_private,
                    'priority' => $ticket->priority,
                    'status' => $ticket->status,
                    'creator_name' => $ticket->creator ? $ticket->creator->name : 'N/A',
                    'assignee_name' => $ticket->assignee ? $ticket->assignee->name : 'Unassigned',
                    'department_name' => $ticket->department ? $ticket->department->name : 'N/A',
                    'due_date' => $ticket->due_date ? $ticket->due_date->format('Y-m-d') : null,
                    'days_open' => $ticket->days_open,
                    'is_overdue' => $ticket->is_overdue,
                    'created_at' => $ticket->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $ticket->updated_at->format('Y-m-d H:i:s')
                ];
            });

            return response()->json([
                'data' => $tickets->items(),
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
                'from' => $tickets->firstItem(),
                'to' => $tickets->lastItem()
            ]);
        }

        $users = \App\Models\User::select('id', 'name')->get();
        $departments = \App\Models\Department::select('id', 'department_name')->get();
        $categories = \Modules\Secretary\Entities\Category::ordered()->get();

        return view('secretary::tickets.index', compact('users', 'departments', 'categories'));
    }

    public function ticketManager(Request $request)
    {

        $user = auth()->user();
        $query = SecretaryTicket::query()
            ->visibleToUser($user)
            ->with(['creator', 'assignee', 'department'])
            ->whereHas('creator', function ($q) use ($user) {
                $q->where('department_id', $user->department_id);
            })
            ->when($request->status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->when($request->priority, function ($query, $priority) {
                return $query->where('priority', $priority);
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                return $query->where('category_id', $request->category);
            })
            ->when($request->overdue, function ($query) {
                return $query->overdue();
            })
            ->when($request->assigned_to, function ($query, $assignedTo) {
                return $query->where('assigned_to', $assignedTo);
            })
            ->when($request->created_by, function ($query, $createdBy) {
                return $query->where('created_by', $createdBy);
            })
            ->when($request->filled('created_from'), function ($query) use ($request) {
                return $query->whereDate('created_at', '>=', $request->created_from);
            })
            ->when($request->filled('created_to'), function ($query) use ($request) {
                return $query->whereDate('created_at', '<=', $request->created_to);
            })
            ->when($request->filled('client'), function ($query) use ($request) {
                $term = trim((string) $request->get('client'));
                if ($term === '') {
                    return $query;
                }

                return $query->where(function ($q) use ($term) {
                    $like = "%{$term}%";
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.client_name')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.client_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.reference')) LIKE ?", [$like]);
                });
            })
            ->when($request->filled('agent'), function ($query) use ($request) {
                $term = trim((string) $request->get('agent'));
                if ($term === '') {
                    return $query;
                }

                return $query->where(function ($q) use ($term) {
                    $like = "%{$term}%";
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.agent_name')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.agent_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.reference')) LIKE ?", [$like]);
                });
            })
            ->when($request->filled('country'), function ($query) use ($request) {
                $term = trim((string) $request->get('country'));
                if ($term === '') {
                    return $query;
                }

                return $query->where(function ($q) use ($term) {
                    $like = "%{$term}%";
                    // Match country in client / agent identity and procedure country for any team.
                    $q->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.client_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.agent_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.c.procedure_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.a.procedure_country')) LIKE ?", [$like])
                        ->orWhereRaw("JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '$.g.procedure_country')) LIKE ?", [$like]);
                });
            })
            ->when($request->search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('ticket_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('created_at', 'desc');


        if ($request->ajax()) {
            $tickets = $query->paginate(25);

            // Transform the data for AJAX response
            $tickets->getCollection()->transform(function ($ticket) {
                return [
                    'id' => $ticket->id,
                    'ticket_number' => $ticket->ticket_number,
                    'title' => $ticket->title,
                    'is_private' => (bool) $ticket->is_private,
                    'priority' => $ticket->priority,
                    'status' => $ticket->status,
                    'creator_name' => $ticket->creator ? $ticket->creator->name : 'N/A',
                    'assignee_name' => $ticket->assignee ? $ticket->assignee->name : 'Unassigned',
                    'department_name' => $ticket->department ? $ticket->department->name : 'N/A',
                    'due_date' => $ticket->due_date ? $ticket->due_date->format('Y-m-d') : null,
                    'days_open' => $ticket->days_open,
                    'is_overdue' => $ticket->is_overdue,
                    'created_at' => $ticket->created_at->format('Y-m-d H:i:s'),
                    'updated_at' => $ticket->updated_at->format('Y-m-d H:i:s')
                ];
            });

            return response()->json([
                'data' => $tickets->items(),
                'current_page' => $tickets->currentPage(),
                'last_page' => $tickets->lastPage(),
                'per_page' => $tickets->perPage(),
                'total' => $tickets->total(),
                'from' => $tickets->firstItem(),
                'to' => $tickets->lastItem()
            ]);
        }

        $users = \App\Models\User::select('id', 'name')->get();
        $departments = \App\Models\Department::select('id', 'department_name')->get();
        $categories = \Modules\Secretary\Entities\Category::ordered()->get();

        return view('secretary::tickets.mangeindex', compact('users', 'departments', 'categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        // Avoid loading huge tables into dropdowns (production performance).
        // Users / Trademarks / Litigations / Patents are loaded via Select2 AJAX lookups.
        $departments = \App\Models\Department::select('id', 'department_name')->get();
        $priorities = \Modules\Secretary\Entities\Priority::active()->ordered()->get();
        $categories = \Modules\Secretary\Entities\Category::active()->ordered()->get();

        // Handle pre-selection from other modules
        $relatedType = $request->get('related_type');
        $relatedId = $request->get('related_id');
        $preSelected = null;
        $relatedPatentCountryDetailId = null;
        $oldAssignedTo = $request->session()->getOldInput('assigned_to');
        $oldTrademarkId = $request->session()->getOldInput('related_trademark_id');
        $oldLitigationId = $request->session()->getOldInput('related_litigation_id');
        $oldPatentId = $request->session()->getOldInput('related_patent_id');

        $selectedAssignedUser = $oldAssignedTo ? \App\Models\User::select('id', 'name')->find($oldAssignedTo) : null;
        $selectedTrademark = $oldTrademarkId ? \App\Models\TradeMarkTicket::select('id', 'trademark_name', 'aiptref')->find($oldTrademarkId) : null;
        $selectedLitigation = $oldLitigationId ? \Modules\Litigation\Entities\LiCases::select('id', 'title', 'aiptref')->find($oldLitigationId) : null;
        $selectedPatent = $oldPatentId ? \Modules\Patent\Entities\PatentTicket::select('id', 'application_title', 'aipt_ref as aiptref')->find($oldPatentId) : null;
        $clients = \Modules\Accounting\Entities\Client::with(['country'])->withCount('invoices')->get();

        if ($relatedType && $relatedId) {
            switch ($relatedType) {
                case 'trademark':
                    $preSelected = \App\Models\TradeMarkTicket::find($relatedId);
                    break;
                case 'litigation':
                    $preSelected = \Modules\Litigation\Entities\LiCases::find($relatedId);
                    break;
                case 'patent':
                    $preSelected = \Modules\Patent\Entities\PatentTicket::find($relatedId);
                    break;
                case 'patent_country_detail':
                    $relatedPatentCountryDetailId = (int) $relatedId;
                    $rootPatentId = \Modules\Patent\Support\PatentCountryDetailScope::getRootPatentApplicationIdFromCountryDetailId((int) $relatedId);
                    if ($rootPatentId) {
                        $preSelected = \Modules\Patent\Entities\PatentTicket::find($rootPatentId);
                    }
                    break;
            }
        }

        return view('secretary::tickets.create', compact(
            'departments',
            'priorities',
            'categories',
            'relatedType',
            'relatedId',
            'preSelected',
            'relatedPatentCountryDetailId',
            'selectedAssignedUser',
            'selectedTrademark',
            'selectedLitigation',
            'selectedPatent',
            'clients'
        ));
    }

    public function lookupUsers(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;

        $query = \App\Models\User::query()->select('id', 'name')->orderBy('name');
        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }
        $results = $query->skip(($page - 1) * $perPage)->take($perPage + 1)->get();

        return response()->json([
            'results' => $results->take($perPage)->map(fn($u) => ['id' => $u->id, 'text' => $u->name])->values(),
            'pagination' => ['more' => $results->count() > $perPage],
        ]);
    }

    public function lookupTrademarks(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;

        $query = \App\Models\TradeMarkTicket::query()->select('id', 'trademark_name', 'aiptref')->orderByDesc('id');
        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('trademark_name', 'like', "%{$q}%")
                    ->orWhere('aiptref', 'like', "%{$q}%");
            });
        }
        $results = $query->skip(($page - 1) * $perPage)->take($perPage + 1)->get();

        return response()->json([
            'results' => $results->take($perPage)->map(fn($t) => ['id' => $t->id, 'text' => trim(($t->aiptref ? $t->aiptref . ' - ' : '') . $t->trademark_name)])->values(),
            'pagination' => ['more' => $results->count() > $perPage],
        ]);
    }

    public function lookupLitigations(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;

        $query = \Modules\Litigation\Entities\LiCases::query()->select('id', 'title', 'aiptref')->orderByDesc('id');
        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('title', 'like', "%{$q}%")
                    ->orWhere('aiptref', 'like', "%{$q}%");
            });
        }
        $results = $query->skip(($page - 1) * $perPage)->take($perPage + 1)->get();

        return response()->json([
            'results' => $results->take($perPage)->map(fn($l) => ['id' => $l->id, 'text' => trim(($l->aiptref ? $l->aiptref . ' - ' : '') . $l->title)])->values(),
            'pagination' => ['more' => $results->count() > $perPage],
        ]);
    }

    public function lookupPatents(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 20;

        $query = \Modules\Patent\Entities\PatentTicket::query()->select('id', 'application_title', 'aipt_ref as aiptref')->orderByDesc('id');
        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('application_title', 'like', "%{$q}%")
                    ->orWhere('aipt_ref', 'like', "%{$q}%");
            });
        }
        $results = $query->skip(($page - 1) * $perPage)->take($perPage + 1)->get();

        return response()->json([
            'results' => $results->take($perPage)->map(fn($p) => ['id' => $p->id, 'text' => trim(($p->aiptref ? $p->aiptref . ' - ' : '') . $p->application_title)])->values(),
            'pagination' => ['more' => $results->count() > $perPage],
        ]);
    }

    private function lookupDistinctPrepValue(Request $request, array $jsonPaths, int $perPage = 20)
    {
        $q = trim((string) $request->get('q', ''));
        $page = max(1, (int) $request->get('page', 1));
        $offset = ($page - 1) * $perPage;

        $selects = [];
        foreach ($jsonPaths as $path) {
            $selects[] = "NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(secretary_data_preparation, '{$path}'))), '')";
        }
        $coalesce = 'COALESCE(' . implode(',', $selects) . ')';

        $base = \Modules\Secretary\Entities\SecretaryTicket::query()
            ->visibleToUser($request->user())
            ->selectRaw("{$coalesce} as v")
            ->whereNotNull('secretary_data_preparation')
            ->whereRaw("{$coalesce} is not null");

        if ($q !== '') {
            $base->whereRaw("{$coalesce} LIKE ?", ["%{$q}%"]);
        }

        $rows = $base
            ->groupBy('v')
            ->orderBy('v')
            ->skip($offset)
            ->take($perPage + 1)
            ->get()
            ->pluck('v')
            ->filter()
            ->values();

        return response()->json([
            'results' => $rows->take($perPage)->map(fn($v) => ['id' => $v, 'text' => $v])->values(),
            'pagination' => ['more' => $rows->count() > $perPage],
        ]);
    }

    public function lookupPrepClients(Request $request)
    {
        // Clients team: client_name
        return $this->lookupDistinctPrepValue($request, ['$.c.client_name']);
    }

    public function lookupPrepAgents(Request $request)
    {
        // Agents team: agent_name
        return $this->lookupDistinctPrepValue($request, ['$.a.agent_name']);
    }

    public function lookupPrepCountries(Request $request)
    {
        // Country can come from multiple places (client/agent identity + procedure country)
        return $this->lookupDistinctPrepValue($request, [
            '$.c.client_country',
            '$.a.agent_country',
            '$.c.procedure_country',
            '$.a.procedure_country',
            '$.g.procedure_country',
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreSecretaryTicketRequest $request)
    {
        try {
            $ticket = $this->secretaryTicketService->createTicket($request->validated());

            return redirect()->route('secretary.tickets.show', $ticket->id)
                ->with('success', 'Ticket created successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error creating ticket: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $ticket->load(['creator', 'assignee', 'department', 'category', 'comments.author', 'activities.performer']);

        return view('secretary::tickets.show', compact('ticket'));
    }

    /**
     * Export ticket details as PDF.
     */
    public function exportPdf(SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $ticket->refresh();
        $ticket->load('department');

        $html = view('secretary::tickets.pdf-prep-only', compact('ticket'))->render();

        try {
            $binary = app(SecretaryPrepPdfRenderer::class)->htmlToPdfBinary($html);
        } catch (\Throwable $e) {
            report($e);
            if (app()->environment('production')) {
                abort(500, __('PDF generator is not configured correctly on the server (mPDF). Please contact the administrator.'));
            }
            $binary = Pdf::loadView('secretary::tickets.pdf-prep-only', compact('ticket'))
                ->setPaper('a4', 'portrait')
                ->output();
        }

        $filename = 'Secretary-Prep-' . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $ticket->ticket_number) . '-' . now()->format('Y-m-d') . '.pdf';

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }


    public function exportJpg(SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $ticket->refresh();
        $ticket->load('department');

        $html = view('secretary::tickets.jpg-prep-only', compact('ticket'))->render();

        $filename = 'Secretary-Prep-' . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $ticket->ticket_number) . '-' . now()->format('Y-m-d') . '.jpg';

        // حفظ HTML مؤقت
        $tempHtml = storage_path('app/temp_ticket.html');
        file_put_contents($tempHtml, $html);

        $tempImage = storage_path('app/temp_ticket.jpg');

        // تنفيذ الأمر
        $command = "wkhtmltoimage --quality 100 --enable-local-file-access --disable-smart-width --zoom 1.2 --width 1240 --height 1754 $tempHtml $tempImage";
        exec($command);

        if (!file_exists($tempImage)) {
            abort(500, 'Image generation failed.');
        }

        $image = file_get_contents($tempImage);

        // حذف الملفات المؤقتة
        @unlink($tempHtml);
        @unlink($tempImage);

        return response($image, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
    /**
     * Stream a ticket attachment from storage (works without public/storage symlink; avoids APP_URL mismatches).
     */
    public function downloadAttachment(SecretaryTicket $ticket, int $index)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $attachments = $ticket->attachments ?? [];
        if (! array_key_exists($index, $attachments)) {
            abort(404);
        }
        $meta = $attachments[$index];
        $path = $meta['path'] ?? null;
        if (! $path || ! Storage::disk('public')->exists($path)) {
            abort(404, __('Attachment file is missing on the server.'));
        }

        return Storage::disk('public')->response(
            $path,
            $meta['original_name'] ?? 'attachment',
            array_filter([
                'Content-Type' => $meta['mime_type'] ?? null,
            ])
        );
    }

    /**
     * Delete an attachment from a ticket (by index).
     */
    public function deleteAttachment(Request $request, SecretaryTicket $ticket, int $index)
    {
        $this->authorizeTicketDepartmentAccess($ticket);

        $attachments = $ticket->attachments ?? [];
        if (! array_key_exists($index, $attachments)) {
            abort(404);
        }

        $meta = $attachments[$index] ?? [];
        $path = $meta['path'] ?? null;

        unset($attachments[$index]);
        $attachments = array_values($attachments);

        $ticket->update([
            'attachments' => $attachments,
            'last_updated_by' => auth()->id(),
        ]);

        if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()
            ->back()
            ->with('success', __('Attachment deleted successfully.'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $ticket->loadMissing('allowedUsers');
        $departments = \App\Models\Department::select('id', 'department_name')->get();
        $categories = \Modules\Secretary\Entities\Category::query()
            ->where(function ($query) use ($ticket) {
                $query->active();
                if ($ticket->category_id) {
                    $query->orWhere('id', $ticket->category_id);
                }
            })
            ->ordered()
            ->get();
        // Avoid loading huge tables for dropdowns; use AJAX lookups (same as create).
        $oldAssignedTo = request()->session()->getOldInput('assigned_to');
        $oldTrademarkId = request()->session()->getOldInput('related_trademark_id');
        $oldLitigationId = request()->session()->getOldInput('related_litigation_id');
        $oldPatentId = request()->session()->getOldInput('related_patent_id');

        $assignedToId = $oldAssignedTo !== null && $oldAssignedTo !== '' ? $oldAssignedTo : $ticket->assigned_to;
        $selectedAssignedUser = $assignedToId ? \App\Models\User::select('id', 'name')->find($assignedToId) : null;

        $trademarkId = $oldTrademarkId !== null && $oldTrademarkId !== '' ? $oldTrademarkId : $ticket->related_trademark_id;
        $selectedTrademark = $trademarkId ? \App\Models\TradeMarkTicket::select('id', 'trademark_name', 'aiptref')->find($trademarkId) : null;

        $litigationId = $oldLitigationId !== null && $oldLitigationId !== '' ? $oldLitigationId : $ticket->related_litigation_id;
        $selectedLitigation = $litigationId ? \Modules\Litigation\Entities\LiCases::select('id', 'title', 'aiptref')->find($litigationId) : null;

        $patentId = $oldPatentId !== null && $oldPatentId !== '' ? $oldPatentId : $ticket->related_patent_id;
        $selectedPatent = $patentId ? \Modules\Patent\Entities\PatentTicket::select('id', 'application_title', 'aipt_ref as aiptref')->find($patentId) : null;
        $clients = \Modules\Accounting\Entities\Client::with(['country'])->withCount('invoices')->get();

        return view('secretary::tickets.edit', compact(
            'ticket',
            'departments',
            'categories',
            'selectedAssignedUser',
            'selectedTrademark',
            'selectedLitigation',
            'selectedPatent',
            'clients'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateSecretaryTicketRequest $request, SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        try {
            $this->secretaryTicketService->updateTicket($ticket, $request->validated());

            return redirect()->route('secretary.tickets.show', $ticket->id)
                ->with('success', 'Ticket updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Error updating ticket: ' . $e->getMessage());
        }
    }

    /**
     * Save which suggested solutions are checked. The wording stays as stored.
     */
    public function updateSuggestedSolutions(Request $request, SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);

        $validated = $request->validate([
            'suggested_solution_checks' => 'nullable|array',
            'suggested_solution_checks.*' => 'integer|min:0',
        ]);

        if (! is_array($ticket->suggested_solutions)) {
            return redirect()->route('secretary.tickets.show', $ticket->id);
        }

        $checks = $validated['suggested_solution_checks'] ?? [];
        $ticket->update([
            'suggested_solutions' => $ticket->withSuggestedSolutionChecks($checks),
            'last_updated_by' => auth()->id(),
        ]);

        return redirect()->route('secretary.tickets.show', $ticket->id)
            ->with('success', __('Suggested solutions updated.'));
    }

    /**
     * Store a microphone recording sent from Atty's instructions on the ticket page.
     */
    public function storeAttyInstructionRecording(Request $request, SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);

        $request->validate([
            'recording' => VoiceRecordingRules::fileRules(),
        ]);

        $file = $request->file('recording');
        $path = $file->store('secretary/atty-instructions', 'public');
        $recordings = is_array($ticket->atty_instruction_recordings) ? $ticket->atty_instruction_recordings : [];
        $recordings[] = [
            'original_name' => $file->getClientOriginalName() ?: ('voice-instruction.' . ($file->extension() ?: 'webm')),
            'path' => $path,
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType() ?: $file->getClientMimeType(),
            'uploaded_at' => now()->toISOString(),
            'uploaded_by' => auth()->id(),
        ];

        $ticket->update([
            'atty_instruction_recordings' => array_values($recordings),
            'last_updated_by' => auth()->id(),
        ]);

        return redirect()->route('secretary.tickets.show', $ticket->id)
            ->with('success', __('Voice instruction sent.'));
    }

    /**
     * Stream one Atty's instructions voice recording.
     */
    public function downloadAttyInstructionRecording(SecretaryTicket $ticket, int $index)
    {
        $this->authorizeTicketDepartmentAccess($ticket);

        $recordings = is_array($ticket->atty_instruction_recordings) ? $ticket->atty_instruction_recordings : [];
        if (! array_key_exists($index, $recordings)) {
            abort(404);
        }

        $meta = $recordings[$index];
        $path = $meta['path'] ?? null;
        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            abort(404, __('Recording file is missing on the server.'));
        }

        return Storage::disk('public')->response(
            $path,
            $meta['original_name'] ?? 'voice-instruction',
            array_filter([
                'Content-Type' => $meta['mime_type'] ?? null,
            ])
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        try {
            $ticket->delete();

            return response()->json(['success' => true, 'message' => 'Ticket deleted successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error deleting ticket: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Assign ticket to user
     */
    public function assign(Request $request, SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $request->validate([
            'assigned_to' => 'required|exists:users,id'
        ]);

        try {
            $ticket->assignTo($request->assigned_to);

            return response()->json(['success' => true, 'message' => 'Ticket assigned successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error assigning ticket: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update ticket status
     */
    public function updateStatus(Request $request, SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $request->validate([
            'status' => 'required|in:open,in_progress,pending,resolved,closed,cancelled'
        ]);

        try {
            $ticket->updateStatus($request->status);

            return response()->json(['success' => true, 'message' => 'Ticket status updated successfully.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error updating status: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Dashboard statistics
     */
    public function dashboard()
    {
        $stats = $this->secretaryTicketService->getDashboardStats();

        return view('secretary::dashboard', compact('stats'));
    }


    public function dashbordmangeticket()
    {
        $stats = $this->secretaryTicketService->getmangerStats();

        return view('secretary::dashboard', compact('stats'));
    }

    /**
     * Update ticket priority
     */
    public function updatePriority(Request $request, SecretaryTicket $ticket)
    {
        $this->authorizeTicketDepartmentAccess($ticket);
        $request->validate([
            'priority' => 'required|in:low,medium,high,urgent',
            'reason' => 'nullable|string|max:500'
        ]);

        $oldPriority = $ticket->priority;
        $newPriority = $request->priority;
        $reason = $request->reason;

        $userId = auth()->id() ?? 1; // Default to user ID 1 if no auth

        $ticket->update([
            'priority' => $newPriority,
            'last_updated_by' => $userId
        ]);

        // Log the activity
        $description = "Priority changed from {$oldPriority} to {$newPriority}";
        if ($reason) {
            $description .= ". Reason: {$reason}";
        }

        $ticket->activities()->create([
            'action' => 'priority_changed',
            'description' => $description,
            'old_values' => ['priority' => $oldPriority],
            'new_values' => ['priority' => $newPriority],
            'performed_by' => $userId
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Priority updated successfully'
        ]);
    }
}
