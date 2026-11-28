<?php

namespace Modules\Patent\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Patent\Support\PatentCountryDetailScope;
use Modules\Secretary\Entities\SecretaryTicket;

/**
 * Patent applications (pt_patent_tkts) and their country details: the queries of ApplicationController, moved as-is.
 * Blocks that were written twice in the controller with the same code (list query, list filters, search,
 * sub-applications, application with oldest priority) are written once here.
 */
class ApplicationService
{
    const tableType = 'pt_patent_tkts';

    public function __construct(
        protected ApplicationChangeService $changeService,
        protected PatentNotificationService $notificationService
    ) {
    }

    /* =========================
        LOOKUP LISTS
    ========================== */

    public function clientNames(): Collection
    {
        return DB::table('pt_clients')->pluck('client_name');
    }

    public function countryNames(): Collection
    {
        return DB::table('pt_countries')->pluck('name');
    }

    public function countries(): Collection
    {
        return DB::table('pt_countries')->get();
    }

    public function clients(): Collection
    {
        return DB::table('pt_clients')->get();
    }

    public function applicants(): Collection
    {
        return DB::table('pt_applicants')->get();
    }

    public function associates(): Collection
    {
        return DB::table('pt_associates')->get();
    }

    /** Statuses of patent applications. */
    public function methods(): Collection
    {
        return DB::table('pt_methodes')->where('table_type', 'pt_patent_tkts')->get();
    }

    /** Statuses of every table type (country details page). */
    public function allMethods(): Collection
    {
        return DB::table('pt_methodes')->get();
    }

    public function serviceTypes(): Collection
    {
        return DB::table('pt_service_types')->where('table_type', 'pt_patent_tkts')->get();
    }

    public function procedures(): Collection
    {
        return DB::table('pt_procedures')->where('table_type', 'pt_patent_tkts')->get();
    }

    /** Users of the patent department (department 1). */
    public function departmentUsers(): Collection
    {
        return DB::table('users')->where('department_id', '1')->get();
    }

    public function allUsers(): Collection
    {
        return DB::table('users')->get();
    }

    /* =========================
        INDEX / MY INDEX
    ========================== */

    public function paginate(): LengthAwarePaginator
    {
        return $this->indexQuery()->paginate(10);
    }

    /** The applications the given user added (my index). */
    public function paginateAddedBy($userId): LengthAwarePaginator
    {
        return $this->indexQuery()
            ->where('t.added_by', $userId)
            ->paginate(10);
    }

    private function indexQuery(): Builder
    {
        // تجميع بيانات التطبيقات مع أسماء العلاقات كمثال
        return DB::table('pt_patent_tkts as t')
            ->select(
                't.*',
                // نجمع أسماء العملاء (clients) كمثال، لو عندك علاقة many-to-many
                DB::raw('(SELECT GROUP_CONCAT(c.client_name SEPARATOR ", ") FROM pt_clients c
                JOIN pt_clients_fks cf ON cf.pt_client_id  = c.id
                WHERE cf.table_id = t.id) as clients'),
                // نفس الشيء للمتقدمين (applicants)
                DB::raw('(SELECT GROUP_CONCAT(a.name SEPARATOR ", ") FROM pt_applicants a
                JOIN pt_applicants_fks af ON af.pt_applicant_id = a.id
                WHERE af.table_id = t.id) as applicants'),

                // الدولة (pt_countries)
                DB::raw("(
       SELECT GROUP_CONCAT(cou.name SEPARATOR ', ')
       FROM pt_countries cou
       JOIN pt_country_fks couf ON couf.country_id = cou.id
        WHERE couf.table_id = t.id AND couf.table_type = 'pt_patent_tkts') as countries"),

                // الخدمات (services)
                DB::raw('(SELECT GROUP_CONCAT(s.service_name SEPARATOR ", ") FROM pt_service_types s
                JOIN pt_service_types_fks sf ON sf.pt_service_type_id = s.id
                WHERE sf.table_id = t.id) as services'),


                DB::raw('(SELECT GROUP_CONCAT(u.username SEPARATOR ", ") FROM users u
                JOIN pt_assigneds_fks uf ON uf.user_id  = u.id
                WHERE uf.table_id = t.id) as assigneds'),

                DB::raw('( SELECT GROUP_CONCAT(m.methode_name SEPARATOR ", ")  FROM pt_methodes m  WHERE m.id = t.methode_id  AND m.table_type = "pt_patent_tkts") as methodsName')
            )
            ->orderBy('t.created_at', 'desc');
    }

    /* =========================
        DATATABLES (ajax / myajax)
    ========================== */

    /**
     * One DataTables page of all applications.
     *
     * @param array $params the request fields ajax() reads (client, country, verify, search, sorting, start, length)
     * @return array{total: int, data: Collection}
     */
    public function ajaxPage(array $params): array
    {
        $query = DB::table('pt_patent_tkts as t')
            ->select(
                't.id',
                't.aipt_ref',
                't.client_ref',
                't.pct_no',
                't.priority_no',
                't.application_status',
                't.application_title',

                DB::raw('(SELECT GROUP_CONCAT(c.client_name SEPARATOR ", ") FROM pt_clients c
                JOIN pt_clients_fks cf ON cf.pt_client_id = c.id WHERE cf.table_id = t.id) as clients'),

                DB::raw('(SELECT GROUP_CONCAT(a.name SEPARATOR ", ") FROM pt_applicants a
                JOIN pt_applicants_fks af ON af.pt_applicant_id = a.id WHERE af.table_id = t.id) as applicants'),

                // DB::raw("(SELECT GROUP_CONCAT(cou.name SEPARATOR ', ') FROM pt_countries cou
                // JOIN pt_country_fks couf ON couf.country_id = cou.id
                // WHERE couf.table_id = t.id AND couf.table_type = 'pt_patent_tkts') as countries"),
                DB::raw("
(
    SELECT GROUP_CONCAT(
        CONCAT(
            cou.name,
            CASE

                WHEN cdt.verify = 1
                THEN ' <i class=''fas fa-check-circle text-primary''></i>'
                ELSE ''

            END
        )
        SEPARATOR '<br>'
    )
    FROM pt_country_details_tkts cdt
    JOIN pt_countries cou ON cou.id = cdt.country_id
    WHERE cdt.table_id = t.id
      AND cdt.table_type = 'pt_patent_tkts'
) as countries
"),
                DB::raw("(SELECT GROUP_CONCAT(cdt.filing_no SEPARATOR ', ')
         FROM pt_country_details_tkts cdt
         WHERE cdt.table_id = t.id
           AND cdt.table_type = 'pt_patent_tkts') as country_details")

            );

        $this->applyListFilters($query, $params);

        // فلترة حسب حالة التحقق
        if (filled($params['verify'] ?? null)) {

            // Verified
            if ($params['verify'] == 1) {

                $query->whereNotExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('pt_country_details_tkts as cdt')
                        ->whereColumn('cdt.table_id', 't.id')
                        ->where('cdt.table_type', 'pt_patent_tkts')
                        ->where('cdt.verify', 0);
                });
            }
            // Not Verified
            else {

                $query->whereExists(function ($q) {
                    $q->select(DB::raw(1))
                        ->from('pt_country_details_tkts as cdt')
                        ->whereColumn('cdt.table_id', 't.id')
                        ->where('cdt.table_type', 'pt_patent_tkts')
                        ->where('cdt.verify', 0);
                });
            }
        }

        $this->applySearch($query, $params);

        return $this->dataTablesPage($query, $params);
    }

    /**
     * One DataTables page of the applications the given user added.
     *
     * @param array $params the request fields myajax() reads (client, country, search, sorting, start, length)
     * @return array{total: int, data: Collection}
     */
    public function myAjaxPage(array $params, $userId): array
    {
        $query = DB::table('pt_patent_tkts as t')
            ->select(
                't.id',
                't.aipt_ref',
                't.client_ref',
                't.pct_no',
                't.priority_no',
                't.application_status',
                't.application_title',

                DB::raw('(SELECT GROUP_CONCAT(c.client_name SEPARATOR ", ") FROM pt_clients c
                JOIN pt_clients_fks cf ON cf.pt_client_id = c.id WHERE cf.table_id = t.id) as clients'),

                DB::raw('(SELECT GROUP_CONCAT(a.name SEPARATOR ", ") FROM pt_applicants a
                JOIN pt_applicants_fks af ON af.pt_applicant_id = a.id WHERE af.table_id = t.id) as applicants'),

                // DB::raw("(SELECT GROUP_CONCAT(cou.name SEPARATOR ', ') FROM pt_countries cou
                // JOIN pt_country_fks couf ON couf.country_id = cou.id
                // WHERE couf.table_id = t.id AND couf.table_type = 'pt_patent_tkts') as countries"),

                DB::raw("
(
    SELECT GROUP_CONCAT(
        CONCAT(
            cou.name,
            CASE
                WHEN cdt.verify = 1
                THEN ' <span class=\"badge bg-success ms-1\">✔ Verified</span>'
                ELSE ''
            END
        )
        SEPARATOR '<br>'
    )
    FROM pt_country_details_tkts cdt
    JOIN pt_countries cou ON cou.id = cdt.country_id
    WHERE cdt.table_id = t.id
      AND cdt.table_type = 'pt_patent_tkts'
) as countries
"),

                DB::raw("(SELECT GROUP_CONCAT(cdt.filing_no SEPARATOR ', ')
         FROM pt_country_details_tkts cdt
         WHERE cdt.table_id = t.id
           AND cdt.table_type = 'pt_patent_tkts') as country_details"),


            );
        $query->where('t.added_by', $userId);

        $this->applyListFilters($query, $params);

        $this->applySearch($query, $params);

        return $this->dataTablesPage($query, $params);
    }

    /**
     * Sorting + paging shared by ajax / myajax.
     *
     * @return array{total: int, data: Collection}
     */
    private function dataTablesPage(Builder $query, array $params): array
    {
        $this->applyApplicationsSorting($query, $params);

        // الباجينيت
        $totalRecords = $query->count();
        $start = data_get($params, 'start', 0);
        $length = data_get($params, 'length', 10);
        $data = $query->offset($start)->limit($length)->get();

        return ['total' => $totalRecords, 'data' => $data];
    }

    private function applyListFilters(Builder $query, array $params): void
    {
        // فلترة حسب العميل
        if (filled($params['client'] ?? null)) {
            $query->whereRaw("(SELECT GROUP_CONCAT(c.client_name) FROM pt_clients c JOIN pt_clients_fks cf ON cf.pt_client_id = c.id WHERE cf.table_id = t.id) LIKE ?", ['%' . $params['client'] . '%']);
        }

        // فلترة حسب الدولة
        if (filled($params['country'] ?? null)) {
            $query->whereRaw("(SELECT GROUP_CONCAT(cou.name) FROM pt_countries cou JOIN pt_country_fks couf ON couf.country_id = cou.id WHERE couf.table_id = t.id AND couf.table_type = 'pt_patent_tkts') LIKE ?", ['%' . $params['country'] . '%']);
        }
    }

    private function applySearch(Builder $query, array $params): void
    {
        // البحث العام (including nested sub-applications)
        if (filled(data_get($params, 'search.value'))) {
            $search = data_get($params, 'search.value');
            $query->where(function ($q) use ($search) {
                $q->where('t.aipt_ref', 'like', "%$search%")
                    ->orWhere('t.client_ref', 'like', "%$search%")
                    ->orWhere('t.pct_no', 'like', "%$search%")
                    ->orWhere('t.pct_date', 'like', "%$search%")
                    ->orWhere('t.priority_no', 'like', "%$search%")
                    ->orWhere('t.priority_date', 'like', "%$search%")
                    ->orWhere('t.application_title', 'like', "%$search%")
                    // Search in direct sub-applications (Level 1)
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt.filing_no SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt
                        WHERE cdt.table_id = t.id
                          AND cdt.table_type = 'pt_patent_tkts'
                       ) LIKE ?", ["%$search%"])
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt.priority_no SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt
                        WHERE cdt.table_id = t.id
                          AND cdt.table_type = 'pt_patent_tkts'
                       ) LIKE ?", ["%$search%"])
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt.client_ref SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt
                        WHERE cdt.table_id = t.id
                          AND cdt.table_type = 'pt_patent_tkts'
                       ) LIKE ?", ["%$search%"])
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt.aipt_ref SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt
                        WHERE cdt.table_id = t.id
                          AND cdt.table_type = 'pt_patent_tkts'
                       ) LIKE ?", ["%$search%"])
                    // Search in nested sub-applications (Level 2 - sub of sub)
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt2.filing_no SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt2
                        WHERE cdt2.table_type = 'pt_country_details_tkts'
                          AND cdt2.table_id IN (
                              SELECT cdt1.id FROM pt_country_details_tkts cdt1
                              WHERE cdt1.table_id = t.id AND cdt1.table_type = 'pt_patent_tkts'
                          )
                       ) LIKE ?", ["%$search%"])
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt2.priority_no SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt2
                        WHERE cdt2.table_type = 'pt_country_details_tkts'
                          AND cdt2.table_id IN (
                              SELECT cdt1.id FROM pt_country_details_tkts cdt1
                              WHERE cdt1.table_id = t.id AND cdt1.table_type = 'pt_patent_tkts'
                          )
                       ) LIKE ?", ["%$search%"])
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt2.client_ref SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt2
                        WHERE cdt2.table_type = 'pt_country_details_tkts'
                          AND cdt2.table_id IN (
                              SELECT cdt1.id FROM pt_country_details_tkts cdt1
                              WHERE cdt1.table_id = t.id AND cdt1.table_type = 'pt_patent_tkts'
                          )
                       ) LIKE ?", ["%$search%"])
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt2.aipt_ref SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt2
                        WHERE cdt2.table_type = 'pt_country_details_tkts'
                          AND cdt2.table_id IN (
                              SELECT cdt1.id FROM pt_country_details_tkts cdt1
                              WHERE cdt1.table_id = t.id AND cdt1.table_type = 'pt_patent_tkts'
                          )
                       ) LIKE ?", ["%$search%"])
                    // Search in nested sub-applications (Level 3 - sub of sub of sub)
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt3.filing_no SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt3
                        WHERE cdt3.table_type = 'pt_country_details_tkts'
                          AND cdt3.table_id IN (
                              SELECT cdt2.id FROM pt_country_details_tkts cdt2
                              WHERE cdt2.table_type = 'pt_country_details_tkts'
                                AND cdt2.table_id IN (
                                    SELECT cdt1.id FROM pt_country_details_tkts cdt1
                                    WHERE cdt1.table_id = t.id AND cdt1.table_type = 'pt_patent_tkts'
                                )
                          )
                       ) LIKE ?", ["%$search%"])
                    ->orWhereRaw("(SELECT GROUP_CONCAT(cdt3.aipt_ref SEPARATOR ', ')
                        FROM pt_country_details_tkts cdt3
                        WHERE cdt3.table_type = 'pt_country_details_tkts'
                          AND cdt3.table_id IN (
                              SELECT cdt2.id FROM pt_country_details_tkts cdt2
                              WHERE cdt2.table_type = 'pt_country_details_tkts'
                                AND cdt2.table_id IN (
                                    SELECT cdt1.id FROM pt_country_details_tkts cdt1
                                    WHERE cdt1.table_id = t.id AND cdt1.table_type = 'pt_patent_tkts'
                                )
                          )
                       ) LIKE ?", ["%$search%"]);
            });
        }
    }

    private function applyApplicationsSorting($query, array $params): void
    {
        $sortBy = data_get($params, 'sort_by', 'created_at');

        $sortOrder = strtolower(data_get($params, 'sort_order', 'desc')) === 'asc'
            ? 'asc'
            : 'desc';

        /*
    |--------------------------------------------------------------------------
    | Last Update on Country Details
    |--------------------------------------------------------------------------
    */
        if ($sortBy === 'updated_at') {

            $query->orderByRaw("
            (
                SELECT MAX(cdt.updated_at)
                FROM pt_country_details_tkts cdt
                WHERE cdt.table_id = t.id
                  AND cdt.table_type = 'pt_patent_tkts'
            ) $sortOrder
        ");

            return;
        }

        /*
    |--------------------------------------------------------------------------
    | Last Activity / Note on Country Details
    |--------------------------------------------------------------------------
    */
        if ($sortBy === 'latest_note') {

            $query->orderByRaw("
            (
                SELECT MAX(h.created_at)
                FROM pt_histories h
                INNER JOIN pt_country_details_tkts cdt
                    ON cdt.id = h.table_id
                WHERE cdt.table_id = t.id
                  AND cdt.table_type = 'pt_patent_tkts'
                  AND h.table_type = 'pt_country_details_tkts'
                                    AND h.type = 'Notes'

            ) $sortOrder
        ");

            return;
        }

        /*
    |--------------------------------------------------------------------------
    | Last Created Country Detail
    |--------------------------------------------------------------------------
    */
        if ($sortBy === 'created_at') {

            $query->orderByRaw("
            (
                SELECT MAX(cdt.created_at)
                FROM pt_country_details_tkts cdt
                WHERE cdt.table_id = t.id
                  AND cdt.table_type = 'pt_patent_tkts'
            ) $sortOrder
        ");

            return;
        }

        $orderColumnIndex = (int) data_get($params, 'order.0.column', 0);

        $orderDirection = strtolower(
            data_get($params, 'order.0.dir', 'asc')
        ) === 'desc' ? 'desc' : 'asc';

        $columns = [
            't.pct_no',
            't.priority_no',
            'clients',
            'applicants',
            'countries',
            't.application_status'
        ];

        $orderColumn = $columns[$orderColumnIndex] ?? 't.created_at';

        $query->orderByRaw("$orderColumn $orderDirection");
    }

    /**
     * Countries of an application row, newest first (ajax list).
     */
    public function countryRows($applicationId): Collection
    {
        // الدول مرتبة حسب تاريخ الإضافة
        return DB::table('pt_country_details_tkts as cdt')
            ->join('pt_countries as c', 'c.id', '=', 'cdt.country_id')
            ->where('cdt.table_id', $applicationId)
            ->where('cdt.table_type', 'pt_patent_tkts')
            ->orderBy('cdt.created_at', 'desc')
            ->select(
                'cdt.id',
                'cdt.verify',
                'c.name'
            )
            ->get();
    }

    /**
     * Sub-applications (country details) of a main application, for the list action buttons.
     */
    public function subApplications($applicationId): Collection
    {
        return DB::table('pt_country_details_tkts as cdt')
            ->join('pt_countries as c', 'c.id', '=', 'cdt.country_id')
            ->where('cdt.table_id', $applicationId)
            ->where('cdt.table_type', 'pt_patent_tkts')
            ->select(
                'cdt.id as sub_id',
                'c.name as country_name',
                'cdt.filing_no',
                'cdt.filing_date'
            )
            ->get();
    }

    /* =========================
        STORE
    ========================== */

    /**
     * Creates the application with its links, the "Created" history row and the change tracking.
     * Keeps known issue P-01: the country clean-up below uses the leaked loop variable $id.
     *
     * @param array $data the request fields store() reads; priority/pct are already mapped for the "validation" route
     * @return int the new application id
     */
    public function store(array $data, array $validated, $authId): int
    {
        // تخزين البيانات الرئيسية
        $ticketId = DB::table('pt_patent_tkts')->insertGetId([
            'route'         => $data['route'] ?? null,
            'application_title'  => $data['application_title'] ?? null,
            'priority_no'             => $data['priority_no'] ?? null,
            'priority_date'           => $data['priority_date'] ?? null,
            'pct_no'             => $data['pct_no'] ?? null,
            'pct_date'           => $data['pct_date'] ?? null,
            'associate_id'      => $data['associate_id'] ?? null,
            'methode_id'  => $data['methode_id'] ?? null,
            'procedure_id'       => $data['procedure_id'] ?? null,
            'added_by'          => $authId, // ✅ هنا تخزين الـ user
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        // إدخال العلاقات

        if ($data['clients_fk'] ?? null) {
            foreach ($data['clients_fk'] as $id) {
                DB::table('pt_clients_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::tableType,
                    'pt_client_id' => $id,
                ]);
            }
        }
        if ($data['assigneds_fk'] ?? null) {
            foreach ($data['assigneds_fk'] as $id) {
                DB::table('pt_assigneds_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::tableType,
                    'user_id' => $id,
                    'added_by'          => $authId,
                ]);
            }
        }

        if ($data['applicants_fk'] ?? null) {
            foreach ($data['applicants_fk'] as $id) {
                DB::table('pt_applicants_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::tableType,
                    'pt_applicant_id' => $id,
                ]);
            }
        }

        if ($data['associate_fk'] ?? null) {
            foreach ($data['associate_fk'] as $id) {
                DB::table('pt_associates_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::tableType,
                    'associate_id' => $id,
                ]);
            }
        }

        if ($data['countries_fk'] ?? null) {
            foreach ($data['countries_fk'] as $id) {

                // أول إدخال في pt_country_fks
                DB::table('pt_country_fks')->insert([
                    'table_id'    => $ticketId,
                    'table_type'  => self::tableType,
                    'country_id'  => $id,
                ]);

                // نجيب associate_id المرتبط بنفس الدولة من request
                $associate_id = $data['associate_fk'][$id] ?? null;

                // تحقق إذا كان associate_id فعلاً يخص نفس الدولة
                if ($associate_id) {
                    $exists = DB::table('pt_associates')
                        ->where('id', $associate_id)
                        ->where('country_id', $id)
                        ->exists();

                    if (!$exists) {
                        $associate_id = null;
                    }
                }

                // إدخال في pt_country_details_tkts_fks
                DB::table('pt_country_details_tkts')->insert([
                    'table_id'     => $ticketId,
                    'table_type'   => self::tableType,
                    'country_id'   => $id,
                    'route'        => $data['route'] ?? null,
                    'associate_id' => $associate_id,
                    'methode_id'    => $data['methode_id'] ?? null,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }

        if ($data['services_fk'] ?? null) {
            foreach ($data['services_fk'] as $id) {
                DB::table('pt_service_types_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::tableType,
                    'pt_service_type_id' => $id,
                ]);
            }
        }

        if ($ticketId) {
            // Traditional history tracking
            DB::table('pt_histories')->insert([
                'type' => 'Created',
                'comment' => 'Created to ticket',
                'file_path' => null,
                'table_id' => $ticketId,
                'table_type' => self::tableType,
                'added_by' => $authId,
                'created_at' => now()
            ]);

            // Advanced change tracking
            $this->changeService->trackApplicationCreation($ticketId, $validated);

            // Track relationship additions
            if ($data['clients_fk'] ?? null) {
                foreach ($data['clients_fk'] as $clientId) {
                    $client = DB::table('pt_clients')->where('id', $clientId)->first();
                    $this->changeService->trackRelationshipChange(
                        $ticketId,
                        'client',
                        'added',
                        ['client_id' => $clientId, 'client_name' => $client->client_name ?? 'N/A']
                    );
                }
            }

            if ($data['assigneds_fk'] ?? null) {
                foreach ($data['assigneds_fk'] as $userId) {
                    $user = DB::table('users')->where('id', $userId)->first();
                    $this->changeService->trackRelationshipChange(
                        $ticketId,
                        'assigned_user',
                        'added',
                        ['user_id' => $userId, 'username' => $user->username ?? 'N/A']
                    );
                }
            }

            if ($data['applicants_fk'] ?? null) {
                foreach ($data['applicants_fk'] as $applicantId) {
                    $applicant = DB::table('pt_applicants')->where('id', $applicantId)->first();
                    $this->changeService->trackRelationshipChange(
                        $ticketId,
                        'applicant',
                        'added',
                        ['applicant_id' => $applicantId, 'applicant_name' => $applicant->name ?? 'N/A']
                    );
                }
            }

            // Track the added countries
            $newCountryIds = $data['countries_fk'] ?? [];

            if (!empty($newCountryIds)) {
                foreach ($newCountryIds as $countryId) {
                    $country = DB::table('pt_countries')->where('id', $countryId)->first();
                    $this->changeService->trackRelationshipChange(
                        $ticketId,
                        'country',
                        'added',
                        ['country_id' => $countryId, 'country_name' => $country->name ?? 'N/A']
                    );
                }
            }
        }

        return $ticketId;
    }

    /* =========================
        EDIT / SHOW
    ========================== */

    /**
     * The application with the priority no/date of its oldest-priority country detail.
     */
    public function findWithOldPriority($id): ?object
    {
        return DB::table('pt_patent_tkts as t')
            ->select([
                't.*',
                DB::raw('(SELECT cdt.priority_no
                  FROM pt_country_details_tkts cdt
                  WHERE cdt.table_id = t.id
                  AND cdt.table_type = "pt_patent_tkts"
                  AND cdt.priority_date IS NOT NULL
                  ORDER BY cdt.priority_date ASC
                  LIMIT 1) as old_priority_no'),

                DB::raw('(SELECT cdt.priority_date
                  FROM pt_country_details_tkts cdt
                  WHERE cdt.table_id = t.id
                  AND cdt.table_type = "pt_patent_tkts"
                  AND cdt.priority_date IS NOT NULL
                  ORDER BY cdt.priority_date ASC
                  LIMIT 1) as old_priority_date'),
            ])
            ->where('t.id', $id)
            ->first();
    }

    public function histories($id): Collection
    {
        return DB::table('pt_histories')
            ->leftJoin('users', 'users.id', '=', 'pt_histories.added_by')
            ->where('table_id', $id)
            ->where('table_type', 'pt_patent_tkts') // أو النوع اللي عندك
            ->orderBy('pt_histories.created_at', 'desc')
            ->select('pt_histories.*', 'users.name as added_by_name')
            ->get(); // أو أي عدد
    }

    /**
     * Ids linked to a record through one of the *_fks tables.
     */
    public function linkedIds(string $table, string $column, $tableId, string $tableType = 'pt_patent_tkts'): array
    {
        return DB::table($table)
            ->where('table_type', $tableType)
            ->where('table_id', $tableId)
            ->pluck($column)
            ->toArray();
    }

    public function countryDetails($id, array $countryIds): Collection
    {
        return DB::table('pt_country_details_tkts')
            ->where('table_type', 'pt_patent_tkts')
            ->where('table_id', $id)
            ->whereIn('country_id', $countryIds)
            ->get();
    }

    public function methodDeadlines($id): Collection
    {
        // المدد النهائية المرتبطة بالحالة والدولة
        return DB::table('pt_method_deadline_fks as d')
            ->join('pt_methodes as m', 'm.id', '=', 'd.method_id')
            ->join('pt_countries as c', 'c.id', '=', 'd.country_id')
            ->select('d.*', 'm.methode_name as method_name', 'c.name as country_name')
            ->where('d.table_id', $id)
            ->where('d.table_type', 'pt_patent_tkts')
            ->get();
    }

    public function messages($id): Collection
    {
        return DB::table('pt_messages')
            ->where('table_id', '=', $id)
            ->where('table_type', '=', 'pt_patent_tkts')
            ->get();
    }

    /**
     * Secretary tickets linked to the application or one of its country details (empty when the module is missing).
     */
    public function secretaryTicketsForApplication($id): Collection
    {
        $secretaryRelatedTickets = collect([]);
        try {
            if (class_exists(SecretaryTicket::class)) {
                $countryDetailIds = PatentCountryDetailScope::getAllCountryDetailIdsForPatentApplication((int) $id);
                $secretaryRelatedTickets = SecretaryTicket::query()
                    ->visibleToUser(auth()->user())
                    ->where(function ($q) use ($id, $countryDetailIds) {
                        $q->where('related_patent_id', $id);
                        if (! empty($countryDetailIds)) {
                            $q->orWhereIn('related_patent_country_detail_id', $countryDetailIds);
                        }
                    })
                    ->with(['creator', 'assignee', 'department'])
                    ->orderByDesc('created_at')
                    ->get();
            }
        } catch (\Throwable $e) {
            Log::warning('Secretary related tickets on patent application edit: ' . $e->getMessage());
        }

        return $secretaryRelatedTickets;
    }

    public function findForShow($id): ?object
    {
        // جلب بيانات التطبيق
        return DB::table('pt_patent_tkts as t')
            ->select(
                't.*',
                DB::raw('(SELECT GROUP_CONCAT(c.client_name SEPARATOR ", ") FROM pt_clients c
                JOIN pt_clients_fks cf ON cf.pt_client_id  = c.id
                WHERE cf.table_id = t.id) as clients'),
                DB::raw('(SELECT GROUP_CONCAT(a.name SEPARATOR ", ") FROM pt_applicants a
                JOIN pt_applicants_fks af ON af.pt_applicant_id = a.id
                WHERE af.table_id = t.id) as applicants'),
                DB::raw("(
                SELECT GROUP_CONCAT(cou.name SEPARATOR ', ')
                FROM pt_countries cou
                JOIN pt_country_fks couf ON couf.country_id = cou.id
                WHERE couf.table_id = t.id AND couf.table_type = 'pt_patent_tkts'
            ) as countries"),
                DB::raw('(SELECT GROUP_CONCAT(s.service_name SEPARATOR ", ") FROM pt_service_types s
                JOIN pt_service_types_fks sf ON sf.pt_service_type_id = s.id
                WHERE sf.table_id = t.id) as services'),
                DB::raw('(SELECT GROUP_CONCAT(u.username SEPARATOR ", ") FROM users u
                JOIN pt_assigneds_fks uf ON uf.user_id  = u.id
                WHERE uf.table_id = t.id) as assigneds'),
                DB::raw('(SELECT methode_name FROM pt_methodes m
                WHERE m.id = t.methode_id AND m.table_type = "pt_patent_tkts") as methodsName')
            )
            ->where('t.id', $id)
            ->first();
    }

    public function calculateDeadlinesForApplication($application)
    {
        if (!$application) {
            return [];
        }

        // جلب كل الـ deadlines لهذا الـ application بغض النظر عن الـ method الحالي
        $methodeDeadlines = DB::table('pt_method_deadline_fks')
            ->where('table_id', $application->id)
            ->where('table_type', 'pt_country_details_tkts')
            ->get();

        if ($methodeDeadlines->isEmpty()) {
            return [];
        }

        $countryIds = $methodeDeadlines->pluck('country_id')->unique()->toArray();
        $methodIds = $methodeDeadlines->pluck('method_id')->unique()->toArray();

        $countryNames = DB::table('pt_countries')->whereIn('id', $countryIds)->pluck('name', 'id')->toArray();
        $methodNames = DB::table('pt_methodes')->whereIn('id', $methodIds)->pluck('methode_name', 'id')->toArray();

        $results = [];

        foreach ($methodeDeadlines as $methode) {

            if (empty($methode->date) && empty($methode->deadline_add)) continue;

            $deadlineInfo = DB::table('pt_country_deadlines')
                ->where('methode_id', $methode->method_id)
                ->where('country_id', $methode->country_id)
                ->first();

            if ($deadlineInfo && !empty($deadlineInfo->deadline_value)) {
                preg_match('/(\d+)/', $deadlineInfo->deadline_value, $matches);
                $days = isset($matches[1]) ? intval($matches[1]) : 0;

                $filingDate = Carbon::parse($methode->date);

                $deadlineDate = $filingDate->copy()->addDays((int) $days);
                if ($methode?->deadline_add != null) {
                    $deadlineDate = Carbon::parse($methode->deadline_add);
                }

                $remainingDays = (int) now()->diffInDays($deadlineDate, false);

                $results[] = [
                    'id' => $methode->id,
                    'method_id'      => $methode->method_id,
                    'method'         => $methodNames[$methode->method_id] ?? 'Unknown',
                    'country_id'     => $methode->country_id,
                    'country'        => $countryNames[$methode->country_id] ?? 'Unknown',
                    'filing_type'    => $methode->date_type,
                    'filing_date'    => $filingDate->toDateString(),
                    'deadline_value' => $deadlineInfo->deadline_value,
                    'deadline_date'  => $deadlineDate->toDateString(),
                    'remaining_days' => $remainingDays,
                    'is_done' => $methode->is_done,
                    'done_by' => $methode->done_by,
                ];
            }
        }

        return $results;
    }

    /* =========================
        COUNTRY DETAILS PAGE
    ========================== */

    public function findCountryDetail($id): ?object
    {
        return DB::table('pt_country_details_tkts')
            ->where('id', $id)
            ->first();
    }

    public function findCountryDetailsWithVerifier($country_id): ?object
    {
        return DB::table('pt_country_details_tkts as cdt')
            ->leftJoin('users as u', 'u.id', '=', 'cdt.verify_by')
            ->select(
                'cdt.*',
                'u.username as verify_user'
            )
            ->where('cdt.id', $country_id)
            ->first();
    }

    /**
     * The root application of a country detail and, for a sub-application, its parent country detail.
     *
     * @return array{0: ?object, 1: ?object} [$application, $parentCountryDetail]
     */
    public function applicationAndParent(object $countryDetails): array
    {
        // Handle recursive structure: table_type can be 'pt_patent_tkts' or 'pt_country_details_tkts'
        if ($countryDetails->table_type == 'pt_patent_tkts') {
            // Main application level
            $application = DB::table('pt_patent_tkts')->where('id', $countryDetails->table_id)->first();
            $parentCountryDetail = null;
        } else {
            // Sub-application level (recursive)
            $parentCountryDetail = DB::table('pt_country_details_tkts')
                ->where('id', $countryDetails->table_id)
                ->first();
            // Get the root application
            $rootApplicationId = $this->getRootApplicationId($countryDetails->table_id);
            $application = $rootApplicationId
                ? DB::table('pt_patent_tkts')->where('id', $rootApplicationId)->first()
                : null;
        }

        return [$application, $parentCountryDetail];
    }

    /**
     * Inserts one pt_messages reminder per deadline (known issue P-02: runs on every page view).
     */
    public function addDeadlineReminders(array $has_deadline, object $countryDetails, object $application): void
    {
        foreach ($has_deadline as $key => $deadline) {
            // إذا كان $deadline مصفوفة، حوّلها إلى كائن
            $deadline = (object)$deadline;

            // Use root application ID for messages (skip if parent patent was deleted)
            $rootAppId = $this->getRootApplicationId($countryDetails->id)
                ?? ($application->id ?? null);
            if (! $rootAppId) {
                continue;
            }

            DB::table('pt_messages')->insert([
                "table_id"      => $rootAppId,
                "table_type"    => 'pt_patent_tkts',
                "message"       => "A reminder before the deadline  " . $deadline->method .
                    " for this Country " . $deadline->country .
                    ". Request calculated by " . $deadline->filing_type,
                "date"          => $deadline->deadline_date,
                "department_id" => 1,
                "status"        => 0,
                "created_at"    => now()
            ]);
        }
    }

    public function notes($countryDetailId): Collection
    {
        return DB::table('pt_histories')
            ->leftJoin('users', 'users.id', '=', 'pt_histories.added_by')
            ->where('pt_histories.table_id', $countryDetailId)
            ->where('pt_histories.table_type', 'pt_country_details_tkts')
            ->where('pt_histories.type', 'Notes')
            ->orderBy('pt_histories.created_at', 'desc')
            ->select('pt_histories.*', 'users.name as added_by_name')
            ->get();
    }

    public function countryDetailHistories($countryDetailId): LengthAwarePaginator
    {
        return DB::table('pt_histories')
            ->leftJoin('users', 'users.id', '=', 'pt_histories.added_by')
            ->where('pt_histories.table_id', $countryDetailId)
            ->where('pt_histories.table_type', 'pt_country_details_tkts')
            ->where('pt_histories.type', '!=', 'Notes')
            ->orderBy('pt_histories.created_at', 'desc')
            ->select('pt_histories.*', 'users.name as added_by_name')
            ->paginate(5);
    }

    public function stepLogs($countryDetailId): Collection
    {
        return DB::table('pt_step_logs')
            ->leftJoin('users', 'users.id', '=', 'pt_step_logs.changed_by')
            ->leftJoin('pt_methodes as old_m', 'old_m.id', '=', 'pt_step_logs.old_methode_id')
            ->leftJoin('pt_methodes as new_m', 'new_m.id', '=', 'pt_step_logs.new_methode_id')
            ->leftJoin('pt_procedures as old_p', 'old_p.id', '=', 'pt_step_logs.old_procedure_id')
            ->leftJoin('pt_procedures as new_p', 'new_p.id', '=', 'pt_step_logs.new_procedure_id')
            ->where('pt_step_logs.country_detail_id', $countryDetailId)
            ->orderBy('pt_step_logs.created_at', 'desc')
            ->select(
                'pt_step_logs.*',
                'users.name as user_name',
                'old_m.methode_name as old_methode_name',
                'new_m.methode_name as new_methode_name',
                'old_p.procedure_name as old_procedure_name',
                'new_p.procedure_name as new_procedure_name'
            )
            ->get();
    }

    /**
     * Sub-applications (recursive) of a country detail.
     */
    public function childSubApplications($country_id): Collection
    {
        return DB::table('pt_country_details_tkts as cdt')
            ->join('pt_countries as c', 'c.id', '=', 'cdt.country_id')
            ->where('cdt.table_id', $country_id)
            ->where('cdt.table_type', 'pt_country_details_tkts')
            ->select('cdt.id as sub_id', 'c.name as country_name', 'cdt.filing_no', 'cdt.filing_date', 'cdt.aipt_ref')
            ->get();
    }

    /**
     * Secretary tickets linked to the country detail or its sub-applications (empty when the module is missing).
     */
    public function secretaryTicketsForCountryDetail($country_id): Collection
    {
        $secretaryRelatedTickets = collect([]);
        try {
            if (class_exists(SecretaryTicket::class)) {
                $branchIds = PatentCountryDetailScope::getCountryDetailDescendantIdsIncludingSelf((int) $country_id);
                $secretaryRelatedTickets = SecretaryTicket::query()
                    ->visibleToUser(auth()->user())
                    ->whereIn('related_patent_country_detail_id', $branchIds)
                    ->with(['creator', 'assignee', 'department'])
                    ->orderByDesc('created_at')
                    ->get();
            }
        } catch (\Throwable $e) {
            Log::warning('Secretary related tickets on patent country details edit: ' . $e->getMessage());
        }

        return $secretaryRelatedTickets;
    }

    /**
     * Get root application ID recursively
     */
    public function getRootApplicationId($countryDetailId)
    {
        $countryDetail = DB::table('pt_country_details_tkts')
            ->where('id', $countryDetailId)
            ->first();

        if (!$countryDetail) {
            return null;
        }

        if ($countryDetail->table_type == 'pt_patent_tkts') {
            return $countryDetail->table_id;
        } else {
            // Recursive call
            return $this->getRootApplicationId($countryDetail->table_id);
        }
    }

    /* =========================
        UPDATE (country details / application)
    ========================== */

    /**
     * Updates a country detail: its fields, step log, associates, assignees, history, main deadline, sub-deadlines
     * and the optional note — all in one transaction.
     *
     * @param array $data the request fields updateCountryDetails() reads
     * @param mixed $application the root application (for the "Periority" / "pct" deadline dates)
     * @param callable $saveNoteFile the controller part of the old fileUploadPost(): validates the note and stores
     *                               its file; called at the same point as before, returns the note or null
     * @return array{success: bool, error?: string}
     */
    public function updateCountryDetails($id, object $countryDetails, $application, array $data, $userId, callable $saveNoteFile): array
    {
        DB::beginTransaction();

        try {
            // تجهيز attachment
            $defaultAttachment = [
                'poa' => 0,
                'doa' => 0,
                'correct_Translation' => 0,
                'priority_Document' => 0
            ];

            $formAttachments = data_get($data, 'attachment', []);
            $finalAttachment = array_merge($defaultAttachment, $formAttachments);
            $finalAttachment = array_map('intval', $finalAttachment);
            $attachmentJson = json_encode($finalAttachment);
            // تحديث البيانات الأساسية (only columns that exist — production may lag migrations)
            $oldMethodeId = $countryDetails->methode_id;
            $oldProcedureId = $countryDetails->procedure_id;

            $detailUpdate = [
                'route'          => in_array($data['route'] ?? null, ['Validation', 'PCT', 'Regular', 'Local', 'Other'], true) ? ($data['route'] ?? null) : null,
                'application_status' => $data['application_status'] ?? null,
                'client_ref'     => $data['client_ref'] ?? null,
                'aipt_ref'       => $data['aipt_ref'] ?? null,
                'pct_no'         => $data['pct_no'] ?? null,
                'pct_date'       => $data['pct_date'] ?? null,
                'filing_date'    => $data['filing_date'] ?? null,
                'filing_no'      => $data['filing_no'] ?? null,
                'priority_no'    => $data['Periority_no'] ?? null,
                'priority_date'  => $data['Periority_date'] ?? null,
                'methode_id'     => $data['methode_id'] ?? null,
                'attachment'     => $attachmentJson ?? null,
                'priority_extra' => filled($data['priority_extra'] ?? null)
                    ? json_encode($data['priority_extra'])
                    : null,
                'procedure_id' => $data['procedure_id'] ?? null,
                'updated_at'     => now(),
            ];

            // Annuity / official-fee date fields (added by 2026_09_24_* migrations)
            $optionalDateFields = [
                'grant_date' => ($data['grant_date'] ?? null) ?: null,
                'grant_no' => ($data['grant_no'] ?? null) ?: null,
                'publication_date' => ($data['publication_date'] ?? null) ?: null,
                'national_phase_entry_date' => ($data['national_phase_entry_date'] ?? null) ?: null,
                'applicant_type' => \Modules\Patent\Support\OfficialFeeRuleContext::normalizeApplicantType($data['applicant_type'] ?? null),
            ];
            foreach ($optionalDateFields as $column => $value) {
                if (\Illuminate\Support\Facades\Schema::hasColumn('pt_country_details_tkts', $column)) {
                    $detailUpdate[$column] = $value;
                }
            }

            DB::table('pt_country_details_tkts')
                ->where('id', $id)
                ->update($detailUpdate);

            // تسجيل الخطوات (Audit Logs) إذا تغير الإجراء أو الحالة
            $methodeChanged = (string)$oldMethodeId !== (string)($data['methode_id'] ?? null);
            $procedureChanged = (string)$oldProcedureId !== (string)($data['procedure_id'] ?? null);

            if ($methodeChanged || $procedureChanged) {
                DB::table('pt_step_logs')->insert([
                    'country_detail_id' => $id,
                    'old_methode_id' => $oldMethodeId,
                    'new_methode_id' => ($data['methode_id'] ?? null) ?: null,
                    'old_procedure_id' => $oldProcedureId,
                    'new_procedure_id' => ($data['procedure_id'] ?? null) ?: null,
                    'changed_by' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }


            // تحديث الوسطاء
            DB::table('pt_associates_fks')->where([
                ['table_id', '=', $countryDetails->id],
                ['table_type', '=', 'pt_country_details_tkts']
            ])->delete();

            foreach ((array) ($data['associates_fks'] ?? null) as $associateId) {
                DB::table('pt_associates_fks')->insert([
                    'associate_id' => $associateId,
                    'table_id'     => $countryDetails->id,
                    'table_type'   => 'pt_country_details_tkts',
                    'added_by'     => $userId,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);

                // if (!empty($request->associates_fks)) {
                //     $this->logHistory(
                //         'associate update',
                //         'Updated associates: [' . implode(',', $request->associates_fks) . ']',
                //         $id
                //     );
                // }
            }

            // تحديث المستخدمين المعينين
            DB::table('pt_assigneds_fks')->where([
                ['table_id', '=', $countryDetails->id],
                ['table_type', '=', 'pt_country_details_tkts']
            ])->delete();

            foreach ((array) ($data['assigneds_fk'] ?? null) as $assignedUserId) {
                DB::table('pt_assigneds_fks')->insert([
                    'user_id'    => $assignedUserId,
                    'table_id'   => $countryDetails->id,
                    'table_type' => 'pt_country_details_tkts',
                    'created_at' => now(),
                ]);
            }

            // إضافة سجل في جدول history
            DB::table('pt_histories')->insert([
                'type'        => 'status update',
                'comment'     => 'updated',
                'file_path'   => null,
                'table_id'    => $id,
                'table_type'  => 'pt_country_details_tkts',
                'added_by'    => $userId,
                'created_at'  => now()
            ]);

            $this->notificationService->notifyFromHistory(
                $id,
                'pt_country_details_tkts',
                'status update',
                'Country details updated'
            );

            // تحديث أو إدخال الـ Main Deadline
            $method = DB::table('pt_methodes')->where('id', $data['methode_id'] ?? null)->first();
            if ($method && $method->has_deadline == 1) {

                // احسب التاريخ حسب نوعه
                $dateValue = match ($data['date_type'] ?? null) {
                    'manual'    => $data['manual_date'] ?? null,
                    'Periority' => $application->Periority_date,
                    'pct'       => $application->pct_date,
                    default     => null
                };

                // أضف deadline جديد فقط (بدون حذف القديم - نحتفظ بكل الـ deadlines)
                if (($data['date_type'] ?? null) != null) {
                    DB::table('pt_method_deadline_fks')->updateOrInsert(
                        [
                            'table_id'   => $countryDetails->id,
                            'table_type' => 'pt_country_details_tkts',
                            'method_id'  => $data['methode_id'] ?? null,
                            'country_id' => $countryDetails->country_id,
                            'date_type'  => $data['date_type'] ?? null,
                        ],
                        [
                            'date'       => $dateValue,
                            'added_by'   => $userId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            // تحديث الـ deadlines الفرعية (لو موجودة)
            if (array_key_exists('deadlines', $data) && is_array($data['deadlines'])) {
                foreach ($data['deadlines'] as $dl) {

                    if (!isset($dl['id']) || empty($dl['id'])) {
                        continue; // تجاهل العناصر غير المرتبطة بسجل
                    }

                    // تحقق من السجل الموجود
                    $existing = DB::table('pt_method_deadline_fks')
                        ->where('id', (int)$dl['id'])
                        ->where('table_id', $id)
                        ->where('table_type', 'pt_country_details_tkts')
                        ->first();

                    if (!$existing) {
                        continue; // لو مش لاقي السجل أو مش تبع نفس الصفحة
                    }

                    // التحديث الفعلي
                    DB::table('pt_method_deadline_fks')
                        ->where('id', (int)$dl['id'])
                        ->update([

                            'deadline_add' => $dl['deadline_date'] ?? null,
                            'added_by'     => $userId,
                            'updated_at'   => now(),
                        ]);
                }
            }

            // رفع الملفات أو الكومنت إن وُجد
            $note = $saveNoteFile();
            if ($note) {
                $this->addNote($countryDetails->id, 'pt_country_details_tkts', $note, $userId);
            }

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();

            report($e);
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Updates the application: change tracking, services, main fields, associates, clients, applicants, countries
     * (+ their country details), assignees, history and the optional note — all in one transaction.
     * Keeps known issue P-13: assignees are deleted by table_id only.
     *
     * @param array $data the request fields update() reads
     * @param callable $saveNoteFile see updateCountryDetails()
     * @return array{success: bool, error?: string}
     */
    public function update($id, array $data, $userId, callable $saveNoteFile): array
    {
        DB::beginTransaction();

        try {
            // Get current application data for change tracking
            $currentApplication = DB::table('pt_patent_tkts')->where('id', $id)->first();

            if (!$currentApplication) {
                throw new \Exception('Application not found');
            }

            // Prepare new data for comparison
            $newData = [
                'application_status' => $data['application_status'] ?? null,
                'route' => $data['route'] ?? null,
                'aipt_ref' => $data['aipt_ref'] ?? null,
                'application_title' => $data['application_title'] ?? null,
                'pct_no' => $data['pct_no'] ?? null,
                'pct_date' => $data['pct_date'] ?? null,
                'priority_no' => $data['priority_no'] ?? null,
                'priority_date' => $data['priority_date'] ?? null,
                'methode_id' => $data['methode_id'] ?? null,
            ];

            // Track field changes
            $this->changeService->trackFieldChanges(
                $id,
                (array) $currentApplication,
                $newData,

                'main_application'
            );

            // Track status change specifically if it changed
            // if ($currentApplication->application_status !== $request->application_status) {
            //     dd(      $currentApplication->application_status);
            //     $this->changeService->trackStatusChange(
            //         $id,
            //         $currentApplication->application_status,
            //         $request->application_status
            //     );
            // }
            if (filled($data['services_fk'] ?? null)) {
                // حذف القديم
                DB::table('pt_service_types_fks')
                    ->where('table_type', 'pt_patent_tkts')
                    ->where('table_id', $id)
                    ->delete();

                // إضافة الجديد
                foreach ($data['services_fk'] as $st) {
                    DB::table('pt_service_types_fks')->insert([
                        'table_type' => 'pt_patent_tkts',
                        'table_id' => $id,
                        'pt_service_type_id' => $st,

                    ]);
                }
            }
            // تحديث البيانات الأساسية
            DB::table('pt_patent_tkts')
                ->where('id', $id)
                ->update(array_merge($newData, ['updated_at' => now()]));
            // ✅ تحديث علاقات الوسطاء (associates)
            DB::table('pt_associates_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            if ($data['associates_fks'] ?? null) {
                foreach ($data['associates_fks'] as $associateId) {
                    DB::table('pt_associates_fks')->insert([
                        'associate_id' => $associateId,
                        'table_id' => $id,
                        'table_type' => self::tableType,
                        'added_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // ✅ تحديث علاقات العملاء (clients) with change tracking
            $currentClients = DB::table('pt_clients_fks')
                ->where('table_id', $id)
                ->where('table_type', self::tableType)
                ->pluck('pt_client_id')
                ->toArray();

            $newClients = $data['clients_fk'] ?? [];

            // Track removed clients
            $removedClients = array_diff($currentClients, $newClients);
            foreach ($removedClients as $clientId) {
                $client = DB::table('pt_clients')->where('id', $clientId)->first();
                $this->changeService->trackRelationshipChange(
                    $id,
                    'client',
                    'removed',
                    ['client_id' => $clientId, 'client_name' => $client->client_name ?? 'N/A']
                );
            }

            // Track added clients
            $addedClients = array_diff($newClients, $currentClients);
            foreach ($addedClients as $clientId) {
                $client = DB::table('pt_clients')->where('id', $clientId)->first();
                $this->changeService->trackRelationshipChange(
                    $id,
                    'client',
                    'added',
                    ['client_id' => $clientId, 'client_name' => $client->client_name ?? 'N/A']
                );
            }

            DB::table('pt_clients_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            if ($data['clients_fk'] ?? null) {
                foreach ($data['clients_fk'] as $clientId) {
                    DB::table('pt_clients_fks')->insert([
                        'pt_client_id' => $clientId,
                        'table_id' => $id,
                        'table_type' => self::tableType,
                    ]);
                }
            }

            // ✅ تحديث علاقات المتقدمين (applicants)
            DB::table('pt_applicants_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            if ($data['applicants_fk'] ?? null) {
                foreach ($data['applicants_fk'] as $applicantId) {

                    DB::table('pt_applicants_fks')->insert([
                        'pt_applicant_id' => $applicantId,
                        'table_id' => $id,
                        'table_type' => self::tableType,

                    ]);
                }
            }



            // if ($request->countries_fk) {
            //     foreach ($request->countries_fk as $countryId) {

            //         // ✅ أدخل الدولة فقط إذا لم تكن موجودة مسبقاً في pt_country_fks
            //         $existsInCountries = DB::table('pt_country_fks')
            //             ->where('table_id',  $id)
            //             ->where('table_type', self::tableType)
            //             ->where('country_id', $countryId)
            //             ->exists();

            //         if (!$existsInCountries) {
            //             DB::table('pt_country_fks')->insert([
            //                 'table_id'    => $id,
            //                 'table_type'  => self::tableType,
            //                 'country_id'  => $countryId,
            //             ]);
            //         }

            //         // ✅ تحقق هل associate_id يخص الدولة
            //         $associate_id = $request->associate_fk[$countryId] ?? null;

            //         if ($associate_id) {
            //             $valid = DB::table('pt_associates')
            //                 ->where('id', $associate_id)
            //                 ->where('country_id', $countryId)
            //                 ->exists();

            //             if (!$valid) {
            //                 $associate_id = null;
            //             }
            //         }

            //         // ✅ أدخل فقط إذا ما كانت الدولة غير موجودة في country_details
            //         $existsInDetails = DB::table('pt_country_details_tkts')
            //             ->where('table_id',  $id)
            //             ->where('table_type', self::tableType)
            //             ->where('country_id', $countryId)
            //             ->exists();

            //         if (!$existsInDetails) {
            //             DB::table('pt_country_details_tkts')->insert([
            //                 'table_id'     =>  $id,
            //                 'table_type'   => self::tableType,
            //                 'country_id'   => $countryId,
            //                 'route'        => $request->route ?? null,
            //                 'associate_id' => $associate_id,
            //                 'methode_id'   => $request->methode_id ?? null,
            //                 'created_at'   => now(),
            //                 'updated_at'   => now(),
            //             ]);
            //         }
            //     }
            // }
            if (array_key_exists('countries_fk', $data)) {

                $countries = $data['countries_fk'] ?? [];

                // حذف الدول التي تم إزالتها
                DB::table('pt_country_fks')
                    ->where('table_id', $id)
                    ->where('table_type', self::tableType)
                    ->whereNotIn('country_id', $countries)
                    ->delete();

                DB::table('pt_country_details_tkts')
                    ->where('table_id', $id)
                    ->where('table_type', self::tableType)
                    ->whereNotIn('country_id', $countries)
                    ->delete();

                foreach ($countries as $countryId) {

                    // إضافة الدولة إذا لم تكن موجودة
                    DB::table('pt_country_fks')->updateOrInsert(
                        [
                            'table_id'   => $id,
                            'table_type' => self::tableType,
                            'country_id' => $countryId,
                        ],
                        []
                    );

                    // التحقق من أن الوكيل يتبع نفس الدولة
                    $associate_id = $data['associate_fk'][$countryId] ?? null;

                    if ($associate_id) {
                        $valid = DB::table('pt_associates')
                            ->where('id', $associate_id)
                            ->where('country_id', $countryId)
                            ->exists();

                        if (!$valid) {
                            $associate_id = null;
                        }
                    }

                    // إضافة أو تحديث بيانات الدولة
                    DB::table('pt_country_details_tkts')->updateOrInsert(
                        [
                            'table_id'   => $id,
                            'table_type' => self::tableType,
                            'country_id' => $countryId,
                        ],
                        [
                            'route'        => $data['route'] ?? null,
                            'associate_id' => $associate_id,
                            'methode_id'   => $data['methode_id'] ?? null,
                            'updated_at'   => now(),
                            'created_at'   => now(),
                        ]
                    );
                }
            } else {
                // إذا لم يتم إرسال أي دول نهائياً، احذف الجميع
                DB::table('pt_country_fks')
                    ->where('table_id', $id)
                    ->where('table_type', self::tableType)
                    ->delete();

                DB::table('pt_country_details_tkts')
                    ->where('table_id', $id)
                    ->where('table_type', self::tableType)
                    ->delete();
            }

            // ✅ تحديث المستخدمين المعينين (assigned users)
            DB::table('pt_assigneds_fks')->where('table_id', $id)->delete();
            if ($data['assigneds_fk'] ?? null) {
                foreach ($data['assigneds_fk'] as $assignedUserId) {
                    DB::table('pt_assigneds_fks')->insert([
                        'user_id' => $assignedUserId,
                        'table_id' => $id,
                        'table_type' => self::tableType,
                        'created_at' => now(),
                    ]);
                }
            }


            if ($id) {
                DB::table('pt_histories')->insert([
                    'type' => 'status update',
                    'comment' => 'updateds to ticket',
                    'file_path' => null,
                    'table_id' => $id,
                    'table_type' => self::tableType,
                    'added_by' => $userId,
                    'created_at' => now()
                ]);

                $this->notificationService->notifyFromHistory(
                    $id,
                    self::tableType,
                    'status update',
                    'Application updated'
                );
            }
            $note = $saveNoteFile();
            if ($note) {
                $this->addNote($id, self::tableType, $note, $userId);

                // Track file upload
                if ($note['file'] !== null) {
                    $this->changeService->trackFileUpload(
                        $id,
                        $note['original_name'],
                        $note['original_name'], // This would be the stored path
                        'application_attachment'
                    );
                }

                // Track comment
                if (!is_null($note['comment'])) {
                    $this->changeService->trackComment($id, $note['comment']);
                }
            }

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {

            DB::rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * The database part of the old fileUploadPost(): the "Notes" history row, its notification and its log line.
     *
     * @param array{comment: ?string, file: ?string, original_name: ?string, log: string} $note from the controller's saveNoteFile()
     */
    private function addNote($id, string $tablename, array $note, $userId): void
    {
        DB::table('pt_histories')->insert([
            'type' => 'Notes',
            'comment' => $note['comment'],
            'file_path' => $note['file'],
            'table_id' => $id,
            'table_type' => $tablename,
            'added_by' => $userId,
            'created_at' => now()
        ]);

        $this->notificationService->notifyFromHistory(
            $id,
            $tablename,
            'Notes',
            $note['comment']
        );

        Log::info($note['log']);
    }

    /* =========================
        DELETE
    ========================== */

    public function find($id): ?object
    {
        return DB::table('pt_patent_tkts')->where('id', $id)->first();
    }

    /**
     * Deletes the application, its links and its country details in one transaction.
     *
     * @return array{success: bool, error?: string}
     */
    public function destroy($id): array
    {
        DB::beginTransaction();

        try {
            // حذف العلاقات المرتبطة
            DB::table('pt_clients_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            DB::table('pt_applicants_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            DB::table('pt_country_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            DB::table('pt_service_types_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            DB::table('pt_method_deadline_fks')->where('table_id', $id)->where('table_type', self::tableType)->delete();
            DB::table('pt_country_details_tkts')->where('table_id', $id)->where('table_type', self::tableType)->delete();

            // حذف التذكرة نفسها
            DB::table('pt_patent_tkts')->where('id', $id)->delete();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return ['success' => false, 'error' => $e->getMessage()];
        }

        return ['success' => true];
    }

    /* =========================
        IMPORT
    ========================== */

    public function findCountry($countryId): ?object
    {
        return DB::table('pt_countries')->where('id', $countryId)->first();
    }

    /**
     * Imports the Excel rows (the header row is skipped) into the given country.
     * An existing PCT number only gets the country added; otherwise a new application is created.
     */
    public function importRows(Collection $rows, object $country, $countryId, $userId): void
    {
        foreach ($rows->skip(1) as $row) {

            // الميثود والإجراء
            $methods = DB::table('pt_methodes')
                ->where('table_type', 'pt_patent_tkts')
                ->where('methode_name', $row[16] ?? null)
                ->first();

            $procedures = DB::table('pt_procedures')
                ->where('table_type', 'pt_patent_tkts')
                ->where('procedure_name', $row[15] ?? null)
                ->first();

            $pct_no = $row[7] ?? null;
            $filing_no = $row[10] ?? null;

            // تحقق من الـ PCT Number لو موجود مسبقًا
            $existingTicket = null;
            if (!empty($pct_no)) {
                $existingTicket = DB::table('pt_patent_tkts')
                    ->where('pct_no', $pct_no)
                    ->first();
            }

            if ($existingTicket) {
                $ticketId = $existingTicket->id;

                // Associate
                $associate_id = null;
                if (!empty($row[12])) {
                    $associate = DB::table('pt_associates')
                        ->where('associate_name', $row[12])
                        ->first();
                    if ($associate) $associate_id = $associate->id;
                }
                if ($countryId) {
                    $countryFk = DB::table('pt_countries')->where('id', $countryId)->first();

                    if ($countryFk) {
                        // تحقق من عدم وجود سجل مسبقًا لنفس الـ ticket والدولة
                        $existsFk = DB::table('pt_country_fks')
                            ->where('table_id', $ticketId)
                            ->where('table_type', 'pt_patent_tkts')
                            ->where('country_id', $countryFk->id)
                            ->exists();

                        if (!$existsFk) {
                            DB::table('pt_country_fks')->insert([
                                'table_id'   => $ticketId,
                                'table_type' => 'pt_patent_tkts',
                                'country_id' => $countryFk->id,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
                // تحقق من وجود الدولة مسبقًا لنفس الفيلنج
                $existsCountry = DB::table('pt_country_details_tkts')
                    ->where('table_id', $ticketId)
                    ->where('country_id', $country->id)
                    ->where('filing_no', $filing_no)
                    ->exists();

                if (!$existsCountry) {
                    // إدخال بيانات الدولة فقط
                    DB::table('pt_country_details_tkts')->insert([
                        'table_id'     => $ticketId,
                        'table_type'   => 'pt_patent_tkts',
                        'country_id'   => $country->id,
                        'route'        => $row[1] ?? null,
                        'associate_id' => $associate_id,
                        'methode_id'   => $methods?->id ?? null,
                        'filing_no'    => $filing_no,
                        'filing_date'  => $this->excelDate($row[9]),
                        'priority_no'  => null,
                        'priority_date' => null,
                        'added_by'     => $userId,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                }

                continue; // ننتقل للصف التالي
            }

            // لو الـ PCT مش موجود، ننشئ application جديد
            $ticketId = DB::table('pt_patent_tkts')->insertGetId([
                'application_title'  => $row[6] ?? 'N/A',
                'client_ref'        => $row[4] ?? null,
                'aipt_ref'          => $row[5] ?? null,
                'pct_no'             => $pct_no,
                'pct_date'           => $this->excelDate($row[8]),
                'methode_id'         => $methods?->id ?? null,
                'procedure_id'       => $procedures?->id ?? null,
                'added_by'           => $userId,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);

            // --------------------- العملاء ---------------------
            if (!empty($row[13])) {
                $clientNames = explode(',', $row[13]); // تقسيم على الفاصلة
                foreach ($clientNames as $clientName) {
                    $clientName = trim($clientName);
                    if (empty($clientName)) continue;

                    $client = DB::table('pt_clients')->where('client_name', $clientName)->first();
                    if (!$client) {
                        $clientId = DB::table('pt_clients')->insertGetId([
                            'client_name' => $clientName,
                            'country_id' => $country->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $clientId = $client->id;
                    }

                    DB::table('pt_clients_fks')->insert([
                        'table_id' => $ticketId,
                        'table_type' => 'pt_patent_tkts',
                        'pt_client_id' => $clientId,
                    ]);
                }
            }


            // --------------------- Applicants ---------------------
            if (!empty($row[14])) {
                $names = explode(',', $row[14]);
                foreach ($names as $name) {
                    $cleanName = trim(preg_replace('/[\(\)\[\]\{\}\'"]/', '', $name));
                    if (!empty($cleanName)) {
                        $applicant = DB::table('pt_applicants')->where('name', $cleanName)->first();
                        if ($applicant) {
                            DB::table('pt_applicants_fks')->insert([
                                'table_id' => $ticketId,
                                'table_type' => 'pt_patent_tkts',
                                'pt_applicant_id' => $applicant->id,
                            ]);
                        }
                    }
                }
            }

            // --------------------- Associates ---------------------
            $associate_id = null;
            if (!empty($row[12])) {
                $associateNames = explode(',', $row[12]);
                foreach ($associateNames as $assocName) {
                    $assocName = trim($assocName);
                    if (empty($assocName)) continue;

                    $associate = DB::table('pt_associates')->where('associate_name', $assocName)->first();
                    if (!$associate) {
                        $associateId = DB::table('pt_associates')->insertGetId([
                            'associate_name' => $assocName,
                            'country_id' => $country->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $associateId = $associate->id;
                    }

                    DB::table('pt_associates_fks')->insert([
                        'table_id' => $ticketId,
                        'table_type' => 'pt_patent_tkts',
                        'associate_id' => $associateId,
                    ]);
                }
            }

            // --------------------- Services ---------------------
            if (!empty($row[3])) {
                $service_types = DB::table('pt_service_types')
                    ->where('table_type', 'pt_patent_tkts')
                    ->where('service_name', $row[3])
                    ->first();

                if (!$service_types) {
                    $service_id = DB::table('pt_service_types')->insertGetId([
                        'service_name' => $row[3],
                        'table_type'   => 'pt_patent_tkts',
                        'added_by'     => $userId ?? 1,
                        'created_at'   => now(),
                        'updated_at'   => now(),
                    ]);
                } else {
                    $service_id = $service_types->id;
                }

                DB::table('pt_service_types_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => 'pt_patent_tkts',
                    'pt_service_type_id' => $service_id,
                ]);
            }

            // --------------------- Country Details ---------------------
            DB::table('pt_country_details_tkts')->insert([
                'table_id'      => $ticketId,
                'table_type'    => 'pt_patent_tkts',
                'country_id'    => $country->id,
                'route'         => $row[1] ?? null,
                'associate_id'  => $associate_id,
                'methode_id'    => $methods?->id ?? null,
                'filing_no'     => $filing_no,
                'filing_date'   => $this->excelDate($row[9]),
                'priority_no'   => null,
                'priority_date' => null,
                'added_by'      => $userId,
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            // --------------------- History ---------------------
            DB::table('pt_histories')->insert([
                'type' => 'Created',
                'comment' => 'Created to ticket',
                'file_path' => null,
                'table_id' => $ticketId,
                'table_type' => 'pt_patent_tkts',
                'added_by' => $userId,
                'created_at' => now()
            ]);

            $this->notificationService->notifyFromHistory(
                $ticketId,
                'pt_patent_tkts',
                'Created',
                'Application imported'
            );
        }
    }

    private function excelDate($value)
    {
        if (empty($value)) {
            return null;
        }

        // Case 1: If it's numeric (Excel serial date)
        if (is_numeric($value)) {
            try {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($value)
                    ->format('Y-m-d');
            } catch (\Exception $e) {
                return null;
            }
        }

        // Case 2: If it's a normal string date (6/21/2016, 2016-06-21, etc.)
        try {
            return \Carbon\Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            // Case 3: Invalid format (return null instead of breaking)
            return null;
        }
    }

    /* =========================
        SUB-APPLICATION / VERIFY
    ========================== */

    /**
     * Create a sub-application (recursive country detail)
     *
     * @return array{success: bool, error?: string}
     */
    public function createSubApplication($country_id, array $validated, $userId): array
    {
        try {
            DB::beginTransaction();

            // Create sub-application with table_type = 'pt_country_details_tkts' (recursive)
            $subApplicationId = DB::table('pt_country_details_tkts')->insertGetId([
                'table_id' => $country_id, // Parent country detail ID
                'table_type' => 'pt_country_details_tkts', // Recursive type
                'country_id' => $validated['country_id'],
                'route' => $validated['route'] ?? null,
                'filing_no' => $validated['filing_no'] ?? null,
                'filing_date' => $validated['filing_date'] ?? null,
                'priority_no' => $validated['priority_no'] ?? null,
                'priority_date' => $validated['priority_date'] ?? null,
                'pct_no' => $validated['pct_no'] ?? null,
                'pct_date' => $validated['pct_date'] ?? null,
                'associate_id' => $validated['associate_id'] ?? null,
                'methode_id' => $validated['methode_id'] ?? null,
                'procedure_id' => $validated['procedure_id'] ?? null,
                'added_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Add country FK
            DB::table('pt_country_fks')->insert([
                'table_id' => $subApplicationId,
                'table_type' => 'pt_country_details_tkts',
                'country_id' => $validated['country_id'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Add history
            DB::table('pt_histories')->insert([
                'type' => 'Created',
                'comment' => 'Created sub-application',
                'file_path' => null,
                'table_id' => $subApplicationId,
                'table_type' => 'pt_country_details_tkts',
                'added_by' => $userId,
                'created_at' => now()
            ]);

            $this->notificationService->notifyFromHistory(
                $subApplicationId,
                'pt_country_details_tkts',
                'Created',
                'Sub-application created'
            );

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating sub-application: ' . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function verify($id, $userId): void
    {
        DB::table('pt_country_details_tkts')
            ->where('id', $id)
            ->update([
                'verify'    => 1,
                'verify_by' => $userId,
                'verify_at' => now(),
                'updated_at' => now(),
            ]);

        $this->notificationService->notifyFromHistory(
            (int) $id,
            'pt_country_details_tkts',
            'verified',
            __('Application verified successfully.')
        );
    }
}
