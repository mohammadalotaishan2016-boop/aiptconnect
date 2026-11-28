<?php

namespace App\Http\Controllers;

use DB;
use Normalizer;
use App\Models\Department;
use Illuminate\Http\Request;
use App\Models\AccTransaction;
use Illuminate\Support\Carbon;
use App\Models\TradeMarkTicket;
use Illuminate\Validation\Rule;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\DeadlineDatesMessages;
use App\Models\ActionsTypeTransaction;

use App\Models\TrademarkTicketHistory;
use App\Models\TrademarkChangeLog;
use Illuminate\Support\Facades\Schema;
use App\Exports\TrademarkInvoiceExport;

use App\Models\AccTransactionsComments;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiCaseAuditLog;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use Maatwebsite\Excel\Facades\Excel;

class AccTransactionController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:transaction-view', ['only' => ['fetch', 'routeindexaccess', 'fetchCurrencies']]);
        $this->middleware('permission:transaction-toggle-bill', ['only' => ['makeBilled']]);
        $this->middleware('permission:transaction-edit', ['only' => ['patchPendingCurrency', 'patchPendingField']]);
        $this->middleware('permission:transaction-export', ['only' => ['testArabicExcel', 'tmColumnsImport', 'tmColumnsTemplate']]);

        $this->middleware('auth');
        $this->middleware('permission:transaction-list|transaction-create|transaction-edit|transaction-view|transaction-approve', ['only' => ['index', 'show', 'MyTransactions', 'MyTransactionsAjax', 'RelatedToTransAction']]);
        $this->middleware('permission:transaction-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:transaction-edit|transaction-approve|transaction-reject', ['only' => ['edit', 'update']]);
        $this->middleware('permission:transaction-delete', ['only' => ['destroy']]);
        $this->middleware('permission:transaction-view', ['only' => ['getTransactionDetails']]);
        $this->middleware('permission:transaction-approve|transaction-reject', ['only' => ['getRoleDashboard', 'getPendingTransactionsForRole', 'getWaitingTransactions']]);
        $this->middleware('permission:transaction-toggle-bill', ['only' => ['toggleHasBill']]);
        $this->middleware('permission:transaction-report', ['only' => ['indexReportTm', 'indexReportLi', 'generateReport', 'generateTmReport', 'generateLiReport']]);
        $this->middleware('permission:transaction-export', ['only' => ['exportReport', 'exportexReport', 'exportliexReport']]);
    }

    // ←— HERE: class properties
    protected $filterDefinitions = [
        'aiptref'   => ['type' => 'text',        'method' => 'like'],
        'status'    => ['type' => 'multiselect', 'method' => 'in'],
        'country'   => ['type' => 'multiselect', 'method' => 'in'],
        'value_usd' => [
            'type' => 'range',
            'method' => 'between',
            'inputs' => ['from' => 'value_usd_from', 'to' => 'value_usd_to'],
        ],
        'deadline'  => [
            'type' => 'date_range',
            'method' => 'betweenDates',
            'inputs' => ['from' => 'deadline_from', 'to' => 'deadline_to'],
        ],
    ];

    protected $filterOptions = [
        'status'  => ['pending', 'approved', 'rejected', 'invoiced'],
        'country' => ['Egypt', 'UAE', 'USA', 'UK'],
    ];

    protected function denyUnlessAssignedActionType(?int $typeId)
    {
        if (!$typeId) {
            return null;
        }
        if (auth()->user() && auth()->user()->canUseActionType($typeId)) {
            return null;
        }
        return back()->with('error', 'You are not assigned this transaction type.');
    }

    /**
     * GCC prerequisite chain for Trademarks transactions:
     * Publication depends on Filing, Final Registration depends on Publication.
     *
     * We try to resolve action-type IDs by name for Trademarks department (commonly id=2),
     * and fall back to legacy hardcoded IDs used in views.
     *
     * @return array{ids: array{filing:int, publication:int, final:int}, prereq: array<int,int>}
     */
    protected function getGccTrademarkRequirements(): array
    {
        // Legacy IDs currently used in related-transactions UI
        $fallback = [
            'filing'      => 10,
            'publication' => 12,
            'final'       => 13,
        ];

        // Best-effort resolve by name within Trademarks department.
        // If your trademarks department id differs, fallback will still keep behavior stable.
        $deptId = 2;
        $byName = ActionsTypeTransaction::query()
            ->where('department_id', $deptId)
            ->whereIn('name', ['Filing', 'Publication', 'Final Registration'])
            ->pluck('id', 'name')
            ->all();

        $ids = [
            'filing'      => (int) ($byName['Filing'] ?? $fallback['filing']),
            'publication' => (int) ($byName['Publication'] ?? $fallback['publication']),
            'final'       => (int) ($byName['Final Registration'] ?? $fallback['final']),
        ];

        return [
            'ids' => $ids,
            'prereq' => [
                $ids['publication'] => $ids['filing'],
                $ids['final']       => $ids['publication'],
            ],
        ];
    }

    /**
     * Enforce GCC prerequisite chain when creating Trademarks transactions.
     *
     * @param int $relatedId trade_mark_tickets.id
     * @param int $requestedTypeId actions_type_transactions.id
     * @param int|null $officeActionTypeId actions_type_transactions.id for Office Action (excluded from checks)
     * @return string|null error message if blocked
     */
    protected function validateGccTrademarkPrerequisites(int $relatedId, int $requestedTypeId, ?int $officeActionTypeId): ?string
    {
        $req = $this->getGccTrademarkRequirements();
        $prereqMap = $req['prereq'];
        $ids = $req['ids'];

        if (!isset($prereqMap[$requestedTypeId])) {
            return null; // no prerequisite for this type
        }

        $missingTypeId = (int) $prereqMap[$requestedTypeId];

        $q = AccTransaction::query()
            ->where('related_table', 'trade_mark_tickets')
            ->where('related_id', $relatedId)
            ->where('type_transactions_id', $missingTypeId);

        if ($officeActionTypeId) {
            $q->where('type_transactions_id', '!=', $officeActionTypeId);
        }

        $exists = $q->exists();
        if ($exists) {
            return null;
        }

        $name = match ($requestedTypeId) {
            $ids['publication'] => 'Publication',
            $ids['final']       => 'Final Registration',
            default             => 'This transaction',
        };

        $requiredName = match ($missingTypeId) {
            $ids['filing']      => 'Filing',
            $ids['publication'] => 'Publication',
            default             => 'the required previous transaction',
        };

        return $name . " requires {$requiredName} to be created first for GCC trademarks.";
    }

    /**
     * Build approval workflow steps from role_ranks, grouping by rank (step).
     * Multiple roles per rank = "Step N: Role X or Role Y". Step is done when any role in that step has status T.
     *
     * @param array $rolesData [['role_id' => int, 'rank' => int?, 'status' => 'T'|'F'?], ...]
     * @param array $roleNamesMap [role_id => name]
     * @return array ['steps' => [['name' => string, 'status' => 'T'|'F', 'flavor' => string], ...], 'current_step_index' => int|null, 'current_step_role_ids' => [int, ...]]
     */
    protected function buildApprovalStepsFromRoleRanks(array $rolesData, array $roleNamesMap)
    {
        if (empty($rolesData)) {
            return ['steps' => [], 'current_step_index' => null, 'current_step_role_ids' => []];
        }

        // Group by rank (default rank = 1-based index for backward compatibility)
        $byRank = [];
        foreach ($rolesData as $index => $r) {
            if (!isset($r['role_id'])) {
                continue;
            }
            $rank = isset($r['rank']) ? (int) $r['rank'] : ($index + 1);
            if (!isset($byRank[$rank])) {
                $byRank[$rank] = [];
            }
            $byRank[$rank][] = $r;
        }
        ksort($byRank, SORT_NUMERIC);

        $steps = [];
        $currentStepIndex = null;
        $currentStepRoleIds = [];

        foreach ($byRank as $rank => $entries) {
            $names = [];
            $stepStatus = 'F';
            $roleIds = [];
            foreach ($entries as $e) {
                $rid = (int) ($e['role_id'] ?? 0);
                $roleIds[] = $rid;
                $names[] = $roleNamesMap[$rid] ?? ('Role #' . $rid);
                if (($e['status'] ?? 'F') === 'T') {
                    $stepStatus = 'T';
                }
            }
            $stepName = implode(' or ', $names);
            $steps[] = [
                'name'   => $stepName,
                'status' => $stepStatus,
                'flavor' => $stepStatus === 'T' ? 'Done' : 'Not Approved Yet',
            ];
            if ($currentStepIndex === null && $stepStatus !== 'T') {
                $currentStepIndex = count($steps) - 1;
                $currentStepRoleIds = $roleIds;
            }
        }

        return [
            'steps'                 => $steps,
            'current_step_index'     => $currentStepIndex,
            'current_step_role_ids'  => $currentStepRoleIds,
        ];
    }

    /**
     * Check if role_ranks is fully approved: each step (rank) has at least one entry with status T.
     * When no ranks present (old data), requires all entries to have status T.
     *
     * @param array $roleRanks
     * @return bool
     */
    protected function isRoleRanksFullyApproved(array $roleRanks)
    {
        if (empty($roleRanks)) {
            return false;
        }
        $hasRank = false;
        foreach ($roleRanks as $r) {
            if (isset($r['rank'])) {
                $hasRank = true;
                break;
            }
        }
        if (!$hasRank) {
            foreach ($roleRanks as $r) {
                if (($r['status'] ?? 'F') !== 'T') return false;
            }
            return true;
        }
        $byRank = [];
        foreach ($roleRanks as $r) {
            if (!isset($r['role_id'])) continue;
            $rank = (int) ($r['rank'] ?? 1);
            if (!isset($byRank[$rank])) $byRank[$rank] = false;
            if (($r['status'] ?? 'F') === 'T') $byRank[$rank] = true;
        }
        foreach ($byRank as $done) {
            if (!$done) return false;
        }
        return true;
    }

    /**
     * Get the rank (step number) of the first step that is not yet approved.
     * Returns null if any entry has no 'rank' (backward compat: use single-entry approval).
     *
     * @param array $roles
     * @return int|null
     */
    protected function getCurrentStepRank(array $roles)
    {
        foreach ($roles as $r) {
            if (!isset($r['rank'])) return null; // old data: no rank, use per-entry approval
        }
        $byRank = [];
        foreach ($roles as $r) {
            if (!isset($r['role_id'])) continue;
            $rank = (int) $r['rank'];
            if (!isset($byRank[$rank])) $byRank[$rank] = false;
            if (($r['status'] ?? 'F') === 'T') $byRank[$rank] = true;
        }
        ksort($byRank, SORT_NUMERIC);
        foreach ($byRank as $rank => $done) {
            if (!$done) return $rank;
        }
        return null;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request, $related, $id)
    {
        $user = auth()->user();
        $roleId = $user->role_id;

        // Step 1: Base query with filters
        $query = AccTransaction::where('related_table', $related);
        $query->where('related_id', $id);

        // For accounting team (department_id == 9), only show fully approved transactions
        if (auth()->check() && auth()->user()->department_id == 9) {
            $query->fullyApproved();
        }

        // Step 2: Fetch all records (temporarily skip role filtering)
        $allRecords = $query->get();

        // For testing, use all records without filtering
        $filtered = $allRecords; // Comment this line and uncomment below when ready to test filtering

        /*
         // Original filtering logic - uncomment when ready to test
           $filtered = $allRecords->filter(function ($item) use ($roleId) {
        $roles = is_array($item->role_ranks) ? $item->role_ranks : json_decode($item->role_ranks, true);
        if (!is_array($roles)) return false;
        
        $authIndex = null;
        foreach ($roles as $index => $r) {
            if (($r['role_id'] ?? null) == $roleId) {
                $authIndex = $index;
                break;
            }
        }
        if ($authIndex === null) return false;
        
        for ($i = 0; $i < $authIndex; $i++) {
            if (($roles[$i]['status'] ?? null) !== 'T') return false;
        }
        return true;
      })->values();
     */

        // Step 3: Paginate filtered results manually
        $page = $request->input('page', 1);
        $perPage = 4;
        $total = $filtered->count();

        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtered->forPage($page, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => url()->current(), 'query' => $request->query()]
        );

        // Step 4: Transform for display
        $roleNames = DB::table('roles')->pluck('name', 'id');
        $paginated->getCollection()->transform(function ($item) use ($roleId, $roleNames) {
            // Load related data based on table type
            $relatedData = DB::table($item->related_table)->where('id', $item->related_id)->first();

            if ($relatedData) {
                // Handle different table types
                if ($item->related_table === 'trade_mark_tickets') {
                    // Load trademark-specific data
                    if (isset($relatedData->procedure_id)) {
                        $procedure = DB::table('procedures')->where('id', $relatedData->procedure_id)->first();
                        $item->procedure_name = $procedure->procedure_name ?? 'N/A';
                    } else {
                        $item->procedure_name = 'N/A';
                    }

                    if (isset($relatedData->applicant_id)) {
                        $applicant = DB::table('applicants')->where('id', $relatedData->applicant_id)->first();
                        $item->applicant_name = $applicant->name ?? 'N/A';
                    } else {
                        $item->applicant_name = 'N/A';
                    }

                    if (isset($relatedData->associate_id)) {
                        $associate = DB::table('associates')->where('id', $relatedData->associate_id)->first();
                        $item->associate_name = $associate->associate_name ?? 'N/A';
                    } else {
                        $item->associate_name = 'N/A';
                    }

                    // Set trademark data
                    $item->reference = $relatedData->aiptref ?? 'N/A';
                    $item->trademark_name = $relatedData->trademark_name ?? 'N/A';
                    $item->logo_path = $relatedData->img_paths ?? '';

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('countries')->where('id', $relatedData->country_id)->first();
                        $item->country = $country->country_name ?? 'N/A';
                    } else {
                        $item->country = 'N/A';
                    }
                } elseif ($item->related_table === 'li_cases') {
                    // Load litigation case-specific data
                    if (isset($relatedData->procedure_id)) {
                        $procedure = DB::table('li_procedures')->where('id', $relatedData->procedure_id)->first();
                        $item->procedure_name = $procedure->procedure_name ?? 'N/A';
                    } else {
                        $item->procedure_name = 'N/A';
                    }

                    if (isset($relatedData->client_id)) {
                        $client = DB::table('li_clients')->where('id', $relatedData->client_id)->first();
                        $item->applicant_name = $client->client_name ?? 'N/A';
                    } else {
                        $item->applicant_name = 'N/A';
                    }

                    if (isset($relatedData->associate_id)) {
                        $associate = DB::table('li_associates')->where('id', $relatedData->associate_id)->first();
                        $item->associate_name = $associate->associate_name ?? 'N/A';
                    } else {
                        $item->associate_name = 'N/A';
                    }

                    // Set litigation case data
                    $item->reference = $relatedData->aiptref ?? 'N/A';
                    $item->trademark_name = $relatedData->title ?? 'N/A'; // Use case title instead of trademark name
                    $item->logo_path = $relatedData->img_path ?? '';

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('li_countries')->where('id', $relatedData->country_id)->first();
                        $item->country = $country->name ?? 'N/A';
                    } else {
                        $item->country = 'N/A';
                    }
                } elseif ($item->related_table === 'pt_patent_tkts') {
                    // Load patent-specific data
                    if (isset($relatedData->procedure_id)) {
                        $procedure = DB::table('pt_procedures')->where('id', $relatedData->procedure_id)->first();
                        $item->procedure_name = $procedure->procedure_name ?? 'N/A';
                    } else {
                        $item->procedure_name = 'N/A';
                    }

                    if (isset($relatedData->client_id)) {
                        $client = DB::table('clients')->where('id', $relatedData->client_id)->first();
                        $item->applicant_name = $client->client_name ?? 'N/A';
                    } else {
                        $item->applicant_name = 'N/A';
                    }

                    if (isset($relatedData->associate_id)) {
                        $associate = DB::table('associates')->where('id', $relatedData->associate_id)->first();
                        $item->associate_name = $associate->associate_name ?? 'N/A';
                    } else {
                        $item->associate_name = 'N/A';
                    }

                    // Set patent data
                    $item->reference = $relatedData->aipt_ref ?? 'N/A';
                    $item->trademark_name = $relatedData->patent_name ?? 'N/A';
                    $item->logo_path = $relatedData->img_path ?? '';

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('countries')->where('id', $relatedData->country_id)->first();
                        $item->country = $country->country_name ?? 'N/A';
                    } else {
                        $item->country = 'N/A';
                    }
                } else {
                    // Default fallback for unknown table types
                    $item->reference = 'N/A';
                    $item->procedure_name = 'N/A';
                    $item->applicant_name = 'N/A';
                    $item->associate_name = 'N/A';
                    $item->trademark_name = 'N/A';
                    $item->logo_path = '';
                    $item->country = 'N/A';
                }
            } else {
                // Set defaults if no related data found
                $item->reference = 'N/A';
                $item->procedure_name = 'N/A';
                $item->applicant_name = 'N/A';
                $item->associate_name = 'N/A';
                $item->trademark_name = 'N/A';
                $item->logo_path = '';
                $item->country = 'N/A';
            }

            // Load transaction type
            $typeTransactions = DB::table('actions_type_transactions')->where('id', $item->type_transactions_id)->first();
            $item->transaction_type_name = $typeTransactions->name ?? 'N/A';
            $item->transaction_type_id = $item->type_transactions_id; // Add this for the GCC check

            // Handle existing transformation logic
            if ($item->type && $item->id_type) {
                $related = DB::table($item->type)->where('id', $item->id_type)->first();
                $item->related_name = $related ? (array_values((array)$related)[1] ?? null) : null;
            }

            $roles = is_array($item->role_ranks) ? $item->role_ranks : json_decode($item->role_ranks, true);
            $roles = $roles ?? [];
            $roleNamesMap = $roleNames->toArray();
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesMap);
            $item->approval_sequence = $built['steps'];
            $item->approval_index = $built['current_step_index'];

            return $item;
        });

        // Step 5: Return view with paginated data
        return view('acc_transactions.related-transactions', [
            'transactions' => $paginated,
            'related' => $related,
            'id' => $id
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create($id,  Request $request)
    {
        \Log::info('AccTransactionController create method called', [
            'id' => $id,
            'target' => $request->get('target'),
            'type' => $request->get('type'),
            'referer' => $request->header('referer'),
            'all_params' => $request->all()
        ]);

        if ($request->filled('type')) {
            $denied = $this->denyUnlessAssignedActionType((int) $request->type);
            if ($denied) {
                return $denied;
            }
        }

        // Check for litigation cases first (more specific)
        if (
            str_contains($request->header('referer'), 'litigation/cases/edit') ||
            str_contains($request->header('referer'), 'litigation/cases/edit/') ||
            $request->get('from_litigation') == 'true'
        ) {
            \Log::info('Litigation case transaction creation', [
                'case_id' => $id,
                'target' => $request->target,
                'type' => $request->type,
                'referer' => $request->header('referer'),
                'from_litigation_param' => $request->get('from_litigation')
            ]);

            $check_trademark = LiCases::leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
                ->leftJoin('li_procedures', 'li_procedures.id', '=', 'li_cases.procedure_id')
                ->select('li_cases.*', 'li_countries.name', 'li_countries.code', 'li_procedures.procedure_name') // or whatever fields you need
                ->where('li_cases.id', $id)
                ->get();

            \Log::info('Case query result', [
                'case_id' => $id,
                'found' => !$check_trademark->isEmpty(),
                'count' => $check_trademark->count()
            ]);

            // Check if case exists
            if ($check_trademark->isEmpty()) {
                \Log::error('Case not found', ['case_id' => $id]);
                return back()->with('error', 'Litigation case not found.');
            }
            // dd($check_trademark);


            $ActionsTypeTransaction = ActionsTypeTransaction::where('id', $request->type)
                ->first();

            // Check if action type exists
            if (!$ActionsTypeTransaction) {
                \Log::error('Action type not found', ['type_id' => $request->type]);
                return back()->with('error', 'Action type not found.');
            }

            $id_type = null;
            if ($request->target == 'clients') {
                $id_type =  $check_trademark[0]->client_id;
            } else {
                $id_type =  $check_trademark[0]->associate_id;
            }

            \Log::info('Client/Associate ID check', [
                'target' => $request->target,
                'id_type' => $id_type,
                'client_id' => $check_trademark[0]->client_id ?? 'null',
                'associate_id' => $check_trademark[0]->associate_id ?? 'null'
            ]);

            // Check if client/associate ID exists
            if (!$id_type) {
                \Log::error('No client/associate associated with case', [
                    'case_id' => $id,
                    'target' => $request->target
                ]);

                $availableTargets = [];
                if ($check_trademark[0]->client_id) {
                    $availableTargets[] = 'clients';
                }
                if ($check_trademark[0]->associate_id) {
                    $availableTargets[] = 'associates';
                }

                $message = 'No ' . $request->target . ' associated with this case.';
                if (!empty($availableTargets)) {
                    $message .= ' Available options: ' . implode(', ', $availableTargets);
                }

                return back()->with('error', $message);
            }

            $id_typeValue = DB::table($request->target)->where('id', $id_type)->first();
            //  dd($id_typeValue);

            //   $related = DB::table($transaction->type)->where('id', $transaction->id_type)->first();
            //dd( $related);
            if ($id_typeValue) {
                $values = array_values((array) $id_typeValue); // Cast stdClass to array
                $secondColumn = $values[1] ?? null; // Get second column (by order)
                $firstColumn = $values[0] ?? null; // Get second column (by order)
                //  dd($secondColumn);
                $id_type = $secondColumn;
            } else {
                $id_type = null;
            }

            //     dd($id_type);
            $dep = Department::where('id', 8)->get(['department_name']);
            $related_table = 'li_cases';

            // dd(1);

            return view(
                'acc_transactions.createLi',
                [
                    'id' => $id,
                    'code' => $check_trademark[0]->code,
                    'country_name' => $check_trademark[0]->name,
                    'ActionsTypeTransaction' => $ActionsTypeTransaction,
                    'Type' => $request->target,
                    'deadline_dates_messages' => null,
                    'id_type' => $id_type ?? 'No Value',
                    'procedure_name' => $check_trademark[0]->procedure_name,
                    'related_table' => 'li_cases',
                    'aiptref' => $check_trademark[0]->aiptref,
                    'clientref' => $check_trademark[0]->clientref,
                    'department' => $dep,
                    'firstColumn' => $firstColumn ?? 'No Value'
                ]
            );
        }
        //TM Logic - Check if this is a trademark transaction (more specific)
        else if (str_contains($request->header('referer'), 'trademarkstkts/show')) {

            $check_trademark = TradeMarkTicket::leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                ->select('trade_mark_tickets.*', 'countries.country_name', 'countries.code', 'procedures.procedure_name') // or whatever fields you need
                ->where('trade_mark_tickets.id', $id)
                ->get();

            // Check if trademark exists
            if ($check_trademark->isEmpty()) {
                return back()->with('error', 'Trademark not found.');
            }

            // Check if this is an office action transaction (bypasses limits)
            $isOfficeAction = $request->get('is_office_action') == 'true' || $request->get('is_office_action') === true;

            // If office action, automatically find the "Office Action" transaction type
            if ($isOfficeAction) {
                $ActionsTypeTransaction = ActionsTypeTransaction::where('name', 'Office Action')
                    ->where('department_id', 2)
                    ->first();

                if (!$ActionsTypeTransaction) {
                    // Try to auto-create it using a template from another transaction type
                    $templateTransaction = ActionsTypeTransaction::where('department_id', 2)
                        ->first();

                    if ($templateTransaction) {
                        // Create Office Action using template's role_ranks
                        $ActionsTypeTransaction = ActionsTypeTransaction::create([
                            'name' => 'Office Action',
                            'department_id' => 2,
                            'role_ranks' => $templateTransaction->role_ranks,
                            'has_bills' => 0,
                            'draft' => null,
                        ]);

                        \Log::info('Office Action transaction type auto-created', [
                            'department_id' => 2,
                            'template_id' => $templateTransaction->id
                        ]);
                    } else {
                        // No template found, create with default role_ranks
                        $ActionsTypeTransaction = ActionsTypeTransaction::create([
                            'name' => 'Office Action',
                            'department_id' => 2,
                            'role_ranks' => [
                                ['role_id' => 2, 'rank' => 1],
                                ['role_id' => 4, 'rank' => 2],
                                ['role_id' => 5, 'rank' => 3],
                            ],
                            'has_bills' => 0,
                            'draft' => null,
                        ]);

                        \Log::info('Office Action transaction type auto-created with default role_ranks', [
                            'department_id' => 2
                        ]);
                    }
                }

                $denied = $this->denyUnlessAssignedActionType((int) $ActionsTypeTransaction->id);
                if ($denied) {
                    return $denied;
                }
            }

            // Only apply transaction limits if NOT an office action
            if (!$isOfficeAction) {
                // Get Office Action transaction type ID to exclude from count
                $officeActionType = ActionsTypeTransaction::where('name', 'Office Action')
                    ->where('department_id', 2)
                    ->first();
                $officeActionTypeId = $officeActionType ? $officeActionType->id : null;

                // Check if this is a GCC country (Saudi Arabia, Bahrain, United Arab Emirates)
                $isGCCCountry = false;
                if (isset($check_trademark[0]->country_name)) {
                    $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
                    $isGCCCountry = in_array($check_trademark[0]->country_name, $gccCountries);
                }

                if ($isGCCCountry) {
                    // Enforce prerequisites: Publication requires Filing, Final Registration requires Publication.
                    $requestedTypeId = (int) ($request->type ?? 0);
                    if ($requestedTypeId) {
                        $prereqError = $this->validateGccTrademarkPrerequisites($id, $requestedTypeId, $officeActionTypeId);
                        if ($prereqError) {
                            return back()->with('error', $prereqError);
                        }
                    }

                    // For GCC countries, check if we already have 3 transactions (max allowed)
                    // Exclude office action transactions from the count
                    $query = AccTransaction::where('related_table', 'trade_mark_tickets')
                        ->where('related_id', $id);

                    if ($officeActionTypeId) {
                        $query->where('type_transactions_id', '!=', $officeActionTypeId);
                    }

                    $existingTransactionsCount = $query->count();

                    if ($existingTransactionsCount >= 3) {
                        return back()->with('error', 'Maximum of 3 transactions allowed for ' . $check_trademark[0]->country_name . '. You cannot create more transactions.');
                    }
                } else {
                    // For non-GCC countries, allow one transaction per type (different types allowed)
                    $typeId = $request->type ?? null;
                    if ($typeId) {
                        $existingTransaction = AccTransaction::where('related_table', 'trade_mark_tickets')
                            ->where('related_id', $id)
                            ->where('type_transactions_id', $typeId)
                            ->first();

                        if ($existingTransaction) {
                            return back()->with('error', 'A transaction of this type already exists for this trademark. Choose a different transaction type to add another.');
                        }
                    }
                }
            }

            $hasExistingTransaction = false;
            // dd($check_trademark);
            $deadline_dates_messages = DeadlineDatesMessages::where('related_TKT', $id)
                ->where('methode_id', $check_trademark[0]->methode_id)
                ->get();

            // Only look up transaction type if not already set (for office action)
            if (!isset($ActionsTypeTransaction)) {
                // For non-office-action transactions, type parameter is required
                if (!$request->has('type') || empty($request->type)) {
                    \Log::error('Transaction type parameter missing', [
                        'trademark_id' => $id,
                        'is_office_action' => $isOfficeAction
                    ]);
                    return back()->with('error', 'Transaction type is required.');
                }

                $ActionsTypeTransaction = ActionsTypeTransaction::where('id', $request->type)
                    ->first();

                // Check if action type exists
                if (!$ActionsTypeTransaction) {
                    \Log::error('Action type not found', ['type_id' => $request->type]);
                    return back()->with('error', 'Action type not found.');
                }
            }
            $id_type = null;
            if ($request->target == 'clients') {
                $id_type =  $check_trademark[0]->client_id;
            } else {
                $id_type =  $check_trademark[0]->associate_id;
            }

            $id_typeValue = DB::table($request->target)->where('id', $id_type)->first();
            //  dd($id_typeValue);

            //   $related = DB::table($transaction->type)->where('id', $transaction->id_type)->first();
            //dd( $related);
            if ($id_typeValue) {
                $values = array_values((array) $id_typeValue); // Cast stdClass to array
                $secondColumn = $values[1] ?? null; // Get second column (by order)
                $firstColumn = $values[0] ?? null; // Get second column (by order)
                //  dd($secondColumn);
                $id_type = $secondColumn;
            } else {
                $id_type = null;
            }

            //     dd($id_type);
            $dep = Department::where('id', 2)->get(['department_name']);
            $related_table = 'trade_mark_tickets';

            // dd(1);
            return view(
                'acc_transactions.createTm',
                [
                    'id' => $id,
                    'code' => $check_trademark[0]->code,
                    'country_name' => $check_trademark[0]->country_name,
                    'ActionsTypeTransaction' => $ActionsTypeTransaction,
                    'Type' => $request->target,
                    'deadline_dates_messages' => isset($deadline_dates_messages[0]) ? $deadline_dates_messages[0]->date : null,
                    'id_type' => $id_type,
                    'procedure_name' => $check_trademark[0]->procedure_name,
                    'related_table' => 'trade_mark_tickets',
                    'aiptref' => $check_trademark[0]->aiptref,
                    'clientref' => $check_trademark[0]->clientref,
                    'department' => $dep,
                    'firstColumn' => $firstColumn,
                    'hasExistingTransaction' => $hasExistingTransaction,
                    'is_office_action' => $isOfficeAction
                ]
            );
        }
        // Patent Applications Logic
        else if (str_contains($request->header('referer'), 'patents/applications/edit')) {
            $check_patent = DB::table('pt_patent_tkts')
                ->leftJoin('countries', 'countries.id', '=', 'pt_patent_tkts.country_id')
                ->leftJoin('pt_procedures', 'pt_procedures.id', '=', 'pt_patent_tkts.procedure_id')
                ->select('pt_patent_tkts.*', 'countries.country_name', 'countries.code', 'pt_procedures.procedure_name')
                ->where('pt_patent_tkts.id', $id)
                ->get();

            // Check if patent exists
            if ($check_patent->isEmpty()) {
                return back()->with('error', 'Patent not found.');
            }

            $ActionsTypeTransaction = ActionsTypeTransaction::where('id', $request->type)
                ->first();

            $id_type = null;
            if ($request->target == 'clients') {
                $id_type = $check_patent[0]->client_id;
            } else {
                $id_type = $check_patent[0]->associate_id;
            }

            $id_typeValue = DB::table($request->target)->where('id', $id_type)->first();

            if ($id_typeValue) {
                $values = array_values((array) $id_typeValue); // Cast stdClass to array
                $secondColumn = $values[1] ?? null; // Get second column (by order)
                $firstColumn = $values[0] ?? null; // Get first column (by order)
                $id_type = $secondColumn;
            } else {
                $id_type = null;
            }

            $dep = Department::where('id', 2)->get(['department_name']); // Department ID 2 for Patents
            $related_table = 'pt_patent_tkts';

            return view(
                'acc_transactions.create',
                [
                    'id' => $id,
                    'code' => $check_patent[0]->code ?? 'N/A',
                    'country_name' => $check_patent[0]->country_name ?? 'N/A',
                    'ActionsTypeTransaction' => $ActionsTypeTransaction,
                    'Type' => $request->target,
                    'deadline_dates_messages' => null,
                    'id_type' => $id_type ?? 'No Value',
                    'procedure_name' => $check_patent[0]->procedure_name ?? 'N/A',
                    'related_table' => 'pt_patent_tkts',
                    'aiptref' => $check_patent[0]->aipt_ref ?? 'N/A',
                    'clientref' => $check_patent[0]->client_ref ?? 'N/A',
                    'department' => $dep,
                    'firstColumn' => $firstColumn ?? 'No Value'
                ]
            );
        }
        // Check for patent module
        elseif ($request->get('from_patent') == 'true' || str_contains($request->header('referer'), 'patent/')) {
            \Log::info('Patent module transaction creation', [
                'id' => $id,
                'target' => $request->get('target'),
                'type' => $request->get('type'),
                'referer' => $request->header('referer'),
                'from_patent' => $request->get('from_patent')
            ]);

            // Add patent-specific logic here if needed
            // For now, continue with the existing flow
        }
        // Check for trademark module
        elseif ($request->get('from_trademark') == 'true' || str_contains($request->header('referer'), 'trademark/')) {
            \Log::info('Trademark module transaction creation', [
                'id' => $id,
                'target' => $request->get('target'),
                'type' => $request->get('type'),
                'referer' => $request->header('referer'),
                'from_trademark' => $request->get('from_trademark')
            ]);

            // Fetch trademark data
            $check_trademark = TradeMarkTicket::leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                ->select('trade_mark_tickets.*', 'countries.country_name', 'countries.code', 'procedures.procedure_name')
                ->where('trade_mark_tickets.id', $id)
                ->get();

            \Log::info('Trademark query result', [
                'trademark_id' => $id,
                'found' => !$check_trademark->isEmpty(),
                'count' => $check_trademark->count()
            ]);

            // Check if trademark exists
            if ($check_trademark->isEmpty()) {
                \Log::error('Trademark not found', ['id' => $id]);
                return back()->with('error', 'Trademark not found.');
            }

            $ActionsTypeTransaction = ActionsTypeTransaction::where('id', $request->type)->first();

            if (!$ActionsTypeTransaction) {
                \Log::error('Transaction type not found', ['type' => $request->type]);
                return back()->with('error', 'Transaction type not found.');
            }

            // Get deadline if available
            $deadline_dates_messages = DB::table('deadline_dates_messages')
                ->where('related_TKT', $id)
                ->where('methode_id', $check_trademark[0]->methode_id)
                ->orderBy('date', 'asc')
                ->limit(1)
                ->get();

            // Check if this is a GCC country (Saudi Arabia, Bahrain, United Arab Emirates)
            $isGCCCountry = false;
            if (isset($check_trademark[0]->country_name)) {
                $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
                $isGCCCountry = in_array($check_trademark[0]->country_name, $gccCountries);
            }

            // Get Office Action transaction type ID to exclude from count
            $officeActionType = ActionsTypeTransaction::where('name', 'Office Action')
                ->where('department_id', 2)
                ->first();
            $officeActionTypeId = $officeActionType ? $officeActionType->id : null;

            // Check for existing transactions (excluding office actions)
            if ($isGCCCountry) {
                // For GCC countries, check if we already have 3 transactions (max allowed)
                $query = AccTransaction::where('related_table', 'trade_mark_tickets')
                    ->where('related_id', $id);

                if ($officeActionTypeId) {
                    $query->where('type_transactions_id', '!=', $officeActionTypeId);
                }

                $existingTransactionsCount = $query->count();

                if ($existingTransactionsCount >= 3) {
                    return back()->with('error', 'Maximum of 3 transactions allowed for ' . $check_trademark[0]->country_name . '. You cannot create more transactions.');
                }
            } else {
                // For non-GCC countries, allow one transaction per type (different types allowed)
                $typeId = $request->type ?? null;
                if ($typeId) {
                    $existingTransaction = AccTransaction::where('related_table', 'trade_mark_tickets')
                        ->where('related_id', $id)
                        ->where('type_transactions_id', $typeId)
                        ->first();

                    if ($existingTransaction) {
                        return back()->with('error', 'A transaction of this type already exists for this trademark. Choose a different transaction type to add another.');
                    }
                }
            }

            $hasExistingTransaction = false;

            // Get target type information
            $id_type = null;
            $firstColumn = null;

            if ($request->target == 'clients') {
                $id_type = $check_trademark[0]->client_id;
            } else if ($request->target == 'associates') {
                $id_type = $check_trademark[0]->associate_id;
            }

            $id_typeValue = DB::table($request->target)->where('id', $id_type)->first();

            if ($id_typeValue) {
                $values = array_values((array) $id_typeValue);
                $secondColumn = $values[1] ?? null;
                $firstColumn = $values[0] ?? null;
                $id_type = $secondColumn;
            } else {
                $id_type = null;
            }

            $dep = Department::where('id', 2)->get(['department_name']);
            $related_table = 'trade_mark_tickets';

            return view('acc_transactions.createTm', [
                'id' => $id,
                'code' => $check_trademark[0]->code,
                'country_name' => $check_trademark[0]->country_name,
                'ActionsTypeTransaction' => $ActionsTypeTransaction,
                'Type' => $request->target,
                'deadline_dates_messages' => isset($deadline_dates_messages[0]) ? $deadline_dates_messages[0]->date : null,
                'id_type' => $id_type,
                'procedure_name' => $check_trademark[0]->procedure_name,
                'related_table' => 'trade_mark_tickets',
                'aiptref' => $check_trademark[0]->aiptref,
                'clientref' => $check_trademark[0]->clientref,
                'department' => $dep,
                'firstColumn' => $firstColumn,
                'hasExistingTransaction' => $hasExistingTransaction
            ]);
        } else {
            // Fallback case - log and return error
            \Log::error('No matching transaction type found', [
                'id' => $id,
                'target' => $request->get('target'),
                'type' => $request->get('type'),
                'referer' => $request->header('referer'),
                'from_litigation' => $request->get('from_litigation'),
                'from_patent' => $request->get('from_patent'),
                'from_trademark' => $request->get('from_trademark')
            ]);

            return back()->with('error', 'Unable to determine transaction type. Please try again or contact support.');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request, $id, $firstColumn)
    {
        $denied = $this->denyUnlessAssignedActionType((int) $id);
        if ($denied) {
            return $denied;
        }

        if ($request->department == 'Trademarks') {

            // Get trademark country information
            $trademark = TradeMarkTicket::leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->where('trade_mark_tickets.id', $request->related_id)
                ->select('trade_mark_tickets.*', 'countries.country_name')
                ->first();

            // Check if this is a GCC country
            $isGCCCountry = false;
            if ($trademark && isset($trademark->country_name)) {
                $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
                $isGCCCountry = in_array($trademark->country_name, $gccCountries);
            }

            // Get Office Action transaction type ID to exclude from count
            $officeActionType = ActionsTypeTransaction::where('name', 'Office Action')
                ->where('department_id', 2)
                ->first();
            $officeActionTypeId = $officeActionType ? $officeActionType->id : null;

            // Check if this is an office action transaction
            // $id is the transaction type ID from the route parameter
            $isOfficeAction = $request->get('is_office_action') == 'true' ||
                ($officeActionTypeId && $id == $officeActionTypeId);

            // Only apply transaction limits if NOT an office action
            if (!$isOfficeAction) {
                if ($isGCCCountry) {
                    // Enforce prerequisites: Publication requires Filing, Final Registration requires Publication.
                    $requestedTypeId = (int) $id; // route param is actions_type_transactions.id
                    $prereqError = $this->validateGccTrademarkPrerequisites((int) $request->related_id, $requestedTypeId, $officeActionTypeId);
                    if ($prereqError) {
                        return back()->with('error', $prereqError);
                    }

                    // For GCC countries, check if we already have 3 transactions (max allowed)
                    // Exclude office action transactions from the count
                    $query = AccTransaction::where('related_table', 'trade_mark_tickets')
                        ->where('related_id', $request->related_id);

                    if ($officeActionTypeId) {
                        $query->where('type_transactions_id', '!=', $officeActionTypeId);
                    }

                    $existingTransactionsCount = $query->count();

                    if ($existingTransactionsCount >= 3) {
                        return back()->with('error', 'Maximum of 3 transactions allowed for ' . $trademark->country_name . '. You cannot create more transactions.');
                    }
                } else {
                    // For non-GCC countries, allow one transaction per type (different types allowed)
                    // $id here is the type_transactions_id from the route
                    $existingTransaction = AccTransaction::where('related_table', 'trade_mark_tickets')
                        ->where('related_id', $request->related_id)
                        ->where('type_transactions_id', $id)
                        ->first();

                    if ($existingTransaction) {
                        return back()->with('error', 'A transaction of this type already exists for this trademark. Choose a different transaction type to add another.');
                    }
                }
            }

            // GCC countries validation (using the already determined $isGCCCountry)

            if (!$isGCCCountry) {
                // For non-GCC countries, validate that all invoice values are provided
                $requiredFields = ['value', 'value_usd', 'exchange_rate', 'currency_code'];
                $missingFields = [];

                foreach ($requiredFields as $field) {
                    if (empty($request->$field)) {
                        $missingFields[] = $field;
                    }
                }

                if (!empty($missingFields)) {
                    $missingFieldsStr = implode(', ', $missingFields);
                    return back()->with('error', "For countries outside Saudi Arabia, United Arab Emirates, and Bahrain, you must provide all invoice values. Missing: {$missingFieldsStr}");
                }
            }

            $ActionsTypeTransaction = ActionsTypeTransaction::where('id', $id)
                ->first();
            //  dd($ActionsTypeTransaction);
            //dd($ActionsTypeTransaction->role_ranks);
            $roleRanksArray = AccTransaction::normalizeRoleRanksFromDb($ActionsTypeTransaction->role_ranks);
            //dd($roleRanksArray);
            $updatedRoleRanks = array_map(function ($item) {
                $item['status'] = 'F';
                return $item;
            }, $roleRanksArray);

            $departmentName = Department::where('department_name', $request->department)->get(['id']);
            //dd($departmentName);
            $finalJson = json_encode(array_values($updatedRoleRanks));
            // dd($request);
            $id = AccTransaction::insertGetId([
                'aiptref'       => $request->aiptrefno, // <-- comma added here
                'clientref'  => $request->clientref,
                'status'        => 'created',
                'type_transactions_id' => $id,
                'role_ranks'    => $finalJson,
                'department_id' => $departmentName[0]->id,
                'country'       => $request->country,
                'deadline'      => $request->deadline,
                'bill_deadline' => $request->bill_deadline,
                'type'          => $request->type,
                'id_type'       => (int) $firstColumn,
                'procedure'     => $request->procedure,
                'transaction_date' => $request->filled('transaction_date') ? Carbon::parse($request->transaction_date) : null,
                'value'         => $request->value,
                'exchangeRate'  => $request->exchange_rate,
                'value_usd'     => $request->value_usd,
                'currency'      => $request->currency_code,
                'currency_code' => $request->currency_code,
                'description'   => $request->description,
                'related_table' => $request->related_table,
                'related_id'    => $request->related_id,
                'has_bills'     => 0,
                'created_by'    => auth()->user()->id,
                'created_at'    => Carbon::now(),
            ]);

            \Log::debug('Incoming aiptref:', ['value' => $request->aiptrefno]);

            $dep = Department::where('id', auth()->user()->department_id)->get(['department_name']);

            AccTransactionsComments::create([
                'comment'   => 'currency name is :' . $request->currency_code,
                'status' => 'public',
                'file_path'   => $request->reference_no,
                'added_by'   => auth()->user()->id,
                'related_TKT'   => $id,
                'created_at'     => Carbon::now(),
            ]);

            AccTransactionsComments::create([
                'comment'   => auth()->user()->name . ' from department ' . $dep[0]->department_name . ' assigned this request',
                'status' => 'public',
                'file_path'   => $request->reference_no,
                'added_by'   => auth()->user()->id,
                'related_TKT'   => $id,
                'created_at'     => Carbon::now(),
            ]);

            return redirect()->route('trademarkstkts.show', $request->related_id)->with('success', 'Transaction created successfully');
        } else  if ($request->department == 'Litigations') {

            // Get litigation case country information
            $litigationCase = LiCases::leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
                ->where('li_cases.id', $request->related_id)
                ->select('li_cases.*', 'li_countries.name as country_name')
                ->first();

            // Check if this is a GCC country
            $isGCCCountry = false;
            if ($litigationCase && isset($litigationCase->country_name)) {
                $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
                $isGCCCountry = in_array($litigationCase->country_name, $gccCountries);
            }

            if ($isGCCCountry) {
                // For GCC countries, check if we already have 3 transactions (max allowed)
                $existingTransactionsCount = AccTransaction::where('related_table', 'li_cases')
                    ->where('related_id', $request->related_id)
                    ->count();

                if ($existingTransactionsCount >= 5) {
                    return back()->with('error', 'Maximum of 5 transactions allowed for ' . $litigationCase->country_name . '. You cannot create more transactions.');
                }
            } else {
                // For non-GCC countries, allow one transaction per type (different types allowed)
                // $id here is the type_transactions_id from the route
                $existingTransaction = AccTransaction::where('related_table', 'li_cases')
                    ->where('related_id', $request->related_id)
                    ->where('type_transactions_id', $id)
                    ->first();

                if ($existingTransaction) {
                    return back()->with('error', 'A transaction of this type already exists for this litigation case. Choose a different transaction type to add another.');
                }
            }

            // GCC countries validation (using the already determined $isGCCCountry)

            if (!$isGCCCountry) {
                // For non-GCC countries, validate that all invoice values are provided
                $requiredFields = ['value', 'value_usd', 'exchange_rate', 'currency_code'];
                $missingFields = [];

                foreach ($requiredFields as $field) {
                    if (empty($request->$field)) {
                        $missingFields[] = $field;
                    }
                }

                if (!empty($missingFields)) {
                    $missingFieldsStr = implode(', ', $missingFields);
                    return back()->with('error', "For countries outside Saudi Arabia, United Arab Emirates, and Bahrain, you must provide all invoice values. Missing: {$missingFieldsStr}");
                }
            }

            $ActionsTypeTransaction = ActionsTypeTransaction::where('id', $id)
                ->first();
            //  dd($ActionsTypeTransaction);
            //dd($ActionsTypeTransaction->role_ranks);
            $roleRanksArray = AccTransaction::normalizeRoleRanksFromDb($ActionsTypeTransaction->role_ranks);
            //dd($roleRanksArray);
            $updatedRoleRanks = array_map(function ($item) {
                $item['status'] = 'F';
                return $item;
            }, $roleRanksArray);

            $departmentName = Department::where('department_name', $request->department)->get(['id']);
            //dd($departmentName);
            $finalJson = json_encode(array_values($updatedRoleRanks));
            // dd($request);
            $id = AccTransaction::insertGetId([
                'aiptref'       => $request->aiptrefno, // <-- comma added here
                'clientref'  => $request->clientref,
                'status'        => 'created',
                'type_transactions_id' => $id,
                'role_ranks'    => $finalJson,
                'department_id' => $departmentName[0]->id,
                'country'       => $request->country,
                'deadline'      => $request->deadline,
                'bill_deadline' => $request->bill_deadline,
                'type'          => 'li_' . $request->type,
                'id_type'       => (int) $firstColumn,
                'procedure'     => $request->procedure,
                'transaction_date' => $request->filled('transaction_date') ? Carbon::parse($request->transaction_date) : null,
                'value'         => $request->value,
                'exchangeRate'  => $request->exchange_rate,
                'value_usd'     => $request->value_usd,
                'currency'      => $request->currency_code,
                'currency_code' => $request->currency_code,
                'description'   => $request->description,
                'related_table' => $request->related_table,
                'related_id'    => $request->related_id,
                'has_bills'     => 0,
                'created_by'    => auth()->user()->id,
                'created_at'    => Carbon::now(),
            ]);

            \Log::debug('Incoming aiptref:', ['value' => $request->aiptrefno]);

            $dep = Department::where('id', auth()->user()->department_id)->get(['department_name']);

            AccTransactionsComments::create([
                'comment'   => 'currency name is :' . $request->currency_code,
                'status' => 'public',
                'file_path'   => $request->reference_no,
                'added_by'   => auth()->user()->id,
                'related_TKT'   => $id,
                'created_at'     => Carbon::now(),
            ]);

            AccTransactionsComments::create([
                'comment'   => auth()->user()->name . ' from department ' . $dep[0]->department_name . ' assigned this request',
                'status' => 'public',
                'file_path'   => $request->reference_no,
                'added_by'   => auth()->user()->id,
                'related_TKT'   => $id,
                'created_at'     => Carbon::now(),
            ]);

            return redirect()->route('litigation.cases.edit', $request->related_id)->with('success', 'Transaction created successfully');
        }
        // Patent Applications Logic
        else if ($request->department == 'Patents') {

            // Get patent country information
            $patent = PatentTicket::leftJoin('countries', 'countries.id', '=', 'pt_patent_tkts.country_id')
                ->where('pt_patent_tkts.id', $request->related_id)
                ->select('pt_patent_tkts.*', 'countries.country_name')
                ->first();

            // Check if this is a GCC country
            $isGCCCountry = false;
            if ($patent && isset($patent->country_name)) {
                $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
                $isGCCCountry = in_array($patent->country_name, $gccCountries);
            }

            if ($isGCCCountry) {
                // For GCC countries, check if we already have 3 transactions (max allowed)
                $existingTransactionsCount = AccTransaction::where('related_table', 'pt_patent_tkts')
                    ->where('related_id', $request->related_id)
                    ->count();

                if ($existingTransactionsCount >= 3) {
                    return back()->with('error', 'Maximum of 3 transactions allowed for ' . $patent->country_name . '. You cannot create more transactions.');
                }
            } else {
                // For non-GCC countries, allow one transaction per type (different types allowed)
                // $id here is the type_transactions_id from the route
                $existingTransaction = AccTransaction::where('related_table', 'pt_patent_tkts')
                    ->where('related_id', $request->related_id)
                    ->where('type_transactions_id', $id)
                    ->first();

                if ($existingTransaction) {
                    return back()->with('error', 'A transaction of this type already exists for this patent. Choose a different transaction type to add another.');
                }
            }

            // GCC countries validation (using the already determined $isGCCCountry)

            if (!$isGCCCountry) {
                // For non-GCC countries, validate that all invoice values are provided
                $requiredFields = ['value', 'value_usd', 'exchange_rate', 'currency_code'];
                $missingFields = [];

                foreach ($requiredFields as $field) {
                    if (empty($request->$field)) {
                        $missingFields[] = $field;
                    }
                }

                if (!empty($missingFields)) {
                    $missingFieldsStr = implode(', ', $missingFields);
                    return back()->with('error', "For countries outside Saudi Arabia, United Arab Emirates, and Bahrain, you must provide all invoice values. Missing: {$missingFieldsStr}");
                }
            }

            $ActionsTypeTransaction = ActionsTypeTransaction::where('id', $id)
                ->first();

            $roleRanksArray = AccTransaction::normalizeRoleRanksFromDb($ActionsTypeTransaction->role_ranks);
            $updatedRoleRanks = array_map(function ($item) {
                $item['status'] = 'F';
                return $item;
            }, $roleRanksArray);

            $departmentName = Department::where('department_name', $request->department)->get(['id']);
            $finalJson = json_encode(array_values($updatedRoleRanks));

            $transactionId = AccTransaction::insertGetId([
                'aiptref'       => $request->aiptrefno,
                'clientref'     => $request->clientref,
                'status'        => 'created',
                'type_transactions_id' => $id,
                'role_ranks'    => $finalJson,
                'department_id' => $departmentName[0]->id,
                'country'       => $request->country,
                'deadline'      => $request->deadline,
                'bill_deadline' => $request->bill_deadline,
                'type'          => 'pt_' . $request->type,
                'id_type'       => (int) $firstColumn,
                'procedure'     => $request->procedure,
                'transaction_date' => $request->filled('transaction_date') ? Carbon::parse($request->transaction_date) : null,
                'value'         => $request->value,
                'exchangeRate'  => $request->exchange_rate,
                'value_usd'     => $request->value_usd,
                'currency'      => $request->currency_code,
                'currency_code' => $request->currency_code,
                'description'   => $request->description,
                'related_table' => $request->related_table,
                'related_id'    => $request->related_id,
                'has_bills'     => 0,
                'created_by'    => auth()->user()->id,
                'created_at'    => Carbon::now(),
            ]);

            \Log::debug('Patent transaction created:', ['id' => $transactionId, 'aiptref' => $request->aiptrefno]);

            $dep = Department::where('id', auth()->user()->department_id)->get(['department_name']);

            AccTransactionsComments::create([
                'comment'   => 'currency name is :' . $request->currency_code,
                'status' => 'public',
                'file_path'   => $request->reference_no,
                'added_by'   => auth()->user()->id,
                'related_TKT'   => $transactionId,
                'created_at'     => Carbon::now(),
            ]);

            AccTransactionsComments::create([
                'comment'   => auth()->user()->name . ' from department ' . $dep[0]->department_name . ' assigned this request',
                'status' => 'public',
                'file_path'   => $request->reference_no,
                'added_by'   => auth()->user()->id,
                'related_TKT'   => $transactionId,
                'created_at'     => Carbon::now(),
            ]);

            return redirect()->route('patent.applications.edit', $request->related_id)->with('success', 'Patent transaction created successfully');
        }
    }


    public function MyTransactions()
    {
        return view('acc_transactions.my-transactions');
    }



    public function MyTransactionsAjax(Request $request)
    {
        $query = AccTransaction::where('created_by', auth()->id());

        if ($request->has('search') && $request->search) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('reference_no', 'like', "%$searchTerm%")
                    ->orWhere('country', 'like', "%$searchTerm%")
                    ->orWhere('type', 'like', "%$searchTerm%")
                    ->orWhere('aiptref', 'like', "%$searchTerm%");
            });
        }

        $transactions = $query->paginate(4); // 10 records per page


        // Attach related type names (for 'clients', for example)
        $transactions->transform(function ($item) {
            if ($item->type && $item->id_type) {
                $related = DB::table($item->type)->where('id', $item->id_type)->first();

                if ($related) {
                    $values = array_values((array) $related); // Cast stdClass to array
                    $secondColumn = $values[1] ?? null; // Get second column (by order)
                    //  dd($secondColumn);
                    $item->related_name = $secondColumn;
                } else {
                    $item->related_name = null;
                }
            }
            return $item;
        });

        return response()->json([
            'data' => $transactions->items(),
            'current_page' => $transactions->currentPage(),
            'last_page' => $transactions->lastPage()
        ]);
    }



    public function TransactionsAjax(Request $request)
    {
        $user   = auth()->user();
        $roleId = $user->role_id;

        // Base query with filters
        $query = AccTransaction::query();
        foreach (['reference_no', 'country', 'type', 'aiptref', 'value'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, 'like', '%' . $request->$field . '%');
            }
        }

        $records = $query->get();

        // Filter where role_id exists and all previous are "T"
        $filtered = $records->filter(function ($item) use ($roleId) {
            $roles = is_array($item->role_ranks) ? $item->role_ranks : json_decode($item->role_ranks, true);
            if (!is_array($roles)) return false;

            $authIndex = null;
            foreach ($roles as $index => $r) {
                if (!isset($r['role_id'])) continue;

                if ($r['role_id'] == $roleId) {
                    $authIndex = $index;
                    break;
                }
            }


            if ($authIndex === null) return false;

            for ($i = 0; $i < $authIndex; $i++) {
                if (($roles[$i]['status'] ?? null) !== 'T') return false;
            }
            return true;
        })->values();

        // Manual pagination
        $page = (int) $request->input('page', 1);
        $perPage = 10;
        $lastPage = ceil($filtered->count() / $perPage);
        $paged = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        // Transform: attach related name + approval sequence (steps grouped by rank)
        $roleNames = DB::table('roles')->pluck('name', 'id');
        $roleNamesMap = $roleNames->toArray();

        $paged->transform(function ($item) use ($roleNamesMap) {
            if ($item->type && $item->id_type) {
                $related = DB::table($item->type)->where('id', $item->id_type)->first();
                $item->related_name = $related ? (array_values((array)$related)[1] ?? null) : null;
            }

            $roles = is_array($item->role_ranks) ? $item->role_ranks : json_decode($item->role_ranks, true);
            $roles = $roles ?? [];
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesMap);
            $item->approval_sequence = $built['steps'];
            $item->approval_index = $built['current_step_index'];
            return $item;
        });

        return response()->json([
            'data' => $paged,
            'current_page' => $page,
            'last_page' => $lastPage
        ]);
    }



    public function RelatedToTransAction($table, $id)
    {
        \Log::info('RelatedToTransAction called with table: ' . $table . ', id: ' . $id);

        if ($table == 'trade_mark_tickets') {
            // Get trademark information for GCC detection
            $trademark = TradeMarkTicket::leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->where('trade_mark_tickets.id', $id)
                ->select('trade_mark_tickets.*', 'countries.country_name')
                ->first();

            // Get transactions for this trademark
            $transactions = AccTransaction::where('related_table', 'trade_mark_tickets')
                ->where('related_id', $id)
                ->get();

            \Log::info('Found ' . $transactions->count() . ' transactions for trademark ' . $id);

            // Transform transactions to include all required data
            $transactions->transform(function ($item) {
                // Load transaction type
                $typeTransactions = DB::table('actions_type_transactions')->where('id', $item->type_transactions_id)->first();
                $item->transaction_type_name = $typeTransactions->name ?? 'N/A';
                $item->transaction_type_id = $item->type_transactions_id;

                // Load trademark data with all related information
                $trademark = TradeMarkTicket::leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                    ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                    ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
                    ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
                    ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
                    ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
                    ->where('trade_mark_tickets.id', $item->related_id)
                    ->select(
                        'trade_mark_tickets.*',
                        'countries.country_name',
                        'procedures.procedure_name',
                        'applicants.name as applicant_name',
                        'associates.associate_name',
                        'clients.client_name',
                        'methodes._methode_name as methode_name'
                    )
                    ->first();

                if ($trademark) {
                    $item->country = $trademark->country_name ?? 'N/A';
                    $item->reference = $trademark->aiptref ?? 'N/A';
                    $item->procedure_name = $trademark->procedure_name ?? 'N/A';
                    $item->procedure_id = $trademark->procedure_id ?? null;
                    $item->applicant_name = $trademark->applicant_name ?? 'N/A';
                    $item->associate_name = $trademark->associate_name ?? 'N/A';
                    $item->client_name = $trademark->client_name ?? 'N/A';
                    $item->methode_name = $trademark->methode_name ?? 'N/A';
                    $item->methode_id = $trademark->methode_id ?? null;
                    $item->trademark_name = $trademark->trademark_name ?? 'N/A';
                    $item->logo_path = $trademark->img_paths ?? '';

                    // Debug logging
                    \Log::info('Trademark data loaded for transaction ' . $item->id . ': Client=' . $item->client_name . ', Country=' . $item->country . ', Methode=' . $item->methode_name);
                } else {
                    $item->country = 'N/A';
                    $item->reference = 'N/A';
                    $item->procedure_name = 'N/A';
                    $item->procedure_id = null;
                    $item->applicant_name = 'N/A';
                    $item->associate_name = 'N/A';
                    $item->client_name = 'N/A';
                    $item->methode_name = 'N/A';
                    $item->methode_id = null;
                    $item->trademark_name = 'N/A';
                    $item->logo_path = '';

                    \Log::info('No trademark data found for transaction ' . $item->id);
                }

                return $item;
            });

            return view('acc_transactions.related-transactions', [
                'transactions' => $transactions,
                'related' => $table,
                'id' => $id,
                'trademark_id' => $id,
                'back_url' => route('trademarkstkts.show', $id)
            ]);
        } elseif ($table == 'li_cases') {
            // Get litigation case information
            $case = DB::table('li_cases')
                ->leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
                ->leftJoin('li_procedures', 'li_procedures.id', '=', 'li_cases.procedure_id')
                ->leftJoin('li_clients', 'li_clients.id', '=', 'li_cases.client_id')
                ->leftJoin('li_associates', 'li_associates.id', '=', 'li_cases.associate_id')
                ->leftJoin('li_methodes', 'li_methodes.id', '=', 'li_cases.methode_id')
                ->where('li_cases.id', $id)
                ->select(
                    'li_cases.*',
                    'li_countries.name as country_name',
                    'li_procedures.procedure_name',
                    'li_clients.client_name',
                    'li_associates.associate_name',
                    'li_methodes._methode_name as methode_name'
                )
                ->first();

            // Get transactions for this litigation case
            $transactions = AccTransaction::where('related_table', 'li_cases')
                ->where('related_id', $id)
                ->get();

            \Log::info('Found ' . $transactions->count() . ' transactions for litigation case ' . $id);

            // Transform transactions to include all required data
            $transactions->transform(function ($item) {
                // Load transaction type
                $typeTransactions = DB::table('actions_type_transactions')->where('id', $item->type_transactions_id)->first();
                $item->transaction_type_name = $typeTransactions->name ?? 'N/A';
                $item->transaction_type_id = $item->type_transactions_id;

                // Load litigation case data with all related information
                $case = DB::table('li_cases')
                    ->leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
                    ->leftJoin('li_procedures', 'li_procedures.id', '=', 'li_cases.procedure_id')
                    ->leftJoin('li_clients', 'li_clients.id', '=', 'li_cases.client_id')
                    ->leftJoin('li_associates', 'li_associates.id', '=', 'li_cases.associate_id')
                    ->leftJoin('li_methodes', 'li_methodes.id', '=', 'li_cases.methode_id')
                    ->where('li_cases.id', $item->related_id)
                    ->select(
                        'li_cases.*',
                        'li_countries.name as country_name',
                        'li_procedures.procedure_name',
                        'li_clients.client_name',
                        'li_associates.associate_name',
                        'li_methodes._methode_name as methode_name'
                    )
                    ->first();

                if ($case) {
                    $item->country = $case->country_name ?? 'N/A';
                    $item->reference = $case->aiptref ?? 'N/A';
                    $item->procedure_name = $case->procedure_name ?? 'N/A';
                    $item->procedure_id = $case->procedure_id ?? null;
                    $item->applicant_name = $case->client_name ?? 'N/A';
                    $item->associate_name = $case->associate_name ?? 'N/A';
                    $item->client_name = $case->client_name ?? 'N/A';
                    $item->methode_name = $case->methode_name ?? 'N/A';
                    $item->methode_id = $case->methode_id ?? null;
                    $item->trademark_name = $case->title ?? 'N/A'; // Use case title
                    $item->logo_path = $case->img_path ?? '';

                    // Debug logging
                    \Log::info('Litigation case data loaded for transaction ' . $item->id . ': Client=' . $item->client_name . ', Country=' . $item->country . ', Methode=' . $item->methode_name);
                } else {
                    $item->country = 'N/A';
                    $item->reference = 'N/A';
                    $item->procedure_name = 'N/A';
                    $item->procedure_id = null;
                    $item->applicant_name = 'N/A';
                    $item->associate_name = 'N/A';
                    $item->client_name = 'N/A';
                    $item->methode_name = 'N/A';
                    $item->methode_id = null;
                    $item->trademark_name = 'N/A';
                    $item->logo_path = '';

                    \Log::info('No litigation case data found for transaction ' . $item->id);
                }

                return $item;
            });

            return view('acc_transactions.related-transactions', [
                'transactions' => $transactions,
                'related' => $table,
                'id' => $id,
                'case_id' => $id,
                'back_url' => route('litigation.cases.edit', $id)
            ]);
        }
    }



    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {


        // Fetch the transaction record.
        $transaction = AccTransaction::findOrFail($id);

        // foreach ($transaction->role_ranks as $role_rank) {
        //     //dd($role_rank['role_id']);
        //     if (auth()->user()->role_id == $role_rank['role_id']){
        //     }else{
        //         return abort(401);
        //     }
        // }    

        // Get the specific transaction type for this transaction
        $currentTransactionType = ActionsTypeTransaction::find($transaction->type_transactions_id);
        $ActionsTypeTransaction = $currentTransactionType ? collect([$currentTransactionType]) : collect();
        $departments = Department::where('id', $transaction->department_id)->get(['department_name']);

        $Type = $transaction->type;

        $related = DB::table($transaction->type)->where('id', $transaction->id_type)->first();

        if ($related) {
            $values = array_values((array) $related); // Cast stdClass to array
            $secondColumn = $values[1] ?? null; // Get second column (by order)

            $id_type = $secondColumn;
        } else {
            $id_type = null;
        }
        //  if (str_contains($request->header('referer'), 'trademarkstkts/show')) {
        //         $departments = Department::where('id',2)->get(['department_name']);
        //    }

        // Build approval steps (grouped by rank: Step 1 = Role X or Role Y, Step 2 = Role Z, ...)
        $rolesData = AccTransaction::normalizeRoleRanksFromDb($transaction->getRawOriginal('role_ranks'));

        // Fallback: if transaction has no valid role_ranks, use the linked action type's role_ranks (and persist so sequence appears and approval works)
        if (empty($rolesData) && $currentTransactionType && !empty($currentTransactionType->role_ranks)) {
            $templateArray = AccTransaction::normalizeRoleRanksFromDb($currentTransactionType->role_ranks);
            $rolesData = [];
            foreach ($templateArray as $index => $entry) {
                if (!isset($entry['role_id'])) {
                    continue;
                }
                $rolesData[] = [
                    'role_id' => (int) $entry['role_id'],
                    'rank'    => isset($entry['rank']) ? (int) $entry['rank'] : ($index + 1),
                    'status'  => 'F',
                ];
            }
            if (!empty($rolesData)) {
                $transaction->role_ranks = $rolesData;
                $transaction->saveQuietly();
            }
        }

        $roleIds = collect($rolesData)->filter(fn($r) => isset($r['role_id']))->pluck('role_id');
        $roleNamesMap = $roleIds->isEmpty()
            ? []
            : DB::table('roles')->whereIn('id', $roleIds)->pluck('name', 'id')->toArray();

        $built = $this->buildApprovalStepsFromRoleRanks($rolesData, $roleNamesMap);

        $transaction->approval_sequence = $built['steps'];
        $transaction->approval_index = $built['current_step_index'];
        $transaction->approval_current_step_role_ids = $built['current_step_role_ids'];

        \Log::info('Transaction Edit Debug', [
            'transaction_id' => $id,
            'approval_sequence' => $built['steps'],
            'current_step_index' => $built['current_step_index'],
            'current_step_role_ids' => $built['current_step_role_ids'],
        ]);


        $authDepartmentId = auth()->user()->department_id;

        $transactionComments = AccTransactionsComments::where('acc_transactions_comments.related_TKT', $id)
            ->where('acc_transactions_comments.status', 'private')
            ->leftJoin('users', 'users.id', '=', 'acc_transactions_comments.added_by')
            ->where('users.department_id', $authDepartmentId)
            ->select([
                'acc_transactions_comments.comment',
                'acc_transactions_comments.status',
                'acc_transactions_comments.file_path',
                'acc_transactions_comments.created_at',
                'users.username'
            ])
            ->get();



        $publictransactionComments = AccTransactionsComments::where('acc_transactions_comments.related_TKT', $id)
            ->where('acc_transactions_comments.status', 'public')
            ->leftJoin('users', 'users.id', '=', 'acc_transactions_comments.added_by')
            ->select([
                'acc_transactions_comments.comment',
                'acc_transactions_comments.status',
                'acc_transactions_comments.file_path',
                'acc_transactions_comments.created_at',
                'users.username'
            ])
            ->get();

        // $approvalSequence = $transaction->approval_sequence;


        //  dd($transactionComments);

        // If this transaction is linked to a trademark ticket, also load the ticket's status/method history
        if ($transaction->related_table == 'trade_mark_tickets') {
            // Timeline based on explicit status-change logs only
            // (one row per methode/status change, logged via TrademarkChangeLogger::logStatusChange)
            $trademarkStatusTimeline = TrademarkChangeLog::where('trademark_id', $transaction->related_id)
                ->where('field_name', 'methode_id')
                ->where(function ($q) {
                    $q->whereNotNull('old_methode_id')
                        ->orWhereNotNull('new_methode_id');
                })
                ->with(['changedBy', 'oldMethode', 'newMethode'])
                ->orderBy('created_at', 'asc')
                ->get();

            return view('acc_transactions.editTm', compact(
                'publictransactionComments',
                'transactionComments',
                'transaction',
                'ActionsTypeTransaction',
                'departments',
                'id_type',
                'Type',
                'trademarkStatusTimeline'
            ));
        } elseif ($transaction->related_table == 'li_cases') {
            // Litigation case status timeline based on LiCaseAuditLog
            // We consider:
            // - explicit status_changed logs for methode_id
            // - generic updated logs that include methode_id inside the changes JSON
            $litigationLogs = LiCaseAuditLog::forCase($transaction->related_id)
                ->with('user')
                ->orderBy('created_at', 'asc')
                ->get();

            $litigationStatusTimeline = $litigationLogs->flatMap(function ($log) {
                $rows = [];

                // Case 1: direct field_name = methode_id
                if ($log->field_name === 'methode_id') {
                    $rows[] = [
                        'old_value'   => $log->old_value,
                        'new_value'   => $log->new_value,
                        'description' => $log->description,
                        'user'        => $log->user,
                        'created_at'  => $log->created_at,
                    ];
                }

                // Case 2: methode_id change inside the changes JSON (from logCaseUpdated)
                if (is_array($log->changes) && isset($log->changes['methode_id'])) {
                    $change = $log->changes['methode_id'];
                    $rows[] = [
                        'old_value'   => $change['old'] ?? null,
                        'new_value'   => $change['new'] ?? null,
                        'description' => $log->description,
                        'user'        => $log->user,
                        'created_at'  => $log->created_at,
                    ];
                }

                return $rows;
            })->values();

            // Map status IDs to human-readable names from li_methodes
            $statusIds = $litigationStatusTimeline->flatMap(function ($row) {
                return [
                    $row['old_value'] ?? null,
                    $row['new_value'] ?? null,
                ];
            })->filter(function ($v) {
                return !is_null($v) && is_numeric($v);
            })->unique()->map(function ($v) {
                return (int) $v;
            })->values();

            if ($statusIds->isNotEmpty()) {
                $statusNames = DB::table('li_methodes')
                    ->whereIn('id', $statusIds->all())
                    ->pluck('_methode_name', 'id');

                $litigationStatusTimeline = $litigationStatusTimeline->map(function ($row) use ($statusNames) {
                    $old = $row['old_value'] ?? null;
                    $new = $row['new_value'] ?? null;

                    if (!is_null($old) && is_numeric($old) && isset($statusNames[(int) $old])) {
                        $row['old_value'] = $statusNames[(int) $old];
                    }
                    if (!is_null($new) && is_numeric($new) && isset($statusNames[(int) $new])) {
                        $row['new_value'] = $statusNames[(int) $new];
                    }

                    return $row;
                });
            }

            return view('acc_transactions.editli', compact(
                'publictransactionComments',
                'transactionComments',
                'transaction',
                'ActionsTypeTransaction',
                'departments',
                'id_type',
                'Type',
                'litigationStatusTimeline'
            ));
        } else {
            $backUrl = url()->previous();
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // Get the transaction first
        $transaction = AccTransaction::findOrFail($id);

        // Update Invoice No and Has Bills only for accounting department (department_id == 9)
        $generalUpdateData = [];
        if ($request->has('Invoice') && auth()->user()->department_id == 9) {
            $generalUpdateData['InvoiceNo'] = $request->Invoice;
        }
        if ($request->has('has_bills') && auth()->user()->canToggleTransactionBill()) {
            $generalUpdateData['has_bills'] = $request->has_bills;
        }
        // Only update bill_deadline if it's a valid date (not empty or 'N/A')
        if ($request->filled('bill_deadline') && $request->bill_deadline !== 'N/A') {
            try {
                $parsedBillDeadline = Carbon::parse($request->bill_deadline);
                $generalUpdateData['bill_deadline'] = $parsedBillDeadline;
            } catch (\Exception $e) {
                // Invalid date format, skip updating bill_deadline
                Log::warning('Invalid bill_deadline format in transaction update', [
                    'transaction_id' => $id,
                    'bill_deadline_value' => $request->bill_deadline
                ]);
            }
        }

        // Update accounting memo (only for accounting department users - department_id == 9)
        if ($request->has('accounting_memo') && auth()->user()->department_id == 9) {
            $generalUpdateData['accounting_memo'] = $request->accounting_memo;
        }

        // Update transaction type if provided and user has edit permission (not accounting dept)
        if ($request->filled('transaction_type') && auth()->user()->department_id != 9) {
            $newTypeId = $request->transaction_type;
            // Only update if the type actually changed
            if ($newTypeId != $transaction->type_transactions_id) {
                $generalUpdateData['type_transactions_id'] = $newTypeId;

                // Get the new action type to update role_ranks
                $newActionType = ActionsTypeTransaction::find($newTypeId);
                if ($newActionType) {
                    // Update role_ranks from the new action type (reset approval workflow)
                    $templateRanks = AccTransaction::normalizeRoleRanksFromDb($newActionType->role_ranks ?? []);
                    $newRoleRanks = array_map(function ($item) {
                        $item['status'] = 'F'; // Reset all to pending
                        return $item;
                    }, $templateRanks);
                    $generalUpdateData['role_ranks'] = $newRoleRanks;
                    $generalUpdateData['status'] = 'created'; // Reset status since workflow changed

                    // Log the transaction type change
                    AccTransactionsComments::create([
                        'comment'       => 'Transaction type changed to: ' . $newActionType->name,
                        'status'        => 'public',
                        'added_by'      => auth()->user()->id,
                        'related_TKT'   => $id,
                        'created_at'    => now(),
                    ]);
                }
            }
        }

        // Update transaction_date (for users who can edit)
        if ($request->filled('transaction_date') && $request->transaction_date !== 'N/A') {
            try {
                $parsedTransactionDate = Carbon::parse($request->transaction_date);
                $generalUpdateData['transaction_date'] = $parsedTransactionDate;
            } catch (\Exception $e) {
                Log::warning('Invalid transaction_date format in transaction update', [
                    'transaction_id' => $id,
                    'transaction_date_value' => $request->transaction_date
                ]);
            }
        }

        // Update other editable fields (for non-accounting users)
        if (auth()->user()->department_id != 9) {
            if ($request->filled('clientref')) {
                $generalUpdateData['clientref'] = $request->clientref;
            }
            if ($request->filled('country')) {
                $generalUpdateData['country'] = $request->country;
            }
            if ($request->filled('procedure')) {
                $generalUpdateData['procedure'] = $request->procedure;
            }
            // Only update deadline if it's a valid date (not 'N/A' or empty)
            if ($request->filled('deadline') && $request->deadline !== 'N/A') {
                try {
                    $parsedDate = Carbon::parse($request->deadline);
                    $generalUpdateData['deadline'] = $parsedDate;
                } catch (\Exception $e) {
                    // Invalid date format, skip updating deadline
                    Log::warning('Invalid deadline format in transaction update', [
                        'transaction_id' => $id,
                        'deadline_value' => $request->deadline
                    ]);
                }
            }
            if ($request->filled('aiptrefno')) {
                $generalUpdateData['aiptref'] = $request->aiptrefno;
            }
        }

        // Apply general updates if any
        if (!empty($generalUpdateData)) {
            $transaction->update($generalUpdateData);
        }

        // Handle approval workflow if decision is provided
        if ($request->has('decision') && $request->decision) {
            if ($request->decision === 'approve' && !auth()->user()->canTransaction('transaction-approve')) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'You do not have permission to approve transactions.'], 403);
                }
                return redirect()->back()->with('error', 'You do not have permission to approve transactions.');
            }
            if ($request->decision !== 'approve' && !auth()->user()->canTransaction('transaction-reject')) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'You do not have permission to reject transactions.'], 403);
                }
                return redirect()->back()->with('error', 'You do not have permission to reject transactions.');
            }

            if ($request->decision === 'approve') {
                $comment = $request->decision . ' because :' . $request->approval_note;
            } else {
                $comment = $request->decision . ' because :' . $request->rejection_reason;
            }

            // Use the transaction's role_ranks from DB for authorization and update (source of truth).
            $roles = $transaction->role_ranks;
            if (empty($roles) && $request->filled('role_ranks')) {
                $raw = $request->role_ranks;
                $roles = is_string($raw) ? json_decode($raw, true) : $raw;
                $roles = is_array($roles) ? $roles : [];
            }

            $authRoleId = (int) auth()->user()->role_id;
            $roleNamesMap = DB::table('roles')->pluck('name', 'id')->toArray();
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesMap);

            // Only allow approval if user's role is in the current step
            $canApproveThisStep = in_array($authRoleId, $built['current_step_role_ids'], true);
            if (!$canApproveThisStep) {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'You are not authorized to act at this step. Only roles for the current step can approve/reject.'], 403);
                }
                return redirect()->back()->with('error', 'You are not authorized to act at this step. Only roles for the current step can approve/reject.');
            }

            $approverRank = $this->getCurrentStepRank($roles);

            // Set status T for all entries in the current step (that rank), so the whole step is marked done
            $updated = $roles;
            if ($approverRank !== null) {
                $updated = array_map(function ($item) use ($approverRank) {
                    if (!isset($item['role_id'])) return $item;
                    $itemRank = isset($item['rank']) ? (int) $item['rank'] : 1;
                    if ($itemRank === $approverRank) {
                        $item['status'] = 'T';
                    }
                    return $item;
                }, $updated);
            } else {
                // Fallback: single-role-per-entry (backward compat when no rank)
                $updated = array_map(function ($item) use ($authRoleId) {
                    if (isset($item['role_id']) && (int) $item['role_id'] === $authRoleId) {
                        $item['status'] = 'T';
                    }
                    return $item;
                }, $updated);
            }

            $departmentName = Department::where('id', auth()->user()->department_id)->value('department_name');
            $stages = auth()->user()->name . ' ' . $request->decision . ' this transaction from ' . $departmentName;

            $updateData = [
                'status'     => $stages,
                'role_ranks' => $updated
            ];

            $allApproved = $this->isRoleRanksFullyApproved($updated);
            if ($allApproved) {
                $updateData['approval_date'] = Carbon::now()->toDateString();
            }

            $transaction->update($updateData);

            AccTransactionsComments::create([
                'comment'       =>  $comment,
                'status'        => 'public',
                'added_by'      => auth()->user()->id,
                'related_TKT'   => $id,
                'created_at'    => now(),
            ]);
        }

        // Handle currency and value updates
        if ($request->has('currency_code') || $request->has('value') || $request->has('exchange_rate')) {
            $updateData = [];

            if ($request->filled('currency_code')) {
                $updateData['currency_code'] = $request->currency_code;
                $updateData['currency'] = $request->currency_code; // Also update the existing currency field
            }

            if ($request->filled('value')) {
                $updateData['value'] = $request->value;
            }

            if ($request->filled('exchange_rate')) {
                $updateData['exchangeRate'] = $request->exchange_rate;
            }

            if ($request->filled('value_usd')) {
                $updateData['value_usd'] = $request->value_usd;
            }

            // Update the transaction with new values
            $transaction->update($updateData);

            // Create a comment about the currency/value update
            $updateComment = 'Updated currency/value: ' .
                ($request->currency_code ?? $transaction->currency_code ?? $transaction->currency) . ' - ' .
                'Value: ' . ($request->value ?? $transaction->value) . ' - ' .
                'Rate: ' . ($request->exchange_rate ?? $transaction->exchangeRate) . ' - ' .
                'USD: ' . ($request->value_usd ?? $transaction->value_usd);

            AccTransactionsComments::create([
                'comment'       => $updateComment,
                'status'        => 'public',
                'added_by'      => auth()->user()->id,
                'related_TKT'   => $id,
                'created_at'    => now(),
            ]);
        }

        // Handle file upload or comment if provided
        if ($request->hasFile('attach') || $request->filled('comment')) {
            $this->fileUploadPost($request, $id);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Transaction updated successfully',
                'redirect' => route('acc-transactions.index', ['table' => $transaction->related_table, 'id' => $transaction->related_id])
            ]);
        }

        return redirect()->route('acc-transactions.index', [
            'table' => $transaction->related_table,
            'id' => $transaction->related_id
        ])->with('success', 'Transaction updated successfully');
    }

    /**
     * PATCH a single field on a transaction from the pending-for-role page (AJAX).
     * Allowed fields: aiptref, type_transactions_id, transaction_date.
     */
    public function patchPendingField(Request $request, $id)
    {
        $transaction = AccTransaction::findOrFail($id);
        $request->validate([
            'field' => 'required|in:aiptref,type_transactions_id,transaction_date',
            'value'  => 'nullable|string|max:255',
        ]);
        $field = $request->field;
        $value = $request->value;
        if ($field === 'type_transactions_id') {
            $value = (int) $value;
            if ($value && !\App\Models\ActionsTypeTransaction::where('id', $value)->exists()) {
                return response()->json(['success' => false, 'message' => 'Invalid transaction type'], 422);
            }
        }
        if ($field === 'transaction_date') {
            $value = $value ? \Carbon\Carbon::parse($value)->toDateString() : null;
            $transaction->transaction_date = $value;
        } else {
            $transaction->{$field} = $value ?: null;
        }
        $transaction->saveQuietly();
        if ($field === 'aiptref') {
            $display = $transaction->aiptref;
        } elseif ($field === 'transaction_date') {
            $display = $transaction->transaction_date
                ? \Carbon\Carbon::parse($transaction->transaction_date)->format('M d, Y')
                : '';
        } else {
            $type = \App\Models\ActionsTypeTransaction::find($transaction->type_transactions_id);
            $display = $type ? $type->name : (string) ($transaction->type_transactions_id ?? '');
        }
        $jsonValue = $field === 'transaction_date'
            ? ($transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->toDateString() : null)
            : $transaction->{$field};
        return response()->json(['success' => true, 'value' => $jsonValue, 'display' => $display]);
    }

    /**
     * PATCH currency (and optionally exchange rate) for a transaction from the pending-for-role page (AJAX).
     */
    public function patchPendingCurrency(Request $request, $id)
    {
        $transaction = AccTransaction::findOrFail($id);
        $request->validate([
            'currency_code'   => 'required|string|max:10',
            'exchange_rate'   => 'nullable|numeric|min:0',
        ]);
        $currencyCode = strtoupper(trim($request->currency_code));
        $exchangeRate = $request->filled('exchange_rate') ? (float) $request->exchange_rate : null;

        if ($exchangeRate === null || $exchangeRate <= 0) {
            try {
                $response = Http::get('https://open.er-api.com/v6/latest/USD');
                if ($response->successful() && isset($response->json()['rates'][$currencyCode])) {
                    $exchangeRate = (float) $response->json()['rates'][$currencyCode];
                }
            } catch (\Exception $e) {
                return response()->json(['success' => false, 'message' => 'Could not fetch rate for ' . $currencyCode], 422);
            }
        }
        if ($exchangeRate === null || $exchangeRate <= 0) {
            return response()->json(['success' => false, 'message' => 'Invalid or missing exchange rate'], 422);
        }

        $value = (float) ($transaction->value ?? 0);
        $valueUsd = $value && $exchangeRate ? round($value / $exchangeRate, 8) : (float) ($transaction->value_usd ?? 0);

        $transaction->currency_code = $currencyCode;
        $transaction->currency = $currencyCode;
        $transaction->exchangeRate = (string) $exchangeRate;
        $transaction->value_usd = $valueUsd;
        $transaction->saveQuietly();

        return response()->json([
            'success' => true,
            'display' => $currencyCode,
            'exchange_rate' => (float) $exchangeRate,
            'value_usd' => $valueUsd,
        ]);
    }

    private function fileUploadPost(Request $request, $id)
    {
        if ($request->hasFile('attach')) {

            $request->validate([
                'comment' => 'required|max:500',
                'attach' => 'required|mimes:pdf,xlsx,csv,docx,doc,png,jpg,jpeg',
            ]);

            $fileName = uniqid() . '_' . $id . '_' . auth()->user()->id . '.' . $request->attach->extension();
            $filePath = $request->attach->move(public_path('/Public/Transactions'), $fileName);

            AccTransactionsComments::create([
                'comment'     => $request->comment,
                'status'      => $request->status ?? 'private',
                'file_path'   => $fileName,
                'related_TKT' => $id,
                'added_by'    => auth()->user()->id,
                'created_at'  => now()
            ]);

            Log::info('Attachment uploaded for transaction #' . $id . ' by ' . auth()->user()->name);
            return redirect()->back()->with('success', 'Attachment uploaded successfully');
        } else if ($request->filled('comment')) {
            $request->validate([
                'comment' => 'required|max:500',
            ]);

            AccTransactionsComments::create([
                'comment'     => $request->comment,
                'status'      => $request->status ?? 'private',
                'file_path'   => null,
                'related_TKT' => $id,
                'added_by'    => auth()->user()->id,
                'created_at'  => now()
            ]);

            Log::info('Comment added for transaction #' . $id . ' by ' . auth()->user()->name);
            return redirect()->back()->with('success', 'Comment added successfully');
        }
    }



    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        try {
            $transaction = AccTransaction::findOrFail($id);
            $user = auth()->user();

            // Log the deletion attempt
            \Log::info('Transaction deletion attempted', [
                'transaction_id' => $id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'transaction_aiptref' => $transaction->aiptref,
                'related_table' => $transaction->related_table,
                'related_id' => $transaction->related_id
            ]);

            // Business Logic Validation

            // 1. Check if user has permission to delete (only user ID = 1)
            // if ($user->id != 1) {
            //     \Log::warning('Transaction deletion denied - insufficient permissions', [
            //         'transaction_id' => $id,
            //         'user_id' => $user->id,
            //         'user_name' => $user->name,
            //         'required_user_id' => 1
            //     ]);

            //     return redirect()->back()->with('error', 'Only the system administrator can delete transactions.');
            // }

            // Store transaction data for audit log before deletion
            $transactionData = [
                'id' => $transaction->id,
                'aiptref' => $transaction->aiptref,
                'clientref' => $transaction->clientref,
                'status' => $transaction->status,
                'country' => $transaction->country,
                'procedure' => $transaction->procedure,
                'value' => $transaction->value,
                'value_usd' => $transaction->value_usd,
                'related_table' => $transaction->related_table,
                'related_id' => $transaction->related_id,
                'department_id' => $transaction->department_id,
                'created_by' => $transaction->created_by,
                'created_at' => $transaction->created_at,
                'updated_at' => $transaction->updated_at
            ];

            // Delete related comments first
            AccTransactionsComments::where('related_TKT', $id)->delete();

            // Delete the transaction
            $transaction->delete();

            // Log successful deletion with complete transaction data
            \Log::info('Transaction deleted successfully', [
                'transaction_id' => $id,
                'deleted_by' => $user->id,
                'deleted_by_name' => $user->name,
                'deleted_by_department' => Department::find($user->department_id)->department_name ?? 'Unknown',
                'transaction_data' => $transactionData,
                'deletion_timestamp' => now()
            ]);

            return redirect()->back()->with('success', 'Transaction deleted successfully.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            \Log::error('Transaction not found for deletion', [
                'transaction_id' => $id,
                'user_id' => auth()->user()->id ?? 'unknown',
                'error' => $e->getMessage()
            ]);

            return redirect()->back()->with('error', 'Transaction not found.');
        } catch (\Exception $e) {
            \Log::error('Transaction deletion failed', [
                'transaction_id' => $id,
                'user_id' => auth()->user()->id ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return redirect()->back()->with('error', 'Failed to delete transaction: ' . $e->getMessage());
        }
    }


    public function indexReportTm()
    {
        $filterOptions = $this->getFilterOptions();

        $query = DB::table('acc_transactions')

            ->where('acc_transactions.related_table', 'trade_mark_tickets')
            // ->whereRaw("LOWER(acc_transactions.status) LIKE ?", ['%approve%'])
        ;

        // For accounting team (department_id == 9), only show fully approved transactions
        if (auth()->check() && auth()->user()->department_id == 9) {
            // Apply filter before joins to use correct column reference
            $this->applyFullyApprovedFilter($query);
        }

        $query->leftJoin('trade_mark_tickets', function ($join) {
            $join->on('acc_transactions.related_id', '=', 'trade_mark_tickets.id')
                ->where('acc_transactions.related_table', '=', 'trade_mark_tickets');
        })
            ->leftJoin('clients', 'trade_mark_tickets.client_id', '=', 'clients.id')
            ->leftJoin('actions_type_transactions', 'acc_transactions.type_transactions_id', '=', 'actions_type_transactions.id')
            ->select(
                'acc_transactions.*',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.class',
                'trade_mark_tickets.filing_no',
                'trade_mark_tickets.register_no',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.methode_id as tm_methode_id',
                'clients.client_name',
                'actions_type_transactions.name as transaction_type_name'
            );

        $transactions = $query->paginate(25);

        $transactions->getCollection()->transform(function ($transaction) {
            $related = new \stdClass();

            $related->trademark_name = $transaction->trademark_name;
            $related->class = $transaction->class;
            $related->filing_no = $transaction->filing_no;
            $related->register_no = $transaction->register_no;
            $related->img_paths = $transaction->img_paths;
            $related->methode_id = $transaction->tm_methode_id;
            $related->client_name = $transaction->client_name;

            $transaction->related = $related;
            return $transaction;
        });

        $allTransactionsQuery = DB::table('acc_transactions')
            ->where('related_table', 'trade_mark_tickets');

        // For accounting team, only show fully approved transactions
        if (auth()->check() && auth()->user()->department_id == 9) {
            $this->applyFullyApprovedFilter($allTransactionsQuery);
        }

        $allTransactions = $allTransactionsQuery->get();

        $summary = $this->calculateSummary($allTransactions);

        return view('acc_transactions.trademarks_transaction', compact('filterOptions', 'transactions', 'summary'))
            ->with('filters', []);
    }


    public function indexReportLi(Request $request)
    {
        $filterOptions = $this->getFilterOptions();

        $query = DB::table('acc_transactions')
            ->where('acc_transactions.related_table', 'li_cases');

        // ✅ تطبيق الفلاتر القادمة من الفورم
        $this->applyFilters($query, $request);

        // For accounting team (department_id == 9), only show fully approved transactions
        if (auth()->check() && auth()->user()->department_id == 9) {
            $this->applyFullyApprovedFilter($query);
        }

        $query->leftJoin('li_cases', function ($join) {
            $join->on('acc_transactions.related_id', '=', 'li_cases.id')
                ->where('acc_transactions.related_table', '=', 'li_cases');
        })
            ->leftJoin('li_clients', 'li_cases.client_id', '=', 'li_clients.id')
            ->leftJoin('departments', 'departments.id', '=', 'li_cases.department')
            ->select(
                'acc_transactions.*',
                'li_cases.title',
                'li_cases.case_type',
                'li_cases.case_number',
                'li_cases.status as li_status',
                'li_cases.img_path',
                'li_cases.methode_id as li_methode_id',
                'li_clients.client_name',
                'departments.department_name'
            );

        // ✅ pagination مع الحفاظ على الفلاتر
        $transactions = $query->paginate(25)->appends($request->query());

        // ✅ تجهيز related object للعرض
        $transactions->getCollection()->transform(function ($transaction) {
            $related = new \stdClass();
            $related->title = $transaction->title;
            $related->case_type = $transaction->case_type;
            $related->case_number = $transaction->case_number;
            $related->status = $transaction->li_status;
            $related->img_path = $transaction->img_path;
            $related->methode_id = $transaction->li_methode_id;
            $related->client_name = $transaction->client_name;
            $related->department_name = $transaction->department_name;

            $transaction->related = $related;
            return $transaction;
        });

        $transactions->getCollection()->transform(function ($transaction) {
            $trademark = new \stdClass();
            $case = DB::table('li_cases')->where('id', $transaction->related_id)->first();
            if ($case->transrelated == 1) {
                $trademarkid = DB::table('li_cases_ids')->where('case_id', $case->id)->first();
                $trademarkdata = DB::table('trade_mark_tickets')->where('id', $trademarkid->id_tkt)->first();
                $trademark->title = $trademarkdata->trademark_name;
                $trademark->img = $trademarkdata->img_paths;
            } elseif ($case->transrelated == 2) {
                $trademark = DB::table('li_opponent_trademarks')->where('case_id', $case->id)->first();
                $trademark->title = $trademark?->opponent_name;
                $trademark->img = $trademark?->logo_path;
            } else {
                $trademark = null;
            }
            $transaction->trademark = $trademark;
            return $transaction;
        });



        // ✅ summary بنفس الفلاتر (مش كل الجدول)
        $allTransactionsQuery = DB::table('acc_transactions')
            ->where('related_table', 'li_cases');

        $this->applyFilters($allTransactionsQuery, $request);

        // For accounting team, only show fully approved transactions
        if (auth()->check() && auth()->user()->department_id == 9) {
            $this->applyFullyApprovedFilter($allTransactionsQuery);
        }

        $allTransactions = $allTransactionsQuery->get();

        $summary = $this->calculateSummary($allTransactions);

        return view(
            'acc_transactions.litigation_transaction',
            compact('filterOptions', 'transactions', 'summary')
        )->with('filters', $request->all());
    }

    public function generateReport(Request $request)
    {
        // Start performance monitoring
        $startTime = microtime(true);
        $queryCount = 0;

        try {
            $query = DB::table('acc_transactions')->where('status', 'LIKE', '%approve%');
            $this->applyFilters($query, $request);

            // For accounting team (department_id == 9), only show fully approved transactions
            if (auth()->check() && auth()->user()->department_id == 9) {
                $this->applyFullyApprovedFilter($query);
            }

            // Get paginated transactions
            $perPage = $request->get('per_page', 25); // Default 25 per page
            $page = $request->get('page', 1); // Get current page
            $transactions = $query->paginate($perPage, ['*'], 'page', $page);
            $queryCount++;

            // Get all transactions for summary calculation (without pagination)
            $allTransactionsQuery = DB::table('acc_transactions');
            $this->applyFilters($allTransactionsQuery, $request);

            // For accounting team, only show fully approved transactions
            if (auth()->check() && auth()->user()->department_id == 9) {
                $this->applyFullyApprovedFilter($allTransactionsQuery);
            }

            $allTransactions = $allTransactionsQuery->whereRaw("LOWER(status) LIKE ?", ['%approve%'])->get();
            $queryCount++;

            // Pre-fetch ALL related data to eliminate N+1 queries
            $relatedData = [];
            $methodesData = [];
            $liMethodesData = [];
            $liCasesIdsData = [];
            $tradeMarkTicketsData = [];

            // Get unique related tables and IDs from paginated transactions
            $relatedTables = $transactions->pluck('related_table')->unique()->filter();

            foreach ($relatedTables as $table) {
                $ids = $transactions->where('related_table', $table)->pluck('related_id')->unique()->filter()->toArray();
                if (!empty($ids)) {
                    try {
                        // Pre-fetch related table data with client names
                        if ($table === 'trade_mark_tickets') {
                            $records = DB::table($table)
                                ->leftJoin('clients', 'clients.id', '=', $table . '.client_id')
                                ->whereIn($table . '.id', $ids)
                                ->select($table . '.*', 'clients.client_name')
                                ->get()
                                ->keyBy('id');
                        } elseif ($table === 'li_cases') {
                            $records = DB::table($table)
                                ->leftJoin('clients', 'clients.id', '=', $table . '.client_id')
                                ->leftJoin('departments', 'departments.id', '=', $table . '.department')
                                ->whereIn($table . '.id', $ids)
                                ->select($table . '.*', 'clients.client_name', 'departments.department_name')
                                ->get()
                                ->keyBy('id');
                        } else {
                            $records = DB::table($table)->whereIn('id', $ids)->get()->keyBy('id');
                        }
                        $relatedData[$table] = $records;
                        $queryCount++;

                        // Pre-fetch methodes data for trademark tickets and litigation cases
                        if ($table === 'trade_mark_tickets' || $table === 'li_cases') {
                            $methodeIds = $records->pluck('methode_id')->unique()->filter()->toArray();
                            if (!empty($methodeIds)) {
                                $methodesData = DB::table('methodes')
                                    ->whereIn('id', $methodeIds)
                                    ->select('id', '_methode_name', 'color')
                                    ->get()
                                    ->keyBy('id');
                                $queryCount++;
                            }
                        }

                        // Pre-fetch li_methodes data for litigation cases
                        if ($table === 'li_cases') {
                            $methodeIds = $records->pluck('methode_id')->unique()->filter()->toArray();
                            if (!empty($methodeIds)) {
                                $liMethodesData = DB::table('li_methodes')
                                    ->whereIn('id', $methodeIds)
                                    ->select('id', '_methode_name', 'color')
                                    ->get()
                                    ->keyBy('id');
                                $queryCount++;
                            }

                            // Pre-fetch li_cases_ids data
                            $caseIds = $records->pluck('id')->unique()->filter()->toArray();
                            if (!empty($caseIds)) {
                                $liCasesIdsData = DB::table('li_cases_ids')
                                    ->whereIn('case_id', $caseIds)
                                    ->get()
                                    ->keyBy('case_id');
                                $queryCount++;

                                // Pre-fetch trade_mark_tickets data for li_cases_ids
                                $tktIds = $liCasesIdsData->pluck('id_tkt')->unique()->filter()->toArray();
                                if (!empty($tktIds)) {
                                    $tradeMarkTicketsData = DB::table('trade_mark_tickets')
                                        ->whereIn('id', $tktIds)
                                        ->get()
                                        ->keyBy('id');
                                    $queryCount++;
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        // Log error but continue processing other tables
                        \Log::warning("Failed to pre-fetch data for table: {$table}", [
                            'error' => $e->getMessage(),
                            'ids' => $ids
                        ]);
                        continue;
                    }
                }
            }

            // Attach ALL pre-fetched data to paginated transactions
            $transactions->getCollection()->transform(function ($transaction) use ($relatedData, $methodesData, $liMethodesData, $liCasesIdsData, $tradeMarkTicketsData) {
                try {
                    $table = $transaction->related_table;
                    $id = $transaction->related_id;

                    // Attach related data
                    if (isset($relatedData[$table]) && $relatedData[$table]->has($id)) {
                        $transaction->related = $relatedData[$table][$id];
                    } else {
                        $transaction->related = null;
                    }

                    // Pre-attach methodes data for trademark tickets and litigation cases
                    if (($table === 'trade_mark_tickets' || $table === 'li_cases') && $transaction->related && isset($transaction->related->methode_id)) {
                        $methodeId = $transaction->related->methode_id;
                        if (isset($methodesData[$methodeId])) {
                            $transaction->related->methode_data = $methodesData[$methodeId];
                        }
                    }

                    // Pre-attach li_methodes data for litigation cases
                    if ($table === 'li_cases' && $transaction->related && isset($transaction->related->methode_id)) {
                        $methodeId = $transaction->related->methode_id;
                        if (isset($liMethodesData[$methodeId])) {
                            $transaction->related->methode_data = $liMethodesData[$methodeId];
                        }

                        // Pre-attach li_cases_ids and trade_mark_tickets data
                        $caseId = $transaction->related->id;
                        if (isset($liCasesIdsData[$caseId])) {
                            $transaction->related->li_cases_ids_data = $liCasesIdsData[$caseId];

                            $tktId = $liCasesIdsData[$caseId]->id_tkt ?? null;
                            if ($tktId && isset($tradeMarkTicketsData[$tktId])) {
                                $transaction->related->trade_mark_ticket_data = $tradeMarkTicketsData[$tktId];
                            }
                        }
                    }

                    return $transaction;
                } catch (\Exception $e) {
                    // Log error but return transaction without related data
                    \Log::warning("Failed to attach related data for transaction: {$transaction->id}", [
                        'error' => $e->getMessage(),
                        'table' => $transaction->related_table ?? 'unknown',
                        'related_id' => $transaction->related_id ?? 'unknown'
                    ]);

                    $transaction->related = null;
                    return $transaction;
                }
            });

            // Calculate summary from all transactions (not just current page)
            $summary = $this->calculateSummary($allTransactions);
            $filterOptions = $this->getFilterOptions();
            $queryCount += 4; // Approximate count for getFilterOptions queries

        } catch (\Exception $e) {
            // Log critical error
            \Log::error("Critical error in generateReport", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all()
            ]);

            // Return error view or redirect with error message
            return back()->with('error', 'An error occurred while generating the report. Please try again.');
        }

        // Performance monitoring results
        $endTime = microtime(true);
        $executionTime = round(($endTime - $startTime) * 1000, 2); // Convert to milliseconds

        // Log performance metrics (only in development or when debugging)
        if (config('app.debug')) {
            \Log::info("Transaction Report Performance", [
                'execution_time_ms' => $executionTime,
                'total_queries' => $queryCount,
                'transactions_count' => $transactions->count(),
                'related_tables' => $relatedTables->toArray(),
                'memory_usage_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2)
            ]);
        }

        // Check if export is requested
        if ($request->has('export') && $request->export == '1') {
            $result = $this->exportReport($request);

            // If export was successful, add a success message
            if ($result instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
                return $result;
            } else {
                // Export failed, return to view with error
                return back()->with('error', 'Export failed. Please try again.');
            }
        }

        return view('acc_transactions.transactions', compact('transactions', 'summary', 'filterOptions'))
            ->with('filters', $request->all());
    }
    public function generateLiReport(Request $request)
    {
        $request->merge(['related_type' => 'li_cases']);
        return $this->generateBaseReport($request);
    }

    public function generateTmReport(Request $request)
    {
        $request->merge(['related_type' => 'trade_mark_tickets']);
        return $this->generateBaseReport($request);
    }

    private function generateBaseReport(Request $request)
    {
        // Start performance monitoring
        $startTime = microtime(true);
        $queryCount = 0;

        try {
           $query = DB::table('acc_transactions')
    ->whereRaw("LOWER(status) LIKE ?", ['%approve%']);
            // ✅ فلترة حسب النوع (LI أو TM)
            if ($request->filled('related_type')) {
                $query->where('related_table', $request->related_type);
            }

            $this->applyFilters($query, $request);

            // For accounting team (department_id == 9), only show fully approved transactions
            if (auth()->check() && auth()->user()->department_id == 9) {
                $this->applyFullyApprovedFilter($query);
            }

            // ✅ Pagination
            $perPage = $request->get('per_page', 25);
            $page = $request->get('page', 1);
            $transactions = $query->paginate($perPage, ['*'], 'page', $page);
            $queryCount++;

            // ✅ Summary Query
            $allTransactionsQuery = DB::table('acc_transactions');
            
            if ($request->filled('related_type')) {
                $allTransactionsQuery->where('related_table', $request->related_type);
            } 

            $this->applyFilters($allTransactionsQuery, $request);

            // For accounting team, only show fully approved transactions
            if (auth()->check() && auth()->user()->department_id == 9) {
                $this->applyFullyApprovedFilter($allTransactionsQuery);
            }

            $allTransactions = $allTransactionsQuery->get();
    
            $queryCount++;

            // =============================
            // ✅ Pre-fetch Related Data
            // =============================
            $relatedData = [];
            $methodesData = [];
            $liMethodesData = [];
            $liCasesIdsData = [];
            $tradeMarkTicketsData = [];

            $relatedTables = $transactions->pluck('related_table')->unique()->filter();

            foreach ($relatedTables as $table) {
                $ids = $transactions->where('related_table', $table)
                    ->pluck('related_id')
                    ->unique()
                    ->filter()
                    ->toArray();

                if (empty($ids)) continue;

                try {
                    if ($table === 'trade_mark_tickets') {
                        $records = DB::table($table)
                            ->leftJoin('clients', 'clients.id', '=', $table . '.client_id')
                            ->whereIn($table . '.id', $ids)
                            ->select($table . '.*', 'clients.client_name')
                            ->get()
                            ->keyBy('id');
                    } elseif ($table === 'li_cases') {
                        $records = DB::table($table)
                            ->leftJoin('clients', 'clients.id', '=', $table . '.client_id')
                            ->leftJoin('departments', 'departments.id', '=', $table . '.department')
                            ->whereIn($table . '.id', $ids)
                            ->select($table . '.*', 'clients.client_name', 'departments.department_name')
                            ->get()
                            ->keyBy('id');
                    } else {
                        $records = DB::table($table)->whereIn('id', $ids)->get()->keyBy('id');
                    }

                    $relatedData[$table] = $records;
                    $queryCount++;

                    // ✅ methodes
                    if ($table === 'trade_mark_tickets' || $table === 'li_cases') {
                        $methodeIds = $records->pluck('methode_id')->filter()->unique()->toArray();
                        if (!empty($methodeIds)) {
                            $methodesData = DB::table('methodes')
                                ->whereIn('id', $methodeIds)
                                ->select('id', '_methode_name', 'color')
                                ->get()
                                ->keyBy('id');
                            $queryCount++;
                        }
                    }

                    // ✅ LI extra data
                    if ($table === 'li_cases') {
                        $methodeIds = $records->pluck('methode_id')->filter()->unique()->toArray();
                        if (!empty($methodeIds)) {
                            $liMethodesData = DB::table('li_methodes')
                                ->whereIn('id', $methodeIds)
                                ->select('id', '_methode_name', 'color')
                                ->get()
                                ->keyBy('id');
                            $queryCount++;
                        }

                        $caseIds = $records->pluck('id')->filter()->unique()->toArray();
                        if (!empty($caseIds)) {
                            $liCasesIdsData = DB::table('li_cases_ids')
                                ->whereIn('case_id', $caseIds)
                                ->get()
                                ->keyBy('case_id');
                            $queryCount++;

                            $tktIds = $liCasesIdsData->pluck('id_tkt')->filter()->unique()->toArray();
                            if (!empty($tktIds)) {
                                $tradeMarkTicketsData = DB::table('trade_mark_tickets')
                                    ->whereIn('id', $tktIds)
                                    ->get()
                                    ->keyBy('id');
                                $queryCount++;
                            }
                        }
                    }
                } catch (\Exception $e) {
                    \Log::warning("Failed table preload: {$table}", ['error' => $e->getMessage()]);
                }
            }

            $typeTransactionIds = $transactions->pluck('type_transactions_id')->filter()->unique()->values()->toArray();
            $transactionTypeNamesMap = [];
            if (!empty($typeTransactionIds)) {
                $transactionTypeNamesMap = DB::table('actions_type_transactions')
                    ->whereIn('id', $typeTransactionIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }

            // ✅ Attach Data
            $transactions->getCollection()->transform(function ($transaction)
            use ($relatedData, $methodesData, $liMethodesData, $liCasesIdsData, $tradeMarkTicketsData, $transactionTypeNamesMap) {

                $table = $transaction->related_table;
                $id = $transaction->related_id;

                $transaction->transaction_type_name = $transactionTypeNamesMap[$transaction->type_transactions_id] ?? null;

                $transaction->related = $relatedData[$table][$id] ?? null;

                if ($transaction->related && isset($transaction->related->methode_id)) {
                    $methodeId = $transaction->related->methode_id;

                    if (isset($methodesData[$methodeId])) {
                        $transaction->related->methode_data = $methodesData[$methodeId];
                    }

                    if ($table === 'li_cases' && isset($liMethodesData[$methodeId])) {
                        $transaction->related->methode_data = $liMethodesData[$methodeId];
                    }
                }

                if ($table === 'li_cases' && $transaction->related) {
                    $caseId = $transaction->related->id;

                    if (isset($liCasesIdsData[$caseId])) {
                        $transaction->related->li_cases_ids_data = $liCasesIdsData[$caseId];

                        $tktId = $liCasesIdsData[$caseId]->id_tkt ?? null;
                        if ($tktId && isset($tradeMarkTicketsData[$tktId])) {
                            $transaction->related->trade_mark_ticket_data = $tradeMarkTicketsData[$tktId];
                        }
                    }
                }

                return $transaction;
            });
            $transactions->getCollection()->transform(function ($transaction) {

                // ✅ Trademark Object دايمًا موجود
                $trademark = new \stdClass();
                $trademark->title = null;
                $trademark->img   = null;

                // ✅ Case لازم يكون موجود
                $case = DB::table('li_cases')
                    ->where('id', $transaction->related_id)
                    ->first();

                if (!$case) {
                    $transaction->trademark = $trademark;
                    return $transaction;
                }

                // ============================
                // ✅ Case مرتبط بـ Trademark Ticket
                // ============================
                if ($case->transrelated == 1) {

                    $trademarkid = DB::table('li_cases_ids')
                        ->where('case_id', $case->id)
                        ->first();

                    if ($trademarkid && $trademarkid->id_tkt) {

                        $trademarkdata = DB::table('trade_mark_tickets')
                            ->where('id', $trademarkid->id_tkt)
                            ->first();

                        if ($trademarkdata) {
                            $trademark->title = $trademarkdata->trademark_name ?? null;
                            $trademark->img   = $trademarkdata->img_paths ?? null;
                        }
                    }
                }

                // ============================
                // ✅ Case مرتبط بـ Opponent Trademark
                // ============================
                elseif ($case->transrelated == 2) {

                    $opponent = DB::table('li_opponent_trademarks')
                        ->where('case_id', $case->id)
                        ->whereNull('deleted_at')
                        ->first();

                    if ($opponent) {
                        $trademark->title = $opponent->opponent_name ?? null;
                        $trademark->img   = $opponent->logo_path ?? null;
                    }
                }

                // ✅ Attach trademark object
                $transaction->trademark = $trademark;

                return $transaction;
            });
            // ✅ Summary + Filters
            $summary = $this->calculateSummary($allTransactions);
            $filterOptions = $this->getFilterOptions();
        } catch (\Exception $e) {
            \Log::error("Critical error in generateBaseReport", ['error' => $e->getMessage()]);
            return back()->with('error', 'An error occurred while generating the report.');
        }

        // ✅ Export
        if ($request->has('export') && $request->export == '1') {

            return $this->exportReport($request);
        }

        if ($request->has('exportEX') && $request->exportEX == '1') {

            return $this->exportexReport($request);
        }

        if ($request->has('exportliEX') && $request->exportEX == '1') {

            return $this->exportliexReport($request);
        }
        if ($request->related_type == 'li_cases') {
            return view('acc_transactions.litigation_transaction', compact('transactions', 'summary', 'filterOptions'))
                ->with('filters', $request->all());
        } else {
            // dd($transactions);

            return view('acc_transactions.trademarks_transaction', compact('transactions', 'summary', 'filterOptions'))
                ->with('filters', $request->all());
        }
    }

    private function getFilterOptions()
    {
        return [
            'statuses' => DB::table('acc_transactions')
                ->select('status')
                ->distinct()
                ->whereNotNull('status')
                ->orderBy('status')
                ->pluck('status'),

            'countries' => DB::table('acc_transactions')
                ->select('country')
                ->distinct()
                ->orderBy('country')
                ->pluck('country'),

            'types' => DB::table('acc_transactions')
                ->select('type')
                ->distinct()
                ->orderBy('type')
                ->pluck('type'),

            'procedures' => DB::table('acc_transactions')
                ->select('procedure')
                ->distinct()
                ->orderBy('procedure')
                ->pluck('procedure'),

            'departments' => DB::table('departments')
                ->select('id', 'department_name')
                ->whereNotIn('id', [5, 6]) // Exclude departments with IDs 5 and 7
                ->distinct() // Add this line to remove duplicates
                ->orderBy('department_name')
                ->get(),

            'transactionTypes' => DB::table('actions_type_transactions')
                ->select('id', 'name')
                ->orderBy('name')
                ->get(),

            'relatedTables' => DB::table('acc_transactions')
                ->select('related_table')
                ->distinct()
                ->whereNotNull('related_table')
                ->orderBy('related_table')
                ->pluck('related_table'),

            'users' => DB::table('users')
                ->select('id', 'name')
                ->orderBy('name')
                ->get(),
        ];
    }

    /**
     * Get related records for Type filter
     * Fetches records from the selected table type
     */
    public function getRelatedRecordsByType($table)
    {
        try {
            if (!$table) {
                return collect();
            }

            // Validate that the table exists and is safe to query
            $allowedTables = [
                'clients',
                'li_clients',
                'associates',
                'trade_mark_tickets',
                'patent_tickets',
                'li_cases',
                'other_tickets',
                'legal_tickets'
            ];

            if (!in_array($table, $allowedTables)) {
                return collect();
            }

            // Check if table exists
            if (!Schema::hasTable($table)) {
                return collect();
            }

            // Get records based on table type
            switch ($table) {
                case 'clients':
                    return DB::table($table)
                        ->select('id', 'client_name as label')
                        ->whereNotNull('client_name')
                        ->orderBy('client_name')
                        ->get();

                case 'li_clients':
                    return DB::table($table)
                        ->select('id', 'client_name as label')
                        ->whereNotNull('client_name')
                        ->orderBy('client_name')
                        ->get();

                case 'associates':
                    return DB::table($table)
                        ->select('id', 'associate_name as label')
                        ->whereNotNull('associate_name')
                        ->orderBy('associate_name')
                        ->get();

                case 'trade_mark_tickets':
                    return DB::table($table)
                        ->select('id', 'aiptref as label')
                        ->whereNotNull('aiptref')
                        ->orderBy('aiptref')
                        ->get();

                case 'patent_tickets':
                    return DB::table($table)
                        ->select('id', 'aiptref as label')
                        ->whereNotNull('aiptref')
                        ->orderBy('aiptref')
                        ->get();

                case 'li_cases':
                    return DB::table($table)
                        ->select('id', 'case_number as label')
                        ->whereNotNull('case_number')
                        ->orderBy('case_number')
                        ->get();

                case 'other_tickets':
                    return DB::table($table)
                        ->select('id', 'ticket_number as label')
                        ->whereNotNull('ticket_number')
                        ->orderBy('ticket_number')
                        ->get();

                case 'legal_tickets':
                    return DB::table($table)
                        ->select('id', 'ticket_number as label')
                        ->whereNotNull('ticket_number')
                        ->orderBy('ticket_number')
                        ->get();

                default:
                    return collect();
            }
        } catch (\Exception $e) {
            \Log::error('Error in getRelatedRecordsByType: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Apply filter to show only fully approved transactions.
     * A transaction is fully approved when all roles in role_ranks have status = 'T'
     * 
     * Uses JSON_SEARCH which is compatible with MySQL 5.7+ and MariaDB 10.2.7+
     */
    private function applyFullyApprovedFilter($query)
    {
        // Always use table prefix to avoid ambiguity when joins are added later
        $roleRanksColumn = 'acc_transactions.role_ranks';

        // Filter transactions where all roles have status = 'T'
        // Using JSON_SEARCH which works with MySQL 5.7+ and MariaDB 10.2.7+
        // Strategy: 
        // 1. role_ranks must not be null and must have at least one element
        // 2. There must be no roles with status = 'F' (rejected)
        // 3. There must be no roles with status = NULL or missing status field
        // 4. All roles must have status = 'T' (we verify this by ensuring no non-'T' values exist)
        // 
        // Note: We check for 'F' and NULL explicitly, and since we know the only valid statuses
        // are 'T' (approved) and 'F' (rejected), if there are no 'F' and no NULL, then all must be 'T'
        $query->whereNotNull($roleRanksColumn)
            ->whereRaw("JSON_LENGTH({$roleRanksColumn}) > 0")
            // Check that there are no roles with status = 'F' (not approved)
            ->whereRaw("JSON_SEARCH({$roleRanksColumn}, 'one', 'F', NULL, '$[*].status') IS NULL")
            // Check that there are no roles with null or missing status
            ->whereRaw("JSON_SEARCH({$roleRanksColumn}, 'one', NULL, NULL, '$[*].status') IS NULL")

            // ->where('status',"like", '%approve%')
        ;
    }

    /**
     * Filter collection to show only fully approved transactions.
     * Used as a fallback when SQL filtering is not possible.
     */
    private function filterFullyApprovedCollection($transactions)
    {
        return $transactions->filter(function ($transaction) {
            if (!$transaction->role_ranks) {
                return false;
            }

            $roleRanks = is_array($transaction->role_ranks)
                ? $transaction->role_ranks
                : json_decode($transaction->role_ranks, true);

            if (!is_array($roleRanks) || empty($roleRanks)) {
                return false;
            }

            // Check if all roles have status = 'T'
            foreach ($roleRanks as $role) {
                if (!isset($role['status']) || $role['status'] !== 'T') {
                    return false;
                }
            }

            return true;
        });
    }

    private function applyFilters($query, Request $request)
    {
        // Check if query has joins (for export methods that join tables)
        $hasJoins = method_exists($query, 'getQuery') && count($query->getQuery()->joins ?? []) > 0;
        $prefix = $hasJoins ? 'acc_transactions.' : '';

        // Date range filters (Created Date)
        if ($request->filled('date_from')) {
            $query->whereDate($prefix . 'created_at', '>=', $request->date_from);
        }

        if ($request->filled('fillingno')) {
            $term = trim((string) $request->fillingno);
            if ($term !== '') {
                // Prefer prefix matching so DB indexes can be used.
                $like = $term . '%';

                $query->where(function ($q) use ($like) {
                    $q->whereExists(function ($sub) use ($like) {
                        $sub->selectRaw('1')
                            ->from('li_cases')
                            ->whereRaw('li_cases.id = acc_transactions.related_id')
                            ->where('acc_transactions.related_table', 'li_cases')
                            ->where('li_cases.case_number', 'like', $like)
                            ->limit(1);
                    })->orWhereExists(function ($sub) use ($like) {
                        $sub->selectRaw('1')
                            ->from('trade_mark_tickets')
                            ->whereRaw('trade_mark_tickets.id = acc_transactions.related_id')
                            ->where('acc_transactions.related_table', 'trade_mark_tickets')
                            ->where('trade_mark_tickets.filing_no', 'like', $like)
                            ->limit(1);
                    });
                });
            }
        }

        if ($request->filled('date_to')) {
            $query->whereDate($prefix . 'created_at', '<=', $request->date_to);
        }

        // Transaction date filters
        if ($request->filled('transaction_date_from')) {
            $query->whereDate($prefix . 'transaction_date', '>=', $request->transaction_date_from);
        }

        if ($request->filled('transaction_date_to')) {
            $query->whereDate($prefix . 'transaction_date', '<=', $request->transaction_date_to);
        }

        // Approval date filters (date when workflow was fully approved)
        if ($request->filled('approval_date_from')) {
            $query->whereDate($prefix . 'approval_date', '>=', $request->approval_date_from);
        }

        if ($request->filled('approval_date_to')) {
            $query->whereDate($prefix . 'approval_date', '<=', $request->approval_date_to);
        }

        // Deadline filters
        if ($request->filled('deadline_from')) {
            $query->whereDate($prefix . 'deadline', '>=', $request->deadline_from);
        }

        if ($request->filled('deadline_to')) {
            $query->whereDate($prefix . 'deadline', '<=', $request->deadline_to);
        }

        // Bill deadline filters
        if ($request->filled('bill_deadline_from')) {
            $query->whereDate($prefix . 'bill_deadline', '>=', $request->bill_deadline_from);
        }

        if ($request->filled('bill_deadline_to')) {
            $query->whereDate($prefix . 'bill_deadline', '<=', $request->bill_deadline_to);
        }

        // Multi-select filters
        if ($request->filled('statuses')) {
            $query->whereIn($prefix . 'status', $request->statuses);
        }

        if ($request->filled('countries')) {
            $query->whereIn($prefix . 'country', $request->countries);
        }

        if ($request->filled('types')) {
            $query->whereIn($prefix . 'type', $request->types);
        }

        if ($request->filled('id_types')) {
            $query->whereIn($prefix . 'id_type', $request->id_types);
        }

        if ($request->filled('procedures')) {
            $query->whereIn($prefix . 'procedure', $request->procedures);
        }

        if ($request->filled('departments')) {
            $query->whereIn($prefix . 'department_id', $request->departments);
        }

        if ($request->filled('transaction_types')) {
            $query->whereIn($prefix . 'type_transactions_id', $request->transaction_types);
        }

        if ($request->filled('related_tables')) {
            $query->whereIn($prefix . 'related_table', $request->related_tables);
        }

        // Value range filters
        if ($request->filled('value_min')) {
            $query->where($prefix . 'value', '>=', $request->value_min);
        }

        if ($request->filled('value_max')) {
            $query->where($prefix . 'value', '<=', $request->value_max);
        }

        if ($request->filled('value_usd_min')) {
            $query->where($prefix . 'value_usd', '>=', $request->value_usd_min);
        }

        if ($request->filled('value_usd_max')) {
            $query->where($prefix . 'value_usd', '<=', $request->value_usd_max);
        }

        // Text search filters
        if ($request->filled('aiptref')) {
            $query->where('aiptref', 'LIKE', '%' . $request->aiptref . '%');
        }

        if ($request->filled('clientref')) {
            $query->where('clientref', 'LIKE', '%' . $request->clientref . '%');
        }

        if ($request->filled('invoice_no')) {
            $query->where('InvoiceNo', 'LIKE', '%' . $request->invoice_no . '%');
        }

        if ($request->filled('description')) {
            $query->where('description', 'LIKE', '%' . $request->description . '%');
        }


        if ($request->filled('tmname')) {

            $like = '%' . $request->tmname . '%';

            $query->where('acc_transactions.related_table', 'trade_mark_tickets')
                ->whereExists(function ($sub) use ($like) {

                    $sub->selectRaw('1')
                        ->from('trade_mark_tickets')
                        ->whereColumn('trade_mark_tickets.id', 'acc_transactions.related_id')
                        ->where('trade_mark_tickets.trademark_name', 'like', $like);
                });
        }

        if ($request->filled('liname')) {
            $like = '%' . trim((string) $request->liname) . '%';

            $query->where('acc_transactions.related_table', 'li_cases')
                ->whereExists(function ($sub) use ($like) {
                    $sub->selectRaw('1')
                        ->from('li_cases')
                        ->whereColumn('li_cases.id', 'acc_transactions.related_id')
                        ->where('li_cases.title', 'like', $like);
                });
        }

        // Boolean filters
        if ($request->filled('has_bills')) {
            $query->where('has_bills', $request->has_bills);
        }

        // User filters - for reviewer to track who created/updated transactions
        if ($request->filled('created_by')) {
            $query->whereIn('created_by', $request->created_by);
        }

        if ($request->filled('updated_by')) {
            $query->whereIn('updated_by', $request->updated_by);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        $allowedSorts = ['created_at', 'transaction_date', 'approval_date', 'value', 'value_usd', 'deadline', 'bill_deadline', 'status', 'country', 'type'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($prefix . $sortBy, $sortOrder);
        }
    }

    /**
     * Apply filters with explicit table prefix (for queries with joins to avoid ambiguous column errors)
     */
    private function applyFiltersWithPrefix($query, Request $request, $prefix = 'acc_transactions.')
    {
        // Date range filters (Created Date)
        if ($request->filled('date_from')) {
            $query->whereDate($prefix . 'created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate($prefix . 'created_at', '<=', $request->date_to);
        }

        // Transaction date filters
        if ($request->filled('transaction_date_from')) {
            $query->whereDate($prefix . 'transaction_date', '>=', $request->transaction_date_from);
        }

        if ($request->filled('transaction_date_to')) {
            $query->whereDate($prefix . 'transaction_date', '<=', $request->transaction_date_to);
        }

        // Approval date filters (date when workflow was fully approved)
        if ($request->filled('approval_date_from')) {
            $query->whereDate($prefix . 'approval_date', '>=', $request->approval_date_from);
        }

        if ($request->filled('approval_date_to')) {
            $query->whereDate($prefix . 'approval_date', '<=', $request->approval_date_to);
        }

        // Deadline filters
        if ($request->filled('deadline_from')) {
            $query->whereDate($prefix . 'deadline', '>=', $request->deadline_from);
        }

        if ($request->filled('deadline_to')) {
            $query->whereDate($prefix . 'deadline', '<=', $request->deadline_to);
        }

        // Bill deadline filters
        if ($request->filled('bill_deadline_from')) {
            $query->whereDate($prefix . 'bill_deadline', '>=', $request->bill_deadline_from);
        }

        if ($request->filled('bill_deadline_to')) {
            $query->whereDate($prefix . 'bill_deadline', '<=', $request->bill_deadline_to);
        }

        // Multi-select filters
        if ($request->filled('statuses')) {
            $query->whereIn($prefix . 'status', $request->statuses);
        }

        if ($request->filled('countries')) {
            $query->whereIn($prefix . 'country', $request->countries);
        }

        if ($request->filled('types')) {
            $query->whereIn($prefix . 'type', $request->types);
        }

        if ($request->filled('id_types')) {
            $query->whereIn($prefix . 'id_type', $request->id_types);
        }

        if ($request->filled('procedures')) {
            $query->whereIn($prefix . 'procedure', $request->procedures);
        }

        if ($request->filled('departments')) {
            $query->whereIn($prefix . 'department_id', $request->departments);
        }

        if ($request->filled('transaction_types')) {
            $query->whereIn($prefix . 'type_transactions_id', $request->transaction_types);
        }

        if ($request->filled('related_tables')) {
            $query->whereIn($prefix . 'related_table', $request->related_tables);
        }

        // Value range filters
        if ($request->filled('value_min')) {
            $query->where($prefix . 'value', '>=', $request->value_min);
        }

        if ($request->filled('value_max')) {
            $query->where($prefix . 'value', '<=', $request->value_max);
        }

        if ($request->filled('value_usd_min')) {
            $query->where($prefix . 'value_usd', '>=', $request->value_usd_min);
        }

        if ($request->filled('value_usd_max')) {
            $query->where($prefix . 'value_usd', '<=', $request->value_usd_max);
        }

        // Text search filters
        if ($request->filled('aiptref')) {
            $query->where($prefix . 'aiptref', 'LIKE', '%' . $request->aiptref . '%');
        }

        if ($request->filled('clientref')) {
            $query->where($prefix . 'clientref', 'LIKE', '%' . $request->clientref . '%');
        }

        if ($request->filled('invoice_no')) {
            $query->where($prefix . 'InvoiceNo', 'LIKE', '%' . $request->invoice_no . '%');
        }

        if ($request->filled('description')) {
            $query->where($prefix . 'description', 'LIKE', '%' . $request->description . '%');
        }

        // Boolean filters
        if ($request->filled('has_bills')) {
            $query->where($prefix . 'has_bills', $request->has_bills);
        }

        // User filters
        if ($request->filled('created_by')) {
            $query->whereIn($prefix . 'created_by', $request->created_by);
        }

        if ($request->filled('updated_by')) {
            $query->whereIn($prefix . 'updated_by', $request->updated_by);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');

        $allowedSorts = ['created_at', 'transaction_date', 'approval_date', 'value', 'value_usd', 'deadline', 'bill_deadline', 'status', 'country', 'type'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($prefix . $sortBy, $sortOrder);
        }
    }

    private function calculateSummary($transactions)
    {
        // Add debugging
        \Log::info('Calculating summary for transactions:', ['count' => $transactions->count()]);

        // Calculate additional metrics
        $maxValueUsd = $transactions->max('value_usd');
        $minValueUsd = $transactions->min('value_usd');

        // Calculate pending and completed values
        $pendingTransactions = $transactions->where('status', 'pending');
        $completedTransactions = $transactions->where('status', 'completed');
        $pendingValueUsd = $pendingTransactions->sum('value_usd');
        $completedValueUsd = $completedTransactions->sum('value_usd');

        // Calculate completion rate
        $completionRate = $transactions->count() > 0 ? $completedTransactions->count() / $transactions->count() : 0;

        // Calculate average processing time (simplified - using created_at to deadline)
        $avgProcessingDays = 0;
        $transactionsWithDeadline = $transactions->whereNotNull('deadline');
        if ($transactionsWithDeadline->count() > 0) {
            $totalDays = $transactionsWithDeadline->sum(function ($transaction) {
                $created = Carbon::parse($transaction->created_at);
                $deadline = Carbon::parse($transaction->deadline);
                return (int) $created->diffInDays($deadline, false);
            });
            $avgProcessingDays = round($totalDays / $transactionsWithDeadline->count());
        }

        // Calculate on-time delivery rate
        $onTimeRate = 0;
        if ($transactionsWithDeadline->count() > 0) {
            $onTimeCount = $transactionsWithDeadline->filter(function ($transaction) {
                $deadline = Carbon::parse($transaction->deadline);
                $now = Carbon::now();
                return $now->lte($deadline);
            })->count();
            $onTimeRate = $onTimeCount / $transactionsWithDeadline->count();
        }

        // Calculate efficiency score (combination of completion rate and on-time rate)
        $efficiencyScore = ($completionRate + $onTimeRate) / 2;

        // Calculate risk metrics
        $highRiskCount = $transactions->where('value_usd', '>', 10000)->count(); // Transactions over $10k
        $complianceScore = 0.95; // Placeholder - could be calculated based on various factors

        // Calculate pending approvals
        $pendingApprovals = $transactions->where('status', 'pending')->count();

        // Calculate overdue items
        $overdueCount = $transactionsWithDeadline->filter(function ($transaction) {
            $deadline = Carbon::parse($transaction->deadline);
            $now = Carbon::now();
            return $now->gt($deadline);
        })->count();

        // Calculate time-based metrics
        $now = Carbon::now();
        $thisMonthCount = $transactions->filter(function ($transaction) use ($now) {
            $created = Carbon::parse($transaction->created_at);
            return $created->month === $now->month && $created->year === $now->year;
        })->count();

        $lastMonthCount = $transactions->filter(function ($transaction) use ($now) {
            $created = Carbon::parse($transaction->created_at);
            $lastMonth = $now->copy()->subMonth();
            return $created->month === $lastMonth->month && $created->year === $lastMonth->year;
        })->count();

        $thisQuarterCount = $transactions->filter(function ($transaction) use ($now) {
            $created = Carbon::parse($transaction->created_at);
            $quarter = ceil($now->month / 3);
            $createdQuarter = ceil($created->month / 3);
            return $createdQuarter === $quarter && $created->year === $now->year;
        })->count();

        $thisYearCount = $transactions->filter(function ($transaction) use ($now) {
            $created = Carbon::parse($transaction->created_at);
            return $created->year === $now->year;
        })->count();

        $summary = [
            'total_count' => $transactions->count(),
            'total_value' => $transactions->sum('value'),
            'total_value_usd' => $transactions->sum('value_usd'),
            'avg_value' => $transactions->avg('value'),
            'avg_value_usd' => $transactions->avg('value_usd'),

            // Enhanced financial metrics
            'max_value_usd' => $maxValueUsd,
            'min_value_usd' => $minValueUsd,
            'pending_value_usd' => $pendingValueUsd,
            'completed_value_usd' => $completedValueUsd,

            // Performance metrics
            'completion_rate' => $completionRate,
            'avg_processing_days' => $avgProcessingDays,
            'on_time_rate' => $onTimeRate,
            'efficiency_score' => $efficiencyScore,

            // Risk & compliance metrics
            'high_risk_count' => $highRiskCount,
            'compliance_score' => $complianceScore,
            'pending_approvals' => $pendingApprovals,
            'overdue_count' => $overdueCount,

            // Time-based analytics
            'this_month_count' => $thisMonthCount,
            'last_month_count' => $lastMonthCount,
            'this_quarter_count' => $thisQuarterCount,
            'this_year_count' => $thisYearCount,

            // Breakdowns
            'status_breakdown' => $transactions->groupBy('status')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_value' => $group->sum('value'),
                    'total_value_usd' => $group->sum('value_usd'),
                ];
            })->toArray(),
            'country_breakdown' => $transactions->groupBy('country')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_value' => $group->sum('value'),
                    'total_value_usd' => $group->sum('value_usd'),
                ];
            })->toArray(),
            'type_breakdown' => $transactions->groupBy('type')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_value' => $group->sum('value'),
                    'total_value_usd' => $group->sum('value_usd'),
                ];
            })->toArray(),
            'procedure_breakdown' => $transactions->groupBy('procedure')->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_value' => $group->sum('value'),
                    'total_value_usd' => $group->sum('value_usd'),
                ];
            })->toArray(),
            'time_series' => $transactions->groupBy(function ($transaction) {
                return Carbon::parse($transaction->created_at)->format('Y-m');
            })->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_value' => $group->sum('value'),
                    'total_value_usd' => $group->sum('value_usd'),
                ];
            })->toArray()
        ];

        // Log the enhanced summary structure
        \Log::info('Enhanced summary generated:', [
            'total_count' => $summary['total_count'],
            'financial_metrics' => [
                'max_value_usd' => $summary['max_value_usd'],
                'min_value_usd' => $summary['min_value_usd'],
                'pending_value_usd' => $summary['pending_value_usd'],
                'completed_value_usd' => $summary['completed_value_usd']
            ],
            'performance_metrics' => [
                'completion_rate' => $summary['completion_rate'],
                'efficiency_score' => $summary['efficiency_score']
            ],
            'risk_metrics' => [
                'high_risk_count' => $summary['high_risk_count'],
                'overdue_count' => $summary['overdue_count']
            ],
            'time_analytics' => [
                'this_month_count' => $summary['this_month_count'],
                'this_year_count' => $summary['this_year_count']
            ]
        ]);

        return $summary;
    }

    /**
     * Clean and sanitize text data for CSV export
     * This helps with Arabic text and special characters
     */
    private function cleanForCSV($text)
    {
        if (empty($text)) {
            return '';
        }

        // Convert to string if not already
        $text = (string) $text;

        // Remove any null bytes or control characters that could break CSV
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        // Normalize line breaks
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Remove multiple spaces
        $text = preg_replace('/\s+/', ' ', $text);

        // Trim whitespace
        $text = trim($text);

        return $text;
    }


    public function exportReport(Request $request)
    {
        try {
            \Log::info('=== EXPORT REPORT STARTED ===', ['timestamp' => now()]);

            // Set PHP environment for better Arabic support
            setlocale(LC_ALL, 'ar_AE.utf8', 'ar_SA.utf8', 'ar.utf8');

            $query = DB::table('acc_transactions');
            $this->applyFilters($query, $request);

            // For accounting team (department_id == 9), only show fully approved transactions
            if (auth()->check() && auth()->user()->department_id == 9) {
                $this->applyFullyApprovedFilter($query);
            }

            $transactions = $query->get();

            \Log::info('Found transactions for export', ['count' => $transactions->count()]);

            // Create Excel file with proper Arabic support
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // CRITICAL: Configure Excel for Arabic text display
            $sheet->setRightToLeft(true);

            // Configure spreadsheet for proper Arabic text handling
            $spreadsheet->getProperties()->setTitle('Transaction Report');
            $spreadsheet->getProperties()->setSubject('Financial Transactions Export');
            $spreadsheet->getProperties()->setCreator('AIPT System');
            $spreadsheet->getProperties()->setLastModifiedBy('AIPT System');

            // Set default font to support Arabic - use a font that handles Arabic well
            $spreadsheet->getDefaultStyle()->getFont()->setName('Arial Unicode MS');
            $spreadsheet->getDefaultStyle()->getFont()->setSize(11);

            // Set headers
            $headers = [
                'A1' => 'AIPT Ref',
                'B1' => 'Client Ref',
                'C1' => 'Procedure',
                'D1' => 'Logo',
                'E1' => 'TM Name',
                'F1' => 'Class',
                'G1' => 'Filing no./Registration No.',
                'H1' => 'Status',
                'I1' => 'Country',
                'J1' => 'Transaction Belongs [Client/Associate]',
                'K1' => 'Official Fees (USD)',
                'L1' => 'Invoice No',
                'M1' => 'Deadline',
                'N1' => 'Created'
            ];

            foreach ($headers as $cell => $value) {
                $sheet->setCellValue($cell, $value);
                $sheet->getStyle($cell)->getFont()->setBold(true);
                $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            // Set column widths
            $sheet->getColumnDimension('A')->setWidth(15);
            $sheet->getColumnDimension('B')->setWidth(15);
            $sheet->getColumnDimension('C')->setWidth(25);
            $sheet->getColumnDimension('D')->setWidth(20);
            $sheet->getColumnDimension('E')->setWidth(30);
            $sheet->getColumnDimension('F')->setWidth(10);
            $sheet->getColumnDimension('G')->setWidth(25);
            $sheet->getColumnDimension('H')->setWidth(15);
            $sheet->getColumnDimension('I')->setWidth(15);
            $sheet->getColumnDimension('J')->setWidth(35);
            $sheet->getColumnDimension('K')->setWidth(15);
            $sheet->getColumnDimension('L')->setWidth(15);
            $sheet->getColumnDimension('M')->setWidth(15);
            $sheet->getColumnDimension('N')->setWidth(15);

            $row = 2;

            foreach ($transactions as $transaction) {
                try {
                    // Initialize default values
                    $tmName = 'N/A';
                    $class = 'N/A';
                    $filingRegNo = 'N/A';
                    $statusName = 'N/A';
                    $logoPath = 'N/A';
                    $transactionBelongs = $transaction->type . ' [' . $transaction->id_type . ']';

                    // Get related data based on table type
                    if ($transaction->related_table == 'trade_mark_tickets') {
                        $related = DB::table($transaction->related_table)
                            ->where('id', (int) $transaction->related_id)
                            ->first();

                        if ($related) {
                            $tmName = $related->trademark_name ?? 'N/A';
                            $class = $related->class ?? 'N/A';
                            $filingRegNo = ($related->filing_no ?? '') . '/' . ($related->register_no ?? '');

                            // Debug: Log raw trademark name from database
                            if (preg_match('/[\x{0600}-\x{06FF}]/u', $tmName)) {
                                \Log::info('Raw trademark name from database', [
                                    'aiptref' => $transaction->aiptref,
                                    'trademark_name' => $tmName,
                                    'raw_bytes' => bin2hex($tmName),
                                    'encoding' => mb_detect_encoding($tmName)
                                ]);
                            }

                            // Get logo path for trademarks
                            if (isset($related->img_paths) && $related->img_paths) {
                                $logoPath = $related->img_paths;
                            }

                            // Get method/status
                            $methode = DB::table('methodes')
                                ->where('id', $related->methode_id)
                                ->select('_methode_name')
                                ->first();
                            $statusName = $methode->_methode_name ?? 'N/A';
                        }

                        // Get client/associate name
                        if ($transaction->type && $transaction->id_type) {
                            $relatedType = DB::table($transaction->type)
                                ->where('id', $transaction->id_type)
                                ->first();
                            if ($relatedType) {
                                $values = array_values((array) $relatedType);
                                $secondColumn = $values[1] ?? $transaction->id_type;
                                $transactionBelongs = $transaction->type . ' [' . $secondColumn . ']';
                            }
                        }
                    } elseif ($transaction->related_table == 'li_cases') {
                        $related = DB::table($transaction->related_table)
                            ->where('id', (int) $transaction->related_id)
                            ->first();

                        if ($related) {
                            $li_cases_ids = DB::table('li_cases_ids')
                                ->where('case_id', (int) $related->id)
                                ->first();

                            if ($li_cases_ids) {
                                $relatedTM = DB::table('trade_mark_tickets')
                                    ->where('id', (int) $li_cases_ids->id_tkt)
                                    ->first();

                                if ($relatedTM) {
                                    $tmName = $relatedTM->trademark_name ?? 'N/A';
                                    $class = $relatedTM->class ?? 'N/A';
                                    $filingRegNo = ($relatedTM->filing_no ?? '') . '/' . ($relatedTM->register_no ?? '');
                                    if (isset($relatedTM->img_paths) && $relatedTM->img_paths) {
                                        $logoPath = $relatedTM->img_paths;
                                    }
                                } else {
                                    $filingRegNo = $related->filing_date ?? 'N/A';
                                    if (isset($related->img_path) && $related->img_path) {
                                        $logoPath = $related->img_path;
                                    }
                                }
                            } else {
                                $filingRegNo = $related->filing_date ?? 'N/A';
                                if (isset($related->img_path) && $related->img_path) {
                                    $logoPath = $related->img_path;
                                }
                            }

                            // Get litigation method/status
                            $methode = DB::table('li_methodes')
                                ->where('id', $related->methode_id)
                                ->select('_methode_name')
                                ->first();
                            $statusName = $methode->_methode_name ?? 'N/A';
                        }

                        // Get client/associate name
                        if ($transaction->type && $transaction->id_type) {
                            $tableType = str_replace('li_', '', $transaction->type);
                            $relatedType = DB::table($tableType)
                                ->where('id', $transaction->id_type)
                                ->first();
                            if ($relatedType) {
                                $values = array_values((array) $relatedType);
                                $secondColumn = $values[1] ?? $transaction->id_type;
                                $transactionBelongs = $transaction->type . ' [' . $secondColumn . ']';
                            }
                        }
                    } elseif ($transaction->related_table == 'pt_patent_tkts') {
                        $related = DB::table($transaction->related_table)
                            ->where('id', (int) $transaction->related_id)
                            ->first();

                        if ($related) {
                            $tmName = $related->patent_name ?? 'N/A';
                            $class = 'N/A';
                            $filingRegNo = $related->filing_date ?? 'N/A';
                            if (isset($related->img_path) && $related->img_path) {
                                $logoPath = $related->img_path;
                            }

                            // Get patent method/status
                            $methode = DB::table('pt_methodes')
                                ->where('id', $related->methode_id)
                                ->select('methode_name')
                                ->first();
                            $statusName = $methode->methode_name ?? 'N/A';
                        }

                        // Get client/associate name
                        if ($transaction->type && $transaction->id_type) {
                            $tableType = str_replace('pt_', '', $transaction->type);
                            $relatedType = DB::table($tableType)
                                ->where('id', $transaction->id_type)
                                ->first();
                            if ($relatedType) {
                                $values = array_values((array) $relatedType);
                                $secondColumn = $values[1] ?? $transaction->id_type;
                                $transactionBelongs = $transaction->type . ' [' . $secondColumn . ']';
                            }
                        }
                    }

                    // Format dates
                    $deadline = $transaction->deadline ? date('Y-m-d', strtotime($transaction->deadline)) : '-';
                    $created = date('Y-m-d', strtotime($transaction->created_at));

                    // Clean and process text data with improved Arabic handling
                    $cleanAiptref = $this->cleanText($transaction->aiptref ?? '');
                    $cleanClientref = $this->cleanText($transaction->clientref ?? '');
                    $cleanProcedure = $this->cleanText($transaction->procedure ?? '');
                    // DIRECT FIX: Don't process Arabic text at all - use it exactly as-is
                    $cleanTmName = $tmName;
                    $cleanClass = $this->cleanText($class);
                    $cleanFilingRegNo = $this->cleanText($filingRegNo);
                    $cleanStatusName = $this->cleanText($statusName);
                    $cleanCountry = $this->cleanText($transaction->country ?? '');
                    $cleanTransactionBelongs = $this->cleanText($transactionBelongs);
                    $cleanInvoiceNo = $this->cleanText($transaction->InvoiceNo ?? '');

                    // Add data to Excel
                    $sheet->setCellValueExplicit('A' . $row, $cleanAiptref, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('B' . $row, $cleanClientref, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('C' . $row, $cleanProcedure, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('E' . $row, $cleanTmName, DataType::TYPE_STRING);

                    // CRITICAL: Apply RTL formatting specifically to Arabic trademark name
                    $sheet->getStyle('E' . $row)->applyFromArray([
                        'font' => [
                            'name' => 'Arial Unicode MS',
                            'size' => 12
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_RIGHT,
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                            'readingOrder' => 2  // RTL reading order
                        ]
                    ]);
                    $sheet->setCellValueExplicit('F' . $row, $cleanClass, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('G' . $row, $cleanFilingRegNo, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('H' . $row, $cleanStatusName, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('I' . $row, $cleanCountry, DataType::TYPE_STRING);
                    $sheet->setCellValueExplicit('J' . $row, $cleanTransactionBelongs, DataType::TYPE_STRING);
                    $sheet->setCellValue('K' . $row, number_format($transaction->value_usd ?? 0, 2));
                    $sheet->setCellValueExplicit('L' . $row, $cleanInvoiceNo, DataType::TYPE_STRING);
                    $sheet->setCellValue('M' . $row, $deadline);
                    $sheet->setCellValue('N' . $row, $created);

                    // Set proper alignment for Arabic text
                    $arabicColumns = ['A', 'B', 'C', 'E', 'F', 'G', 'H', 'I', 'J', 'L'];
                    foreach ($arabicColumns as $col) {
                        $cellValue = $sheet->getCell($col . $row)->getValue();
                        if (preg_match('/[\x{0600}-\x{06FF}]/u', $cellValue)) {
                            $sheet->getStyle($col . $row)
                                ->getAlignment()
                                ->setHorizontal(Alignment::HORIZONTAL_RIGHT)
                                ->setVertical(Alignment::VERTICAL_CENTER)
                                ->setWrapText(true);

                            // Set font specifically for Arabic cells
                            $sheet->getStyle($col . $row)
                                ->getFont()
                                ->setName('Arial Unicode MS')
                                ->setSize(11);
                        }
                    }

                    // Add logo image if exists
                    if ($logoPath !== 'N/A' && !empty($logoPath)) {
                        $this->addImageToExcel($sheet, $logoPath, 'D' . $row, $row);
                    }

                    $row++;
                } catch (\Exception $e) {
                    \Log::error('Error processing transaction for Excel: ' . $e->getMessage(), [
                        'transaction_id' => $transaction->id ?? 'unknown',
                        'error' => $e->getMessage()
                    ]);

                    // Add error row
                    $sheet->setCellValue('A' . $row, $transaction->aiptref ?? 'ERROR');
                    $sheet->setCellValue('B' . $row, $transaction->clientref ?? 'ERROR');
                    $sheet->setCellValue('C' . $row, 'ERROR: ' . $e->getMessage());
                    $sheet->setCellValue('E' . $row, 'ERROR');
                    $sheet->setCellValue('F' . $row, 'ERROR');
                    $sheet->setCellValue('G' . $row, 'ERROR');
                    $sheet->setCellValue('H' . $row, 'ERROR');
                    $sheet->setCellValue('I' . $row, $transaction->country ?? 'ERROR');
                    $sheet->setCellValue('J' . $row, 'ERROR');
                    $sheet->setCellValue('K' . $row, 'ERROR');
                    $sheet->setCellValue('L' . $row, 'ERROR');
                    $sheet->setCellValue('M' . $row, 'ERROR');
                    $sheet->setCellValue('N' . $row, 'ERROR');

                    $row++;
                }
            }

            // Auto-size columns with exceptions
            foreach (range('A', 'N') as $col) {
                if ($col !== 'D') { // Keep column D (Logo) fixed width for images
                    $sheet->getColumnDimension($col)->setAutoSize(true);
                }
            }

            // Set fixed width for logo column D
            $sheet->getColumnDimension('D')->setWidth(20);

            // Create Excel file
            $filename = 'transaction_report_' . date('Y-m-d_H-i-s') . '.xlsx';
            $writer = new Xlsx($spreadsheet);

            // Save to temporary file
            $tempFile = storage_path('app/temp_' . $filename);
            $writer->save($tempFile);

            \Log::info('Excel file created successfully', ['filename' => $filename, 'size' => filesize($tempFile)]);

            // Return Excel file as download
            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            \Log::error('Excel Export Error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            return back()->with('error', 'Export failed: ' . $e->getMessage());
        }
    }

    // public function exportexReport(Request $request)
    // {
    //     try {

    //         // ✅ نفس كويري الفلترة بالضبط
    //         $query = DB::table('acc_transactions')
    //             ->where('related_table', 'trade_mark_tickets');

    //         // ✅ تطبيق الفلاتر القادمة من الفورم
    //         $this->applyFilters($query, $request);

    //         // ✅ الآن سيطبع النتائج المُفلترة فقط
    //         $transactions = $query->get();

    //         $spreadsheet = new Spreadsheet();
    //         $sheet = $spreadsheet->getActiveSheet();

    //         // ✅ Title
    //         $sheet->mergeCells('A1:M1');
    //         $sheet->setCellValue('A1', 'Trademark Invoicing Tracker');
    //         $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    //         $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');
    //         $sheet->getStyle('A1')->getFill()->setFillType('solid')->getStartColor()->setRGB('FFFF00');

    //         // ✅ Date
    //         $sheet->mergeCells('A2:M2');
    //         $sheet->setCellValue('A2', 'DATE: ' . now()->format('d/m/Y'));

    //         // ✅ Headers
    //         $headers = [
    //             'A4' => 'AIPT Reference',
    //             'B4' => 'Client Reference',
    //             'C4' => 'Procedure',
    //             'D4' => 'Trademark Logo',
    //             'E4' => 'Trademark Name',
    //             'F4' => 'Class',
    //             'G4' => 'Filing / Reg. No.',
    //             'H4' => 'Applicant Name',
    //             'I4' => 'Client Name',
    //             'J4' => 'Country',
    //             'K4' => 'Official Fees',
    //             'L4' => 'Attorney Fees',
    //             'M4' => 'Invoice Number',
    //         ];

    //         foreach ($headers as $cell => $text) {
    //             $sheet->setCellValue($cell, $text);
    //             $sheet->getStyle($cell)->getFont()->setBold(true);
    //             $sheet->getStyle($cell)->getAlignment()->setHorizontal('center');
    //             $sheet->getStyle($cell)->getFill()->setFillType('solid')->getStartColor()->setRGB('BFEFFF');
    //         }

    //         $row = 5;

    //         foreach ($transactions as $transaction) {

    //             $tm = DB::table('trade_mark_tickets')
    //                 ->where('id', $transaction->related_id)
    //                 ->first();

    //             $client = DB::table('clients')
    //                 ->where('id', $transaction->id_type)
    //                 ->first();

    //             $sheet->setCellValue("A$row", $transaction->aiptref);
    //             $sheet->setCellValue("B$row", $transaction->clientref);
    //             $sheet->setCellValue("C$row", $transaction->procedure);
    //             $sheet->setCellValue("E$row", $tm->trademark_name ?? '');
    //             $sheet->setCellValue("F$row", $tm->class ?? '');
    //             $sheet->setCellValue("G$row", ($tm->filing_no ?? '') . ' / ' . ($tm->register_no ?? ''));
    //             $sheet->setCellValue("H$row", $tm->applicant_name ?? '');
    //             $sheet->setCellValue("I$row", $client->name ?? '');
    //             $sheet->setCellValue("J$row", $transaction->country);
    //             $sheet->setCellValue("K$row", $transaction->value_usd . '' . $transaction->currency);
    //             $sheet->setCellValue("L$row", $transaction->attorney_fees ?? 0);
    //             $sheet->setCellValue("M$row", $transaction->InvoiceNo);

    //             // ✅ Insert Logo Image
    //             if ($tm && !empty($tm->img_paths)) {
    //                 $logoPath = public_path('TradeMarksLogo/' . $tm->img_paths);

    //                 if (file_exists($logoPath)) {
    //                     $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
    //                     $drawing->setPath($logoPath);
    //                     $drawing->setCoordinates("D$row");
    //                     $drawing->setHeight(50);
    //                     $drawing->setWorksheet($sheet);

    //                     $sheet->getRowDimension($row)->setRowHeight(60);
    //                 }
    //             }


    //             $row++;
    //         }

    //         foreach (range('A', 'M') as $col) {
    //             $sheet->getColumnDimension($col)->setAutoSize(true);
    //         }

    //         $filename = 'trademark_invoice_' . now()->format('Ymd_His') . '.xlsx';
    //         $writer = new Xlsx($spreadsheet);

    //         $tempPath = storage_path("app/$filename");
    //         $writer->save($tempPath);

    //         return response()->download($tempPath, $filename)->deleteFileAfterSend(true);
    //     } catch (\Exception $e) {
    //         return back()->with('error', $e->getMessage());
    //     }
    // }
    // public function exportexReport(Request $request)

    //     return Excel::download(
    //         new TrademarkInvoiceExport($request),
    //         'trademark_invoice_' . now()->format('Ymd_His') . '.xlsx'
    //     );
    // }

    public function exportexReport(Request $request)
    {
        $filters = $request->all();
        $selectedColumns = [];

        if ($request->has('selected_columns')) {
            $selectedColumns = explode(',', $request->input('selected_columns'));
            // تحويل من string لرقم
            $selectedColumns = array_map('intval', $selectedColumns);
        }

        return Excel::download(
            new TrademarkInvoiceExport($filters, $selectedColumns),
            'trademark_invoice_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function exportliexReport(Request $request)
    {
        try {

            $query = DB::table('acc_transactions')
                ->where('acc_transactions.related_table', 'li_cases');

            // Apply Filters
            $this->applyFilters($query, $request);

            // Accounting Department فقط Approved
            if (auth()->check() && auth()->user()->department_id == 9) {
                $this->applyFullyApprovedFilter($query);
            }

            $transactions = $query->get();

            if ($transactions->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No transactions found matching the selected filters.'
                ], 404);
            }

            // Procedures Names
            $typeIds = $transactions->pluck('type_transactions_id')->filter()->unique()->values();
            $typeNames = [];
            if ($typeIds->isNotEmpty()) {
                $typeNames = DB::table('actions_type_transactions')
                    ->whereIn('id', $typeIds)
                    ->pluck('name', 'id')
                    ->toArray();
            }

            // Spreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            $sheet->mergeCells('A1:T1');
            $sheet->setCellValue('A1', 'Litigation Invoicing Tracker');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(18);
            $sheet->getStyle('A1')->getAlignment()->setHorizontal('center');

            $sheet->mergeCells('A2:T2');
            $sheet->setCellValue('A2', 'DATE: ' . now()->format('d/m/Y'));

            // Headers
            $headers = [
                'A4' => 'AIPT Reference',
                'B4' => 'Client Reference',
                'C4' => 'Procedure',
                'D4' => 'Case Logo',
                'E4' => 'Case Title',
                'F4' => 'Trademark Logo',
                'G4' => 'Trademark Name',
                'H4' => 'Opponent Trademark Name',
                'I4' => 'Opponent Trademark Logo',
                'J4' => 'Class',
                'K4' => 'Filing no./Registration No',
                'L4' => 'Applicant Name',
                'M4' => 'Client Name',
                'N4' => 'Country',
                'O4' => 'Official Fees',
                'P4' => 'Attorney Fees',
                'Q4' => 'Invoice Number',
                'R4' => 'Transaction Date',
                'S4' => 'Approval Date',
                'T4' => 'Created At',
            ];

            foreach ($headers as $cell => $text) {
                $sheet->setCellValue($cell, $text);
                $sheet->getStyle($cell)->getFont()->setBold(true);
                $sheet->getStyle($cell)->getAlignment()->setHorizontal('center');
            }

            $row = 5;

            foreach ($transactions as $transaction) {

                // Case
                $case = DB::table('li_cases')->where('id', $transaction->related_id)->first();
                if (!$case) continue;

                // Trademark
                $tmid = DB::table('li_cases_ids')
                    ->where('case_id', $case->id)
                    ->where('type', 2)
                    ->first();

                $tm = null;
                $applicant = null;
                if ($tmid && $tmid->id_tkt) {
                    $tm = DB::table('trade_mark_tickets')->where('id', $tmid->id_tkt)->first();
                    if ($tm && $tm->applicant_id) {
                        $applicant = DB::table('applicants')->where('id', $tm->applicant_id)->first();
                    }
                }

                // Client
                $client = DB::table('li_clients')->where('id', $case->client_id)->first();

                // Opponent Trademarks
                $opponents = DB::table('li_opponent_trademarks')
                    ->where('case_id', $case->id)
                    ->whereNull('deleted_at')
                    ->get();

                $opponentNames = $opponents->pluck('opponent_name')->implode(', ');
                $opponentLogos = $opponents->pluck('logo_path')->filter()->toArray();

                // Fill cells
                $sheet->setCellValue("A$row", $transaction->aiptref ?? '');
                $sheet->setCellValue("B$row", $transaction->clientref ?? '');
                $sheet->setCellValue("C$row", $typeNames[$transaction->type_transactions_id] ?? 'N/A');
                $sheet->setCellValue("E$row", $case->title ?? '');
                $sheet->setCellValue("G$row", $tm->trademark_name ?? '');
                $sheet->setCellValue("J$row", $tm->class ?? '');
                $sheet->setCellValue("K$row", $case->case_number ?? ($tm->filing_no ?? ''));
                $sheet->setCellValue("L$row", $applicant->name ?? '');
                $sheet->setCellValue("M$row", $client->client_name ?? '');
                $sheet->setCellValue("N$row", $transaction->country ?? '');
                $sheet->setCellValue("O$row", $transaction->official_fees ?? '');
                $sheet->setCellValue("P$row", $transaction->attorney_fees ?? '');
                $sheet->setCellValue("Q$row", $transaction->InvoiceNo ?? $transaction->invoice_no ?? '');
                $sheet->setCellValue("H$row", $opponentNames);
                $sheet->setCellValue("R$row", $transaction->transaction_date ? \Carbon\Carbon::parse($transaction->transaction_date)->format('d/m/Y') : '');
                $sheet->setCellValue("S$row", $transaction->approval_date ? \Carbon\Carbon::parse($transaction->approval_date)->format('d/m/Y') : '');
                $sheet->setCellValue("T$row", $transaction->created_at ? \Carbon\Carbon::parse($transaction->created_at)->format('d/m/Y H:i') : '');

                // Case Logo
                if (!empty($case->img_path)) {
                    $path = public_path("Public/Li_files_logos/" . $case->img_path);
                    if (file_exists($path)) {
                        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                        $drawing->setPath($path);
                        $drawing->setCoordinates("D$row");
                        $drawing->setHeight(45);
                        $drawing->setWorksheet($sheet);
                        $sheet->getRowDimension($row)->setRowHeight(55);
                    }
                }

                // Trademark Logo
                if ($tm && !empty($tm->img)) {
                    $path = public_path("Public/TradeMarksLogo/" . $tm->img);
                    if (file_exists($path)) {
                        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                        $drawing->setPath($path);
                        $drawing->setCoordinates("F$row");
                        $drawing->setHeight(45);
                        $drawing->setWorksheet($sheet);
                        $sheet->getRowDimension($row)->setRowHeight(55);
                    }
                }

                // Opponent Logos
                $logoCol = "I";
                $logoRow = $row;
                foreach ($opponentLogos as $logo) {
                    $path = public_path("Public/OpponentImages/" . $logo);
                    if (file_exists($path)) {
                        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
                        $drawing->setPath($path);
                        $drawing->setCoordinates($logoCol . $logoRow);
                        $drawing->setHeight(45);
                        $drawing->setWorksheet($sheet);
                        $sheet->getRowDimension($logoRow)->setRowHeight(55);
                        $logoRow++;
                    }
                }

                $row++;
            }

            foreach (range('A', 'T') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $filename = 'Litigation_Invoice_' . now()->format('Ymd_His') . '.xlsx';
            $path = storage_path("app/$filename");

            $writer = new Xlsx($spreadsheet);
            $writer->save($path);

            return response()->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            \Log::error('Export LI Report Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Export failed: ' . $e->getMessage(),
            ], 500);
        }
    }



// public function exportexReport(Request $request)
// {
//     try {
//         \Log::info('=== EXPORT TM ONLY (ENGLISH) STARTED ===', ['timestamp' => now()]);

//         // ✅ جلب اسم العلامة فقط
//         $trademarks = DB::table('trade_mark_tickets')
//             ->select('trademark_name')
//             ->whereNotNull('trademark_name')
//             ->get();

//         \Log::info('Found TM records', ['count' => $trademarks->count()]);

//         $spreadsheet = new Spreadsheet();
//         $sheet = $spreadsheet->getActiveSheet();

//         // ✅ إعداد إنجليزي طبيعي (LTR تلقائي)
//         $spreadsheet->getDefaultStyle()
//             ->getFont()
//             ->setName('Calibri')
//             ->setSize(11);

//         // ✅ Header
//         $sheet->setCellValue('A1', 'TM Name');
//         $sheet->getStyle('A1')->getFont()->setBold(true);
//         $sheet->getStyle('A1')->getAlignment()
//             ->setHorizontal(Alignment::HORIZONTAL_CENTER);

//         $sheet->getColumnDimension('A')->setWidth(50);

//         $row = 2;

//         foreach ($trademarks as $tm) {

//             // ✅ إدخال الاسم بدون أي معالجة
//             $sheet->setCellValueExplicit(
//                 'A' . $row,
//                 $tm->trademark_name,
//                 DataType::TYPE_STRING
//             );

//             // ✅ محاذاة إنجليزية عادية
//             $sheet->getStyle('A' . $row)->getAlignment()
//                 ->setHorizontal(Alignment::HORIZONTAL_LEFT)
//                 ->setVertical(Alignment::VERTICAL_CENTER);

//             $row++;
//         }

//         // ✅ إنشاء الملف
//         $filename = 'tm_names_' . date('Y-m-d_H-i-s') . '.xlsx';
//         $writer = new Xlsx($spreadsheet);

//         $tempFile = storage_path('app/' . $filename);
//         $writer->save($tempFile);

//         return response()->download($tempFile, $filename, [
//             'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
//             'Content-Disposition' => 'attachment; filename="' . $filename . '"',
//         ])->deleteFileAfterSend(true);

//     } catch (\Exception $e) {
//         \Log::error('TM Export Error: ' . $e->getMessage());
//         return back()->with('error', 'TM Export failed: ' . $e->getMessage());
//     }
// }

    /**
     * Clean and properly encode text for Excel export
     */


    /**
     * Fix broken Arabic text that appears reversed or separated
     */
    private function fixArabicText($text)
    {
        // Remove any RTL marks that might interfere
        $text = preg_replace('/[\x{200E}\x{200F}\x{202A}\x{202B}\x{202C}\x{202D}\x{202E}]/u', '', $text);

        // Ensure proper UTF-8 encoding
        $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');

        // Clean only problematic control characters
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        // Direct string replacements for the specific broken patterns we see
        $replacements = [
            'هيرك فلا' => 'الفكرية',
            'هي ك ل م ل ل' => 'للملكية',
            'ن اش ي ط ع ل ا' => 'العطيشان',
            'ةيركفلا' => 'الفكرية',
            'ةيكلملل' => 'للملكية',
            'ناشيطعلا' => 'العطيشان'
        ];

        foreach ($replacements as $broken => $fixed) {
            $text = str_replace($broken, $fixed, $text);
        }

        \Log::info('Arabic text fixed', [
            'original' => $text,
            'cleaned' => $text
        ]);

        return $text;
    }




    /**
     * Add image to Excel sheet with multiple path attempts
     */
    private function addImageToExcel($sheet, $logoPath, $coordinate, $row)
    {
        try {
            $possiblePaths = [
                // Try as URL first - download and use
                'https://www.aipterp.com/public/TradeMarksLogo/' . $logoPath,
                // Try local server paths
                '/home/aipter5/public_html/public/TradeMarksLogo/' . $logoPath,
                '/home/aipter5/public_html/public/TradeMarksLogo/' . basename($logoPath),
                // Try Laravel public path variations
                public_path('TradeMarksLogo/' . $logoPath),
                public_path('TradeMarksLogo/' . basename($logoPath)),
                // Current project path
                '/home/aipter5/AIPT/public/TradeMarksLogo/' . $logoPath,
                '/home/aipter5/AIPT/public/TradeMarksLogo/' . basename($logoPath),
            ];

            $imageAdded = false;

            foreach ($possiblePaths as $path) {
                try {
                    // If it's a URL, download it first
                    if (filter_var($path, FILTER_VALIDATE_URL)) {
                        $tempImagePath = $this->downloadImage($path, $row);
                        if ($tempImagePath && file_exists($tempImagePath)) {
                            $this->insertImageToSheet($sheet, $tempImagePath, $coordinate, $row);
                            $imageAdded = true;
                            break;
                        }
                    } elseif (file_exists($path)) {
                        $this->insertImageToSheet($sheet, $path, $coordinate, $row);
                        $imageAdded = true;
                        break;
                    }
                } catch (\Exception $e) {
                    \Log::warning('Failed to add image from path: ' . $path, ['error' => $e->getMessage()]);
                    continue;
                }
            }

            if (!$imageAdded) {
                \Log::warning('Could not find logo file in any location', [
                    'original_path' => $logoPath,
                    'tried_paths' => $possiblePaths
                ]);
            }
        } catch (\Exception $e) {
            \Log::error('Error in addImageToExcel', [
                'logoPath' => $logoPath,
                'coordinate' => $coordinate,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Download image from URL to temporary file
     */
    private function downloadImage($url, $row)
    {
        try {
            $context = stream_context_create([
                'http' => [
                    'timeout' => 10,
                    'user_agent' => 'Mozilla/5.0 (compatible; Excel Export)',
                ]
            ]);

            $imageData = file_get_contents($url, false, $context);

            if ($imageData === false) {
                return false;
            }

            $extension = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
            if (empty($extension)) {
                $extension = 'jpg'; // Default extension
            }

            $tempPath = storage_path('app/temp_logo_' . $row . '_' . time() . '.' . $extension);

            if (file_put_contents($tempPath, $imageData) !== false) {
                return $tempPath;
            }
        } catch (\Exception $e) {
            \Log::error('Error downloading image: ' . $e->getMessage(), ['url' => $url]);
        }

        return false;
    }

    /**
     * Insert image into Excel sheet
     */
    private function insertImageToSheet($sheet, $imagePath, $coordinate, $row)
    {
        $drawing = new Drawing();
        $drawing->setName('Logo_' . $row);
        $drawing->setDescription('Logo for row ' . $row);
        $drawing->setPath($imagePath);

        // Set image size
        $drawing->setHeight(80);
        $drawing->setWidth(80);

        // Set position
        $drawing->setCoordinates($coordinate);
        $drawing->setWorksheet($sheet);

        // Adjust row height to accommodate image
        $sheet->getRowDimension($row)->setRowHeight(60);

        \Log::info('Image added to Excel successfully', [
            'row' => $row,
            'path' => $imagePath,
            'coordinate' => $coordinate
        ]);
    }


    /**
     * Clean and properly encode text for Excel export with better Arabic handling
     */
    private function cleanText($text)
    {
        if (empty($text) || $text === 'N/A') {
            return $text;
        }

        // Convert to string if not already
        $text = (string) $text;

        // Log original text if it contains Arabic
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
            \Log::info('cleanText - Processing Arabic text', [
                'original' => $text,
                'length' => mb_strlen($text),
                'encoding' => mb_detect_encoding($text)
            ]);
        }

        // Ensure proper UTF-8 encoding
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        // Clean any problematic characters (preserve Arabic characters)
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        // Normalize Arabic text
        $text = $this->normalizeArabicText($text);

        // Log final result if it was Arabic
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
            \Log::info('cleanText - Final result', [
                'final' => $text,
                'changed' => $text !== $text
            ]);
        }

        return $text;
    }

    /**
     * Normalize Arabic text for proper display in Excel
     */
    private function normalizeArabicText($text)
    {
        if (!preg_match('/[\x{0600}-\x{06FF}]/u', $text)) {
            return $text;
        }

        $originalText = $text;

        // Remove any RTL/LTR marks that might interfere
        $text = preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}]/u', '', $text);

        // The Arabic text in the database is already correct!
        // No need for replacements since data like "العطيشان للملكيه الفكريه" is proper Arabic
        // Just ensure proper formatting for Excel
        $replacementsMade = [];

        // Fix spaces around Arabic text (common issue)
        $text = preg_replace('/\s+([\x{0600}-\x{06FF}])/u', '$1', $text);
        $text = preg_replace('/([\x{0600}-\x{06FF}])\s+/u', '$1', $text);

        // Log what happened
        if ($originalText !== $text || !empty($replacementsMade)) {
            \Log::info('normalizeArabicText - Processing', [
                'original' => $originalText,
                'final' => $text,
                'replacements_made' => $replacementsMade,
                'changed' => $originalText !== $text
            ]);
        }

        return $text;
    }

    /**
     * FINAL TEST: Arabic text with proper bidirectional handling
     */
    public function testArabicExcel()
    {
        try {
            \Log::info('=== TESTING ARABIC WITH BIDIRECTIONAL TEXT HANDLING ===');

            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Test the actual database text
            $dbText = DB::table('trade_mark_tickets')
                ->where('trademark_name', 'LIKE', '%العطيشان%')
                ->value('trademark_name');

            \Log::info('Raw database text analysis', [
                'text' => $dbText,
                'length' => mb_strlen($dbText),
                'encoding' => mb_detect_encoding($dbText),
                'hex' => bin2hex($dbText),
                'chars' => array_map('bin2hex', mb_str_split($dbText))
            ]);

            // Set headers
            $sheet->setCellValue('A1', 'Test Method');
            $sheet->setCellValue('B1', 'Arabic Text Result');

            // Test 1: Raw database text (no processing)
            $sheet->setCellValue('A2', '1. Raw DB Text');
            $sheet->setCellValue('B2', $dbText);

            // Test 2: Remove our problematic processing
            $sheet->setCellValue('A3', '2. Skip normalizeArabicText');
            $textWithoutNormalize = $this->cleanTextWithoutNormalize($dbText);
            $sheet->setCellValue('B3', $textWithoutNormalize);

            // Test 3: Just UTF-8 validation
            $sheet->setCellValue('A4', '3. UTF-8 Only');
            $utf8Only = mb_check_encoding($dbText, 'UTF-8') ? $dbText : mb_convert_encoding($dbText, 'UTF-8');
            $sheet->setCellValue('B4', $utf8Only);

            // Test 4: Add explicit spaces between words
            $sheet->setCellValue('A5', '4. Force Word Spaces');
            $withSpaces = $this->forceArabicSpaces($dbText);
            $sheet->setCellValue('B5', $withSpaces);

            // Test 5: Character by character analysis
            $sheet->setCellValue('A6', '5. Character Analysis');
            $analyzed = $this->analyzeArabicChars($dbText);
            $sheet->setCellValue('B6', $analyzed);

            \Log::info('Test results prepared', [
                'raw' => $dbText,
                'without_normalize' => $textWithoutNormalize,
                'utf8_only' => $utf8Only,
                'with_spaces' => $withSpaces,
                'analyzed' => $analyzed
            ]);

            // Apply Arabic styling to all test cells
            foreach ([2, 3, 4, 5, 6] as $row) {
                $sheet->getStyle('B' . $row)->applyFromArray([
                    'font' => [
                        'name' => 'Arial Unicode MS',
                        'size' => 16
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true
                    ]
                ]);
                $sheet->getRowDimension($row)->setRowHeight(30);
            }

            // Set column widths
            $sheet->getColumnDimension('A')->setWidth(25);
            $sheet->getColumnDimension('B')->setWidth(50);

            // Create and save Excel file
            $filename = 'arabic_bidirectional_test_' . date('Y-m-d_H-i-s') . '.xlsx';
            $writer = new Xlsx($spreadsheet);
            $tempFile = storage_path('app/' . $filename);
            $writer->save($tempFile);

            \Log::info('Bidirectional test file created', [
                'filename' => $filename,
                'size' => filesize($tempFile)
            ]);

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"'
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            \Log::error('Bidirectional test failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json(['error' => 'Test failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Clean text without the problematic normalizeArabicText method
     */
    private function cleanTextWithoutNormalize($text)
    {
        if (empty($text)) {
            return '';
        }

        // Only basic UTF-8 validation and cleanup
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        }

        // Remove only control characters, keep spaces
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);

        return trim($text);
    }

    /**
     * Force proper spaces between Arabic words
     */
    private function forceArabicSpaces($text)
    {
        // Split by existing spaces and rejoin with explicit spaces
        $words = explode(' ', $text);
        return implode(' ', array_filter($words));
    }

    /**
     * Analyze Arabic characters for debugging
     */
    private function analyzeArabicChars($text)
    {
        $chars = mb_str_split($text);
        $result = '';

        foreach ($chars as $char) {
            if ($char === ' ') {
                $result .= '[SPACE]';
            } else {
                $result .= $char;
            }
        }

        return $result;
    }

    public function getTransactionDetails($id)
    {
        $transaction = DB::table('acc_transactions')
            ->leftJoin('departments', 'acc_transactions.department_id', '=', 'departments.id')
            ->leftJoin('actions_type_transactions', 'acc_transactions.type_transactions_id', '=', 'actions_type_transactions.id')
            ->leftJoin('users as creator', 'acc_transactions.created_by', '=', 'creator.id')
            ->select(
                'acc_transactions.*',
                'departments.name as department_name',
                'actions_type_transactions.name as transaction_type_name',
                'creator.name as created_by_name'
            )
            ->where('acc_transactions.id', $id)
            ->first();

        if (!$transaction) {
            return response()->json(['error' => 'Transaction not found'], 404);
        }

        // Return HTML for modal
        return view('reports.transaction-details', compact('transaction'))->render();
    }

    /**
     * Toggle has_bills status for a transaction
     */
    public function toggleHasBill(Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user || !$user->canToggleTransactionBill()) {
                \Log::warning('Unauthorized attempt to toggle Bill Issued status', [
                    'user_id' => $user->id ?? 'not_authenticated',
                    'department_id' => $user->department_id ?? 'unknown',
                    'transaction_id' => $request->transaction_id ?? 'unknown'
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. You do not have permission to modify Bill Issued status.'
                ], 403);
            }

            // Debug logging
            \Log::info('Toggle Has Bill request received', [
                'request_data' => $request->all(),
                'user_id' => $user->id ?? 'not_authenticated',
                'department_id' => $user->department_id
            ]);

            $request->validate([
                'transaction_id' => 'required|integer|exists:acc_transactions,id',
                'has_bills' => 'required|boolean'
            ]);

            $transaction = AccTransaction::findOrFail($request->transaction_id);
            $oldStatus = $transaction->has_bills;

            \Log::info('Before update', [
                'transaction_id' => $transaction->id,
                'old_has_bills' => $oldStatus,
                'new_has_bills' => $request->has_bills
            ]);

            $transaction->has_bills = $request->has_bills;
            $result = $transaction->save();

            \Log::info('After update', [
                'transaction_id' => $transaction->id,
                'save_result' => $result,
                'current_has_bills' => $transaction->has_bills,
                'fresh_has_bills' => $transaction->fresh()->has_bills
            ]);

            // Create a comment record for the change
            $statusText = $transaction->has_bills ? 'Yes' : 'No';
            $oldStatusText = $oldStatus ? 'Yes' : 'No';

            AccTransactionsComments::create([
                'comment' => "Bill Issued status changed from '{$oldStatusText}' to '{$statusText}'",
                'status' => 'Bill Status Updated',
                'file_path' => null,
                'added_by' => auth()->user()->id ?? 1,
                'related_TKT' => $transaction->id,
                'created_at' => now()
            ]);

            // Log the action
            \Log::info('Transaction Bill Issued status updated', [
                'transaction_id' => $transaction->id,
                'old_status' => $oldStatus,
                'new_status' => $transaction->has_bills,
                'updated_by' => auth()->user()->id ?? 'unknown',
                'updated_at' => now()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bill Issued status updated successfully',
                'data' => [
                    'transaction_id' => $transaction->id,
                    'has_bills' => $transaction->has_bills
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Failed to toggle Bill Issued status', [
                'transaction_id' => $request->transaction_id ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update Bill Issued status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get transactions pending approval for current user's role
     */
    public function getPendingTransactionsForRole(Request $request)
    {
        $user = auth()->user();
        $roleId = $user->role_id;

        // Get all transactions
        $query = AccTransaction::query();

        // Apply filters if provided
        // if ($request->filled('search')) {
        //     $searchTerm = $request->search;
        //     $query->where(function ($q) use ($searchTerm) {
        //         $q->where('aiptref', 'like', "%$searchTerm%")
        //             ->orWhere('clientref', 'like', "%$searchTerm%")
        //             ->orWhere('procedure', 'like', "%$searchTerm%")
        //               ->orWhere('filing_no', 'like', "%$searchTerm%")
        //                 ->orWhere('line_no', 'like', "%$searchTerm%");
        //     });
        // }
        if ($request->filled('search')) {
            $searchTerm = $request->search;

            $query->where(function ($q) use ($searchTerm) {

                $q->where('aiptref', 'like', "%$searchTerm%")
                    ->orWhere('clientref', 'like', "%$searchTerm%")
                    ->orWhere('procedure', 'like', "%$searchTerm%")


                    // ✅ TradeMark filing_date
                    ->orWhere(function ($sub) use ($searchTerm) {
                        $sub->where('related_table', 'trade_mark_tickets')
                            ->whereExists(function ($q2) use ($searchTerm) {
                                $q2->select(DB::raw(1))
                                    ->from('trade_mark_tickets')
                                    ->whereColumn('trade_mark_tickets.id', 'acc_transactions.related_id')
                                    ->where('filing_date', 'like', "%$searchTerm%");
                            });
                    })

                    // ✅ LI Cases
                    ->orWhere(function ($sub) use ($searchTerm) {
                        $sub->where('related_table', 'li_cases')
                            ->whereExists(function ($q2) use ($searchTerm) {
                                $q2->select(DB::raw(1))
                                    ->from('li_cases')
                                    ->whereColumn('li_cases.id', 'acc_transactions.related_id')
                                    ->where('case_number', 'like', "%$searchTerm%");
                            });
                    })

                    // ✅ Patent filing_date
                    ->orWhere(function ($sub) use ($searchTerm) {
                        $sub->where('related_table', 'pt_patent_tkts')
                            ->whereExists(function ($q2) use ($searchTerm) {
                                $q2->select(DB::raw(1))
                                    ->from('pt_country_details_tkts')
                                    ->whereColumn('pt_country_details_tkts.table_id', 'acc_transactions.related_id')
                                    ->where('table_type', 'pt_patent_tkts')
                                    ->where('filing_date', 'like', "%$searchTerm%");
                            });
                    });
            });
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Filter by country
        if ($request->filled('country')) {
            $query->where('country', $request->country);
        }

        // Filter by transaction type
        if ($request->filled('transaction_type')) {
            $query->where('type_transactions_id', $request->transaction_type);
        }

        // Filter by creation date range
        if ($request->filled('created_from')) {
            $query->whereDate('created_at', '>=', $request->created_from);
        }

        if ($request->filled('created_to')) {
            $query->whereDate('created_at', '<=', $request->created_to);
        }

        $allTransactions = $query->get();

        // Filter transactions where current user's role is in the current step (first unapproved step)
        $roleNamesForFilter = DB::table('roles')->pluck('name', 'id')->toArray();
        $pendingTransactions = $allTransactions->filter(function ($transaction) use ($roleId, $roleNamesForFilter) {
            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            if (!is_array($roles) || empty($roles)) return false;

            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesForFilter);
            // No current step = all steps done
            if ($built['current_step_index'] === null) return false;
            // User can approve if their role is in the current step
            if ((int) $roleId === 72) {
                // ده View Only → يشوف المعاملات لكن مش ضمن صلاحية الموافقة
                return true;
            }
            return in_array((int) $roleId, $built['current_step_role_ids'], true);
        })->values();

        $trademarksDeptId = Department::whereRaw('LOWER(TRIM(department_name)) = ?', ['trademarks'])->value('id');
        $userInTrademarksDept = $trademarksDeptId && (int) $user->department_id === (int) $trademarksDeptId;
        $showTrademarkFilingColumns = $userInTrademarksDept
            || $pendingTransactions->contains(function ($t) use ($trademarksDeptId) {
                if (($t->related_table ?? '') === 'trade_mark_tickets') {
                    return true;
                }
                return $trademarksDeptId
                    && isset($t->department_id)
                    && (int) $t->department_id === (int) $trademarksDeptId;
            });

        // Load related data for each transaction
        $roleNames = DB::table('roles')->pluck('name', 'id');
        $pendingTransactions->transform(function ($transaction) use ($roleId, $roleNames) {
            // Load related data based on table type
            $relatedData = DB::table($transaction->related_table)->where('id', $transaction->related_id)->first();

            if ($relatedData) {
                if ($transaction->related_table === 'trade_mark_tickets') {
                    $transaction->reference = $relatedData->aiptref ?? 'N/A';
                    $transaction->trademark_name = $relatedData->trademark_name ?? 'N/A';
                    $transaction->logo_path = $relatedData->img_paths ?? '';
                    $transaction->filing_date = $relatedData->filing_date ?? null;
                    $transaction->tm_filing_no = $relatedData->filing_no ?? null;
                    $transaction->tm_register_no = $relatedData->register_no ?? null;

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('countries')->where('id', $relatedData->country_id)->first();
                        $transaction->country = $country->country_name ?? 'N/A';
                    }
                } elseif ($transaction->related_table === 'li_cases') {
                    $transaction->reference = $relatedData->aiptref ?? 'N/A';
                    $transaction->trademark_name = $relatedData->title ?? 'N/A';
                    $transaction->logo_path = $relatedData->img_path ?? '';
                    $transaction->filing_date = $relatedData->case_number ?? null;

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('li_countries')->where('id', $relatedData->country_id)->first();
                        $transaction->country = $country->name ?? 'N/A';
                    }
                } elseif ($transaction->related_table === 'pt_patent_tkts') {
                    $transaction->reference = $relatedData->aipt_ref ?? 'N/A';
                    $transaction->trademark_name = $relatedData->patent_name ?? 'N/A';
                    $transaction->logo_path = $relatedData->img_path ?? '';
                    $filingNos = DB::table('pt_country_details_tkts')
                        ->where('table_type', 'pt_patent_tkts')
                        ->where('table_id', $transaction->related_id)
                        ->whereNotNull('filing_date')
                        ->where('filing_date', '!=', '')
                        ->pluck('filing_date');
                    $transaction->filing_no = $filingNos->isNotEmpty() ? $filingNos->implode(', ') : null;

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('countries')->where('id', $relatedData->country_id)->first();
                        $transaction->country = $country->country_name ?? 'N/A';
                    }
                }
            }

            if (empty($transaction->filing_date)) {
                $transaction->filing_date = null;
            }

            // Load transaction type
            $typeTransactions = DB::table('actions_type_transactions')->where('id', $transaction->type_transactions_id)->first();
            $transaction->transaction_type_name = $typeTransactions->name ?? 'N/A';

            // Build approval sequence (steps grouped by rank)
            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            $roles = $roles ?? [];
            $roleNamesMap = $roleNames->toArray();
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesMap);
            $stepsWithCurrent = collect($built['steps'])->map(function ($step, $idx) use ($built) {
                $step['is_current'] = ($idx === $built['current_step_index']);
                return $step;
            })->values()->all();
            $transaction->approval_sequence = $stepsWithCurrent;
            $transaction->approval_index = $built['current_step_index'];
            $transaction->approval_current_step_role_ids = $built['current_step_role_ids'];
            $transaction->is_current_step = in_array($roleId, $built['current_step_role_ids'], true);

            return $transaction;
        });

        // Paginate results
        $page = $request->input('page', 1);
        $perPage = 10;
        $total = $pendingTransactions->count();

        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $pendingTransactions->forPage($page, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => url()->current(), 'query' => $request->query()]
        );

        $transactionTypes = ActionsTypeTransaction::orderBy('name')->get(['id', 'name']);

        return view('acc_transactions.role-approvals', [
            'transactions' => $paginated,
            'roleId' => $roleId,
            'roleName' => $roleNames[$roleId] ?? 'Unknown Role',
            'transactionTypes' => $transactionTypes,
            'showTrademarkFilingColumns' => $showTrademarkFilingColumns,
        ]);
    }

    /**
     * Get transactions that are waiting for other roles (not current user's role)
     */
    public function getWaitingTransactions(Request $request)
    {
        $user = auth()->user();
        $roleId = $user->role_id;

        // Get all transactions
        $query = AccTransaction::query();

        // Apply filters if provided
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('aiptref', 'like', "%$searchTerm%")
                    ->orWhere('clientref', 'like', "%$searchTerm%")
                    ->orWhere('country', 'like', "%$searchTerm%")
                    ->orWhere('procedure', 'like', "%$searchTerm%");
            });
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('related_table')) {
            $query->where('related_table', $request->related_table);
        }

        $allTransactions = $query->get();

        // Filter: show if user's role is not in the chain, or user's step is already done (waiting for later steps)
        $roleNamesForFilter = DB::table('roles')->pluck('name', 'id')->toArray();
        $waitingTransactions = $allTransactions->filter(function ($transaction) use ($roleId, $roleNamesForFilter) {
            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            if (!is_array($roles) || empty($roles)) return false;

            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesForFilter);
            $roleIdInt = (int) $roleId;
            $inCurrentStep = in_array($roleIdInt, $built['current_step_role_ids'], true);
            // If user is in the current step, this is "pending" for them, not "waiting"
            if ($inCurrentStep) return false;
            // User is not in current step: either not in chain, or their step is done -> waiting
            return true;
        })->values();

        // Load related data for each transaction
        $roleNames = DB::table('roles')->pluck('name', 'id');
        $waitingTransactions->transform(function ($transaction) use ($roleId, $roleNames) {
            // Load related data based on table type
            $relatedData = DB::table($transaction->related_table)->where('id', $transaction->related_id)->first();

            if ($relatedData) {
                if ($transaction->related_table === 'trade_mark_tickets') {
                    $transaction->reference = $relatedData->aiptref ?? 'N/A';
                    $transaction->trademark_name = $relatedData->trademark_name ?? 'N/A';
                    $transaction->logo_path = $relatedData->img_paths ?? '';

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('countries')->where('id', $relatedData->country_id)->first();
                        $transaction->country = $country->country_name ?? 'N/A';
                    }
                } elseif ($transaction->related_table === 'li_cases') {
                    $transaction->reference = $relatedData->aiptref ?? 'N/A';
                    $transaction->trademark_name = $relatedData->title ?? 'N/A';
                    $transaction->logo_path = $relatedData->img_path ?? '';

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('li_countries')->where('id', $relatedData->country_id)->first();
                        $transaction->country = $country->name ?? 'N/A';
                    }
                } elseif ($transaction->related_table === 'pt_patent_tkts') {
                    $transaction->reference = $relatedData->aipt_ref ?? 'N/A';
                    $transaction->trademark_name = $relatedData->patent_name ?? 'N/A';
                    $transaction->logo_path = $relatedData->img_path ?? '';

                    if (isset($relatedData->country_id)) {
                        $country = DB::table('countries')->where('id', $relatedData->country_id)->first();
                        $transaction->country = $country->country_name ?? 'N/A';
                    }
                }
            }

            // Load transaction type
            $typeTransactions = DB::table('actions_type_transactions')->where('id', $transaction->type_transactions_id)->first();
            $transaction->transaction_type_name = $typeTransactions->name ?? 'N/A';

            // Build approval sequence (steps grouped by rank)
            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            $roles = $roles ?? [];
            $roleNamesMap = $roleNames->toArray();
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesMap);
            $stepsWithCurrent = collect($built['steps'])->map(function ($step, $idx) use ($built) {
                $step['is_current'] = ($idx === $built['current_step_index']);
                return $step;
            })->values()->all();
            $transaction->approval_sequence = $stepsWithCurrent;
            $transaction->approval_index = $built['current_step_index'];

            return $transaction;
        });

        // Paginate results
        $page = $request->input('page', 1);
        $perPage = 10;
        $total = $waitingTransactions->count();

        $paginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $waitingTransactions->forPage($page, $perPage),
            $total,
            $perPage,
            $page,
            ['path' => url()->current(), 'query' => $request->query()]
        );

        return view('acc_transactions.role-waiting', [
            'transactions' => $paginated,
            'roleId' => $roleId,
            'roleName' => $roleNames[$roleId] ?? 'Unknown Role'
        ]);
    }

    /**
     * Show role-based transaction dashboard
     */
    public function getRoleDashboard(Request $request)
    {
        $user = auth()->user();
        $roleId = $user->role_id;
        $roleNames = DB::table('roles')->pluck('name', 'id');
        $roleName = $roleNames[$roleId] ?? 'Unknown Role';

        // Get pending count (current user's role is in the current step)
        $roleNamesForFilter = $roleNames->toArray();
        $allTransactions = AccTransaction::all();
        $pendingCount = $allTransactions->filter(function ($transaction) use ($roleId, $roleNamesForFilter) {
            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            if (!is_array($roles) || empty($roles)) return false;
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesForFilter);
            if ($built['current_step_index'] === null) return false;
            return in_array((int) $roleId, $built['current_step_role_ids'], true);
        })->count();

        // Get waiting count (user is in chain but their step is not current - waiting for others)
        $waitingCount = $allTransactions->filter(function ($transaction) use ($roleId, $roleNamesForFilter) {
            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            if (!is_array($roles) || empty($roles)) return false;
            $roleIdInt = (int) $roleId;
            $userInChain = collect($roles)->contains('role_id', $roleIdInt);
            if (!$userInChain) return false;
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesForFilter);
            if ($built['current_step_index'] === null) return false;
            return !in_array($roleIdInt, $built['current_step_role_ids'], true);
        })->count();

        // Get completed count (all steps approved)
        $completedCount = $allTransactions->filter(function ($transaction) {
            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            return is_array($roles) && $this->isRoleRanksFullyApproved($roles);
        })->count();

        // Get overdue count
        $overdueCount = $allTransactions->filter(function ($transaction) {
            if (!$transaction->deadline) return false;
            return \Carbon\Carbon::parse($transaction->deadline)->isPast();
        })->count();

        // Get recent transactions (last 10)
        $recentTransactions = AccTransaction::with('transactionType')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();

        // Transform recent transactions
        $roleNamesMap = $roleNames->toArray();
        $recentTransactions->transform(function ($transaction) use ($roleNamesMap) {
            // Load transaction type
            $typeTransactions = DB::table('actions_type_transactions')->where('id', $transaction->type_transactions_id)->first();
            $transaction->transaction_type_name = $typeTransactions->name ?? 'N/A';

            $roles = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            $roles = $roles ?? [];
            $built = $this->buildApprovalStepsFromRoleRanks($roles, $roleNamesMap);
            $stepsWithCurrent = collect($built['steps'])->map(function ($step, $idx) use ($built) {
                $step['is_current'] = ($idx === $built['current_step_index']);
                return $step;
            })->values()->all();
            $transaction->approval_sequence = $stepsWithCurrent;
            $transaction->approval_index = $built['current_step_index'];

            return $transaction;
        });

        return view('acc_transactions.role-dashboard', [
            'roleId' => $roleId,
            'roleName' => $roleName,
            'pendingCount' => $pendingCount,
            'waitingCount' => $waitingCount,
            'completedCount' => $completedCount,
            'overdueCount' => $overdueCount,
            'recentTransactions' => $recentTransactions
        ]);
    }

    /**
     * Fetch current currency exchange rates from external API
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function fetchCurrencies()
    {
        try {
            \Log::info('Fetching currencies from API...');
            $response = Http::get('https://open.er-api.com/v6/latest/USD');
            \Log::info('API Response status: ' . $response->status());

            if ($response->successful()) {
                $json = $response->json();
                \Log::info('API Response received successfully');

                if (isset($json['rates'])) {
                    return response()->json([
                        'success' => true,
                        'base' => 'USD',
                        'rates' => $json['rates']
                    ]);
                }
            }

            \Log::error('Failed to fetch rates. Response: ' . $response->body());
            return response()->json([
                'error' => 'Failed to fetch rates',
                'details' => $response->body()
            ], 500);
        } catch (\Exception $e) {
            \Log::error('Exception in fetchCurrencies: ' . $e->getMessage());
            return response()->json([
                'error' => 'Server error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
