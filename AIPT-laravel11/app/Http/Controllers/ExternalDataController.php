<?php

namespace App\Http\Controllers;

use App\Models\Applicant;
use App\Models\Associate;
use App\Models\Client;
use App\Models\Country;
use App\Models\Department;
use App\Models\Methode;
use App\Models\Procedure;
use App\Models\TrademarkClass;
use App\Models\TypeClient;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExternalDataController extends Controller
{
    use ApiResponseTrait;

    /**
     * Valid source keys and their labels.
     */
    private const SOURCES = [
        // ── Clients ──
        'all'                     => 'All Clients (Consolidated)',
        'trademark_clients'       => 'Trademark Clients',
        'litigation_clients'      => 'Litigation Clients',
        'patent_clients'          => 'Patent Clients',
        'accounting_clients'      => 'Accounting Clients',
        // ── Core Reference ──
        'countries'               => 'Countries',
        'associates'              => 'Associates',
        'applicants'              => 'Applicants',
        'client_types'            => 'Client Types',
        'departments'             => 'Departments',
        'categories'              => 'Categories',
        // ── Trademark ──
        'procedures'              => 'Procedures',
        'trademark_classes'       => 'Trademark Classes',
        'methodes'                => 'Methodes (Statuses)',
        'trade_mark_tickets'      => 'Trademark Tickets',
        'trademark_ticket_histories' => 'Trademark Ticket Histories',
        'nice_classifications'    => 'NICE Classifications',
        'products_recognisers'    => 'Products & Recognisers',
        // ── Patent ──
        'patent_tickets'          => 'Patent Tickets',
        'patent_ticket_histories' => 'Patent Ticket Histories',
        'patent_ticket_details'   => 'Patent Ticket Details',
        // ── Accounting / Transactions ──
        'acc_transactions'        => 'Accounting Transactions',
        'actions_type_transactions' => 'Transaction Action Types',
        // ── Secretary ──
        'sec_tickets'             => 'Secretary Tickets',
        // ── Other ──
        'other_tickets'           => 'Other Tickets',
        'contacts'                => 'Contacts',
        'meetings'                => 'Meetings',
        'messages'                => 'Messages',
        'notifications'           => 'Notifications',
        'requirements'            => 'Requirements',
        'audit_logs'              => 'Audit Logs',
        'users'                   => 'Users',
        'system_updates'          => 'System Updates',
        'access_control_ips'      => 'Access Control IPs',
    ];

    /**
     * GET /api/external/data?source=...
     */
    public function index(Request $request): JsonResponse
    {
        $source = $request->query('source', 'all');

        if (!array_key_exists($source, self::SOURCES)) {
            return $this->badRequestResponse(
                'Invalid source. Valid values: ' . implode(', ', array_keys(self::SOURCES))
            );
        }

        $data = match ($source) {
            'all'                        => $this->allClients(),
            'trademark_clients'          => $this->trademarkClients(),
            'litigation_clients'         => $this->litigationClients(),
            'patent_clients'             => $this->patentClients(),
            'accounting_clients'         => $this->accountingClients(),
            'countries'                  => $this->countries(),
            'associates'                 => $this->associates(),
            'applicants'                 => $this->applicants(),
            'client_types'               => $this->clientTypes(),
            'departments'                => $this->departments(),
            'categories'                 => $this->categories(),
            'procedures'                 => $this->procedures(),
            'trademark_classes'          => $this->trademarkClasses(),
            'methodes'                   => $this->methodes(),
            'trade_mark_tickets'         => $this->tradeMarkTickets(),
            'trademark_ticket_histories' => $this->trademarkTicketHistories(),
            'nice_classifications'       => $this->niceClassifications(),
            'products_recognisers'       => $this->productsRecognisers(),
            'patent_tickets'             => $this->patentTickets(),
            'patent_ticket_histories'    => $this->patentTicketHistories(),
            'patent_ticket_details'      => $this->patentTicketDetails(),
            'acc_transactions'           => $this->accTransactions(),
            'actions_type_transactions'  => $this->actionsTypeTransactions(),
            'sec_tickets'                => $this->secTickets(),
            'other_tickets'              => $this->otherTickets(),
            'contacts'                   => $this->contacts(),
            'meetings'                   => $this->meetings(),
            'messages'                   => $this->messages(),
            'notifications'              => $this->notifications(),
            'requirements'               => $this->requirements(),
            'audit_logs'                 => $this->auditLogs(),
            'users'                      => $this->users(),
            'system_updates'             => $this->systemUpdates(),
            'access_control_ips'         => $this->accessControlIps(),
        };

        return $this->successResponse($data, self::SOURCES[$source] . ' retrieved successfully');
    }

    /**
     * GET /api/external/sources — returns available dropdown options.
     */
    public function sources(): JsonResponse
    {
        $list = [];
        foreach (self::SOURCES as $key => $label) {
            $list[] = ['key' => $key, 'label' => $label];
        }

        return $this->successResponse($list, 'Available sources');
    }

    /**
     * GET /api/external/clients — legacy endpoint (READMES.md format).
     */
    public function clients(): JsonResponse
    {
        $rows = DB::select(<<<'SQL'
            SELECT id, client_name, department
            FROM (
                SELECT id, client_name, 'Accounting' AS department
                FROM clients WHERE deleted_at IS NULL AND client_name IS NOT NULL AND TRIM(client_name) <> ''
                UNION ALL
                SELECT id, client_name, 'Litigation' AS department
                FROM li_clients WHERE deleted_at IS NULL AND client_name IS NOT NULL AND TRIM(client_name) <> ''
                UNION ALL
                SELECT id, client_name, 'Patent' AS department
                FROM pt_clients WHERE client_name IS NOT NULL AND TRIM(client_name) <> ''
            ) AS sources
            ORDER BY client_name
        SQL);

        $grouped = [];
        foreach ($rows as $row) {
            $key = mb_strtolower(trim($row->client_name));
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['client_name' => $row->client_name, 'departments' => []];
            }
            $grouped[$key]['departments'][] = ['department' => $row->department, 'id' => $row->id];
        }

        $data = array_values(array_map(function ($group) {
            $group['is_duplicate'] = count($group['departments']) > 1;
            return $group;
        }, $grouped));

        return $this->successResponse($data, 'Clients retrieved successfully');
    }

    // ─── CLIENT SOURCES ──────────────────────────────────────────────

    private function allClients(): array
    {
        $rows = DB::select(<<<'SQL'
            SELECT MIN(id) AS id, MIN(client_name) AS client_name, department, COUNT(*) > 1 AS is_duplicate
            FROM (
                SELECT id, client_name, 'Trademark' AS department FROM clients WHERE deleted_at IS NULL AND client_name IS NOT NULL AND TRIM(client_name) <> ''
                UNION ALL
                SELECT id, client_name, 'Litigation' AS department FROM li_clients WHERE deleted_at IS NULL AND client_name IS NOT NULL AND TRIM(client_name) <> ''
                UNION ALL
                SELECT id, client_name, 'Patent' AS department FROM pt_clients WHERE client_name IS NOT NULL AND TRIM(client_name) <> ''
                UNION ALL
                SELECT id, name AS client_name, 'Accounting' AS department FROM acc_clients WHERE deleted_at IS NULL AND name IS NOT NULL AND TRIM(name) <> ''
            ) AS sources
            GROUP BY LOWER(TRIM(client_name)), department ORDER BY client_name
        SQL);

        return array_map(fn ($r) => [
            'id' => $r->id, 'client_name' => $r->client_name,
            'department' => $r->department, 'is_duplicate' => (bool) $r->is_duplicate,
        ], $rows);
    }

    private function trademarkClients(): array
    {
        return Client::query()
            ->select('id', 'client_name', 'country_id', 'type_clients_id', 'associate_id', 'code', 'added_by', 'created_at')
            ->with(['country:id,country_name', 'typeClient:id,type_client_name'])
            ->whereNull('deleted_at')->orderBy('client_name')->get()
            ->map(fn ($c) => [
                'id' => $c->id, 'client_name' => $c->client_name,
                'country' => $c->country?->country_name, 'type' => $c->typeClient?->type_client_name,
                'code' => $c->code, 'created_at' => $c->created_at?->toDateTimeString(),
            ])->all();
    }

    private function litigationClients(): array
    {
        return DB::table('li_clients')
            ->leftJoin('li_countries', 'li_clients.country_id', '=', 'li_countries.id')
            ->leftJoin('li_client_types', 'li_clients.type_clients_id', '=', 'li_client_types.id')
            ->select('li_clients.id', 'li_clients.client_name', 'li_clients.email',
                'li_countries.country_name as country', 'li_client_types.type_client_name as type', 'li_clients.created_at')
            ->whereNull('li_clients.deleted_at')->orderBy('li_clients.client_name')->get()->all();
    }

    private function patentClients(): array
    {
        return DB::table('pt_clients')
            ->leftJoin('pt_countries', 'pt_clients.country_id', '=', 'pt_countries.id')
            ->leftJoin('pt_client_types', 'pt_clients.type_clients_id', '=', 'pt_client_types.id')
            ->select('pt_clients.id', 'pt_clients.client_name', 'pt_clients.email',
                'pt_countries.country_name as country', 'pt_client_types.type_client_name as type', 'pt_clients.created_at')
            ->orderBy('pt_clients.client_name')->get()->all();
    }

    private function accountingClients(): array
    {
        return DB::table('acc_clients')
            ->leftJoin('countries', 'acc_clients.country_id', '=', 'countries.id')
            ->select('acc_clients.id', 'acc_clients.reference', 'acc_clients.name', 'acc_clients.email',
                'acc_clients.phone', 'acc_clients.billing_address', 'acc_clients.client_type',
                'countries.country_name as country', 'acc_clients.created_at')
            ->whereNull('acc_clients.deleted_at')->orderBy('acc_clients.name')->get()->all();
    }

    // ─── CORE REFERENCE ──────────────────────────────────────────────

    private function countries(): array
    {
        return Country::query()->select('id', 'country_name', 'code', 'languages')
            ->whereNull('deleted_at')->orderBy('country_name')->get()->all();
    }

    private function associates(): array
    {
        return Associate::query()->select('id', 'associate_name', 'country_id', 'code', 'created_at')
            ->with('country:id,country_name')->whereNull('deleted_at')->orderBy('associate_name')->get()
            ->map(fn ($a) => [
                'id' => $a->id, 'associate_name' => $a->associate_name,
                'country' => $a->country?->country_name, 'code' => $a->code,
                'created_at' => $a->created_at?->toDateTimeString(),
            ])->all();
    }

    private function applicants(): array
    {
        return Applicant::query()
            ->select('id', 'name', 'code', 'name_en', 'name_ar', 'address_en', 'address_ar', 'country_id', 'created_at')
            ->with('country:id,country_name')->whereNull('deleted_at')->orderBy('name')->get()
            ->map(fn ($a) => [
                'id' => $a->id, 'name' => $a->name, 'name_en' => $a->name_en, 'name_ar' => $a->name_ar,
                'address_en' => $a->address_en, 'address_ar' => $a->address_ar,
                'country' => $a->country?->country_name, 'code' => $a->code,
                'created_at' => $a->created_at?->toDateTimeString(),
            ])->all();
    }

    private function clientTypes(): array
    {
        return TypeClient::query()->select('id', 'type_client_name', 'created_at')
            ->whereNull('deleted_at')->orderBy('type_client_name')->get()->all();
    }

    private function departments(): array
    {
        return Department::query()->select('id', 'department_name', 'created_at')
            ->whereNull('deleted_at')->orderBy('department_name')->get()->all();
    }

    private function categories(): array
    {
        return DB::table('categories')->select('id', 'category_name', 'created_at')
            ->whereNull('deleted_at')->orderBy('category_name')->get()->all();
    }

    // ─── TRADEMARK ───────────────────────────────────────────────────

    private function procedures(): array
    {
        return Procedure::query()->select('id', 'procedure_name', 'methode_id', 'created_at')
            ->with('methode:id,_methode_name')->whereNull('deleted_at')->orderBy('procedure_name')->get()
            ->map(fn ($p) => [
                'id' => $p->id, 'procedure_name' => $p->procedure_name,
                'methode' => $p->methode?->_methode_name, 'created_at' => $p->created_at?->toDateTimeString(),
            ])->all();
    }

    private function trademarkClasses(): array
    {
        return TrademarkClass::query()->select('id', 'trademark_class_name', 'code', 'created_at')
            ->whereNull('deleted_at')->orderBy('trademark_class_name')->get()->all();
    }

    private function methodes(): array
    {
        return Methode::query()->select('id', '_methode_name', 'color', 'department_id', 'created_at')
            ->whereNull('deleted_at')->orderBy('_methode_name')->get()
            ->map(fn ($m) => [
                'id' => $m->id, 'methode_name' => $m->_methode_name,
                'color' => $m->color, 'created_at' => $m->created_at?->toDateTimeString(),
            ])->all();
    }

    private function tradeMarkTickets(): array
    {
        return DB::table('trade_mark_tickets')
            ->leftJoin('clients', 'trade_mark_tickets.client_id', '=', 'clients.id')
            ->leftJoin('countries', 'trade_mark_tickets.country_id', '=', 'countries.id')
            ->leftJoin('procedures', 'trade_mark_tickets.procedure_id', '=', 'procedures.id')
            ->leftJoin('methodes', 'trade_mark_tickets.methode_id', '=', 'methodes.id')
            ->select(
                'trade_mark_tickets.id', 'trade_mark_tickets.aiptref', 'trade_mark_tickets.clientref',
                'trade_mark_tickets.trademark_name', 'clients.client_name as client',
                'countries.country_name as country', 'procedures.procedure_name as procedure',
                'methodes._methode_name as methode', 'trade_mark_tickets.filing_date',
                'trade_mark_tickets.filing_no', 'trade_mark_tickets.register_no',
                'trade_mark_tickets.class', 'trade_mark_tickets.created_at'
            )
            ->whereNull('trade_mark_tickets.deleted_at')
            ->orderByDesc('trade_mark_tickets.created_at')->limit(1000)->get()->all();
    }

    private function trademarkTicketHistories(): array
    {
        return DB::table('trademark_ticket_histories')
            ->select('id', 'type', 'comment', 'status', 'related_TKT', 'added_by', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(1000)->get()->all();
    }

    private function niceClassifications(): array
    {
        return DB::table('nice_classifications')
            ->leftJoin('countries', 'nice_classifications.country_id', '=', 'countries.id')
            ->select('nice_classifications.id', 'nice_classifications.class_number',
                'nice_classifications.language', 'nice_classifications.title',
                'nice_classifications.description', 'countries.country_name as country',
                'nice_classifications.is_active', 'nice_classifications.created_at')
            ->where('nice_classifications.is_active', true)
            ->orderBy('nice_classifications.class_number')->get()->all();
    }

    private function productsRecognisers(): array
    {
        return DB::table('products_recognisers')
            ->leftJoin('countries', 'products_recognisers.country_id', '=', 'countries.id')
            ->select('products_recognisers.id', 'countries.country_name as country',
                'products_recognisers.class', 'products_recognisers.en_name',
                'products_recognisers.ar_name', 'products_recognisers.created_at')
            ->orderBy('products_recognisers.class')->limit(1000)->get()->all();
    }

    // ─── PATENT ──────────────────────────────────────────────────────

    private function patentTickets(): array
    {
        return DB::table('patent_tickets')
            ->leftJoin('clients', 'patent_tickets.client_id', '=', 'clients.id')
            ->leftJoin('countries', 'patent_tickets.country_id', '=', 'countries.id')
            ->select(
                'patent_tickets.id', 'patent_tickets.aiptref', 'patent_tickets.clientref',
                'patent_tickets.title', 'clients.client_name as client',
                'countries.country_name as country', 'patent_tickets.filingno',
                'patent_tickets.filingdate', 'patent_tickets.pct_no', 'patent_tickets.pct_date',
                'patent_tickets.annuity', 'patent_tickets.created_at'
            )
            ->whereNull('patent_tickets.deleted_at')
            ->orderByDesc('patent_tickets.created_at')->limit(1000)->get()->all();
    }

    private function patentTicketHistories(): array
    {
        return DB::table('patent_ticket_histories')
            ->select('id', 'comment', 'status', 'related_TKT', 'added_by', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(1000)->get()->all();
    }

    private function patentTicketDetails(): array
    {
        return DB::table('patent_ticket_details')
            ->select('id', 'patent_tickets_id', 'type', 'detail', 'added_by', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(1000)->get()->all();
    }

    // ─── ACCOUNTING / TRANSACTIONS ───────────────────────────────────

    private function accTransactions(): array
    {
        return DB::table('acc_transactions')
            ->select('id', 'aiptref', 'clientref', 'status', 'type', 'procedure',
                'country', 'value', 'currency', 'currency_code', 'value_usd',
                'description', 'deadline', 'InvoiceNo', 'bill_status', 'created_at')
            ->orderByDesc('created_at')->limit(1000)->get()->all();
    }

    private function actionsTypeTransactions(): array
    {
        return DB::table('actions_type_transactions')
            ->leftJoin('departments', 'actions_type_transactions.department_id', '=', 'departments.id')
            ->select('actions_type_transactions.id', 'actions_type_transactions.name',
                'departments.department_name as department', 'actions_type_transactions.role_ranks',
                'actions_type_transactions.created_at')
            ->orderBy('actions_type_transactions.name')->get()->all();
    }

    // ─── SECRETARY ───────────────────────────────────────────────────

    private function secTickets(): array
    {
        return DB::table('sec_tickets')
            ->select('id', 'ticket_number', 'title', 'description', 'priority', 'status',
                'category', 'due_date', 'resolved_at', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(1000)->get()->all();
    }

    // ─── OTHER ───────────────────────────────────────────────────────

    private function otherTickets(): array
    {
        return DB::table('other_tickets')
            ->select('id', 'type', 'title', 'discription', 'resone', 'assigned_to', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(500)->get()->all();
    }

    private function contacts(): array
    {
        return DB::table('contacts')
            ->select('id', 'username', 'type', 'title', 'body', 'resone', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(500)->get()->all();
    }

    private function meetings(): array
    {
        return DB::table('meetings')
            ->select('id', 'title', 'discription', 'from', 'to', 'invited', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->limit(500)->get()->all();
    }

    private function messages(): array
    {
        return DB::table('messages')
            ->leftJoin('departments', 'messages.department_id', '=', 'departments.id')
            ->select('messages.id', 'messages.title', 'messages.message', 'messages.date',
                'departments.department_name as department', 'messages.created_at')
            ->orderByDesc('messages.created_at')->limit(500)->get()->all();
    }

    private function notifications(): array
    {
        return DB::table('notifications')
            ->select('id', 'type', 'data', 'read_at', 'created_at')
            ->orderByDesc('created_at')->limit(500)->get()
            ->map(function ($n) {
                $data = json_decode($n->data, true);
                return [
                    'id' => $n->id, 'type' => class_basename($n->type),
                    'data' => $data['message'] ?? $data['title'] ?? $n->data,
                    'read_at' => $n->read_at, 'created_at' => $n->created_at,
                ];
            })->all();
    }

    private function requirements(): array
    {
        return DB::table('requirments')
            ->leftJoin('countries', 'requirments.country_id', '=', 'countries.id')
            ->leftJoin('procedures', 'requirments.procedure_id', '=', 'procedures.id')
            ->select('requirments.id', 'requirments.Requirements',
                'countries.country_name as country', 'procedures.procedure_name as procedure',
                'requirments.created_at')
            ->orderBy('countries.country_name')->get()->all();
    }

    private function auditLogs(): array
    {
        return DB::table('audit_logs')
            ->select('id', 'auditable_type', 'auditable_id', 'event', 'changed_fields',
                'user_id', 'ip_address', 'method', 'created_at')
            ->orderByDesc('created_at')->limit(500)->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id, 'type' => class_basename($a->auditable_type),
                    'event' => $a->event, 'changed_fields' => $a->changed_fields,
                    'user_id' => $a->user_id, 'ip_address' => $a->ip_address,
                    'method' => $a->method, 'created_at' => $a->created_at,
                ];
            })->all();
    }

    private function users(): array
    {
        return DB::table('users')
            ->leftJoin('departments', 'users.department_id', '=', 'departments.id')
            ->select('users.id', 'users.name', 'users.username', 'users.email', 'users.gender',
                'users.status', 'users.login_status', 'departments.department_name as department',
                'users.created_at')
            ->whereNull('users.deleted_at')
            ->orderBy('users.name')->get()->all();
    }

    private function systemUpdates(): array
    {
        return DB::table('system_updates')
            ->select('id', 'title', 'summary', 'module_label', 'is_published', 'published_at', 'created_at')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')->get()->all();
    }

    private function accessControlIps(): array
    {
        return DB::table('access_control_allowed_ips')
            ->select('id', 'ip_rule', 'created_by', 'created_at')
            ->orderByDesc('created_at')->get()->all();
    }
}
