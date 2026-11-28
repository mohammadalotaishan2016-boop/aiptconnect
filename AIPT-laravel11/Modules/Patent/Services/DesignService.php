<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Design tickets (pt_design_tkts): links, per-country details, deadlines, history and transactions.
 *
 * $input arrays are the request fields listed in DesignController (form field names, incl. typos
 * such as Periority_no).
 */
class DesignService
{
    private const TABLE_TYPE = 'pt_design_tkts';

    private const DETAIL_TYPE = 'pt_country_details_tkts';

    private const PATENT_DEPARTMENT_ID = 1;

    /**
     * Designs with their clients, applicants, countries, services, assignees and status names.
     */
    public function listQuery(): Builder
    {
        return DB::table('pt_design_tkts as t')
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
        WHERE couf.table_id = t.id AND couf.table_type = 'pt_design_tkts') as countries"),

                // الخدمات (services)
                DB::raw('(SELECT GROUP_CONCAT(s.service_name SEPARATOR ", ") FROM pt_service_types s
                JOIN pt_service_types_fks sf ON sf.pt_service_type_id = s.id
                WHERE sf.table_id = t.id) as services'),


                DB::raw('(SELECT GROUP_CONCAT(u.username SEPARATOR ", ") FROM users u
                JOIN pt_assigneds_fks uf ON uf.user_id  = u.id
                WHERE uf.table_id = t.id) as assigneds'),

                DB::raw('( SELECT GROUP_CONCAT(m.methode_name SEPARATOR ", ")  FROM pt_methodes m  WHERE m.id = t.methode_id  AND m.table_type = "pt_design_tkts") as methodsName')
            )
            ->orderBy('t.created_at', 'desc');
    }

    /**
     * @return array{data: \Illuminate\Support\Collection, clients: \Illuminate\Support\Collection, countries: \Illuminate\Support\Collection}
     */
    public function indexData(): array
    {
        return [
            'data' => $this->listQuery()->get(),
            'clients' => DB::table('pt_clients')->pluck('client_name'),
            'countries' => DB::table('pt_countries')->pluck('name'),
        ];
    }

    public function createFormData(): array
    {
        // Get methods/statuses for designs, fallback to all if none exist
        $methods = DB::table('pt_methodes')->where('table_type', self::TABLE_TYPE)->get();
        if ($methods->isEmpty()) {
            $methods = DB::table('pt_methodes')->get();
        }

        // Get procedures for designs, fallback to all if none exist
        $procedures = DB::table('pt_procedures')->where('table_type', self::TABLE_TYPE)->get();
        if ($procedures->isEmpty()) {
            $procedures = DB::table('pt_procedures')->get();
        }

        return [
            'clients' => DB::table('pt_clients')->get(),
            'applicants' => DB::table('pt_applicants')->get(),
            'associates' => DB::table('pt_associates')->get(),
            'countries' => DB::table('pt_countries')->get(),
            'methods' => $methods,
            'service_types' => DB::table('pt_service_types')->where('table_type', self::TABLE_TYPE)->get(),
            'procedures' => $procedures,
            'users' => DB::table('users')->where('department_id', (string) self::PATENT_DEPARTMENT_ID)->get(),
        ];
    }

    /**
     * Creates the design, its links, and one country detail per country (associate kept only if it belongs
     * to that country).
     */
    public function create(array $input, User $user): int
    {
        // تخزين البيانات الرئيسية
        $ticketId = DB::table('pt_design_tkts')->insertGetId([
            'client_ref'         => $input['client_ref'] ?? null,
            'aipt_ref'           => $input['aipt_ref'] ?? null,
            'design_title'       => $input['design_title'] ?? null,
            'filing_no'          => $input['filing_no'] ?? null,
            'filing_date'        => $input['filing_date'] ?? null,
            'registration_no'    => $input['registration_no'] ?? null,
            'registration_date'  => $input['registration_date'] ?? null,
            'application_status' => $input['application_status'] ?? null,
            'methode_id'         => $input['methode_id'] ?? null,
            'procedure_id'       => $input['procedure_id'] ?? null,
            'added_by'           => $user->id,
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        // إدخال العلاقات

        if (! empty($input['clients_fk'])) {
            foreach ($input['clients_fk'] as $id) {
                DB::table('pt_clients_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::TABLE_TYPE,
                    'pt_client_id' => $id,
                ]);
            }
        }
        if (! empty($input['assigneds_fk'])) {
            foreach ($input['assigneds_fk'] as $id) {
                DB::table('pt_assigneds_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::TABLE_TYPE,
                    'user_id' => $id,
                    'added_by' => $user->id,
                ]);
            }
        }

        if (! empty($input['applicants_fk'])) {
            foreach ($input['applicants_fk'] as $id) {
                DB::table('pt_applicants_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::TABLE_TYPE,
                    'pt_applicant_id' => $id,
                ]);
            }
        }

        if (! empty($input['associate_fk'])) {
            foreach ($input['associate_fk'] as $id) {
                DB::table('pt_associates_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::TABLE_TYPE,
                    'associate_id' => $id,
                ]);
            }
        }

        if (! empty($input['countries_fk'])) {
            foreach ($input['countries_fk'] as $id) {

                // أول إدخال في pt_country_fks
                DB::table('pt_country_fks')->insert([
                    'table_id'    => $ticketId,
                    'table_type'  => self::TABLE_TYPE,
                    'country_id'  => $id,
                ]);

                DB::table('pt_country_details_tkts')->insert([
                    'table_id'     => $ticketId,
                    'table_type'   => self::TABLE_TYPE,
                    'country_id'   => $id,
                    'route'        => $input['route'] ?? null,
                    'associate_id' => $this->associateForCountry($input['associate_fk'][$id] ?? null, $id),
                    'methode_id'   => $input['methode_id'] ?? null,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);
            }
        }

        if (! empty($input['services_fk'])) {
            foreach ($input['services_fk'] as $id) {
                DB::table('pt_service_types_fks')->insert([
                    'table_id' => $ticketId,
                    'table_type' => self::TABLE_TYPE,
                    'pt_service_type_id' => $id,
                ]);
            }
        }

        if ($ticketId) {
            // KNOWN BUG (P-12, not fixed): $id is the last value of the loops above, not $ticketId.
            DB::table('pt_histories')->insert([
                'type' => 'Created',
                'comment' => 'Created to ticket',
                'file_path' => null,
                'table_id' => $id,
                'table_type' => self::TABLE_TYPE,
                'added_by' => $user->id,
                'created_at' => now()
            ]);
        }

        return $ticketId;
    }

    public function editData(int $id): array
    {
        $application = $this->designWithPriority($id);

        return [
            'application' => $application,
            'clients' => DB::table('pt_clients')->get(),
            'applicants' => DB::table('pt_applicants')->get(),
            'associates' => DB::table('pt_associates')->get(),
            'countries' => DB::table('pt_countries')->get(),
            'service_types' => DB::table('pt_service_types')->where('table_type', self::TABLE_TYPE)->get(),
            'users' => DB::table('users')->where('department_id', (string) self::PATENT_DEPARTMENT_ID)->get(),
            'procedures' => DB::table('pt_procedures')->where('table_type', self::TABLE_TYPE)->get(),
            'methods' => DB::table('pt_methodes')->where('table_type', self::TABLE_TYPE)->get(),
            'country_details' => DB::table('pt_country_details_tkts')->where('table_type', self::TABLE_TYPE)
                ->where('table_id', $id)->get(),
            'histories' => DB::table('pt_histories')
                ->leftJoin('users', 'users.id', '=', 'pt_histories.added_by')
                ->where('table_id', $id)
                ->where('table_type', self::TABLE_TYPE)
                ->orderBy('pt_histories.created_at', 'desc')
                ->select('pt_histories.*', 'users.name as added_by_name')
                ->get(),
            // العلاقات المرتبطة
            'client_ids' => $this->linkedIds('pt_clients_fks', 'pt_client_id', $id),
            'associates_fks' => $this->linkedIds('pt_associates_fks', 'associate_id', $id),
            'applicant_ids' => $this->linkedIds('pt_applicants_fks', 'pt_applicant_id', $id),
            'country_ids' => $this->linkedIds('pt_country_fks', 'country_id', $id),
            'service_types_ids' => $this->linkedIds('pt_service_types_fks', 'pt_service_type_id', $id),
            'assigneds_ids' => $this->linkedIds('pt_assigneds_fks', 'user_id', $id),
            // المدد النهائية المرتبطة بالحالة والدولة
            'deadlines' => DB::table('pt_method_deadline_fks as d')
                ->join('pt_methodes as m', 'm.id', '=', 'd.method_id')
                ->join('pt_countries as c', 'c.id', '=', 'd.country_id')
                ->select('d.*', 'm.methode_name as method_name', 'c.name as country_name')
                ->where('d.table_id', $id)
                ->where('d.table_type', self::TABLE_TYPE)
                ->get(),
            'has_deadline' => $this->deadlinesFor($application),
            'pt_deadline' => DB::table('pt_messages')
                ->where('table_id', '=', $id)
                ->where('table_type', '=', self::TABLE_TYPE)
                ->get(),
        ];
    }

    /**
     * Data for the country detail page.
     *
     * KNOWN ISSUE (same as P-02, not fixed): inserts one pt_messages reminder per deadline on every page view.
     */
    public function countryDetailsPageData(int $countryDetailId): array
    {
        $countryDetails = DB::table('pt_country_details_tkts')
            ->where('id', $countryDetailId)
            ->where('table_type', self::TABLE_TYPE)
            ->first();

        $application = DB::table('pt_design_tkts')->where('id', $countryDetails->table_id)->first();

        $has_deadline = $this->deadlinesFor($countryDetails);

        foreach ($has_deadline as $deadline) {
            $deadline = (object) $deadline;

            DB::table('pt_messages')->insert([
                "table_id"      => $application->id,
                "table_type"    => self::TABLE_TYPE,
                "message"       => "A reminder before the deadline  " . $deadline->method .
                    " for this Country " . $deadline->country .
                    ". Request calculated by " . $deadline->filing_type,
                "date"          => $deadline->deadline_date,
                "department_id" => self::PATENT_DEPARTMENT_ID,
                "status"        => 0,
                "created_at"    => now()
            ]);
        }

        return [
            'countryDetails' => $countryDetails,
            'countries' => DB::table('pt_countries')->get(),
            'methods' => DB::table('pt_methodes')->where('table_type', self::TABLE_TYPE)->get(),
            'associates' => DB::table('pt_associates')->get(),
            'users' => DB::table('users')->where('department_id', (string) self::PATENT_DEPARTMENT_ID)->get(),
            'assigneds_ids' => DB::table('pt_assigneds_fks')
                ->where('table_type', self::DETAIL_TYPE)
                ->where('table_id', $countryDetails->id)
                ->pluck('user_id')
                ->toArray(),
            'has_deadline' => $has_deadline,
            'histories' => DB::table('pt_histories')
                ->leftJoin('users', 'users.id', '=', 'pt_histories.added_by')
                ->where('table_id', $countryDetails->id)
                ->where('table_type', self::DETAIL_TYPE)
                ->orderBy('pt_histories.created_at', 'desc')
                ->select('pt_histories.*', 'users.name as added_by_name')
                ->paginate(5),
            'application' => $application,
        ];
    }

    public function findCountryDetails($id): ?object
    {
        return DB::table('pt_country_details_tkts')
            ->where('id', $id)
            ->where('table_type', self::TABLE_TYPE)
            ->first();
    }

    /**
     * Updates a country detail: data + checklist, associates, assignees, history, main and sub deadlines, note —
     * all in one transaction.
     *
     * @param callable $saveNoteFile the controller's validation + file storage for the note, called inside the
     *                               transaction at the same point as the old fileUploadPost(); returns the note or null
     * @return array{success: bool, error?: string}
     */
    public function updateCountryDetails(object $countryDetails, array $input, User $user, callable $saveNoteFile): array
    {
        $id = $countryDetails->id;
        $application = $this->designWithPriority($countryDetails->table_id);

        DB::beginTransaction();

        try {
            // تجهيز attachment
            $defaultAttachment = [
                'poa' => 0,
                'doa' => 0,
                'correct_Translation' => 0,
                'priority_Document' => 0
            ];

            $finalAttachment = array_merge($defaultAttachment, $input['attachment'] ?? []);
            $finalAttachment = array_map('intval', $finalAttachment);

            // تحديث البيانات الأساسية
            DB::table('pt_country_details_tkts')->where('id', $id)->update([
                'route'           => $input['route'] ?? null,
                'aipt_ref'        => $input['aipt_ref'] ?? null,
                'client_ref'      => $input['client_ref'] ?? null,
                'filing_date'     => $input['filing_date'] ?? null,
                'filing_no'       => $input['filing_no'] ?? null,
                'priority_no'     => $input['Periority_no'] ?? null,
                'priority_date'   => $input['Periority_date'] ?? null,
                'methode_id'      => $input['methode_id'] ?? null,
                'attachment'      => json_encode($finalAttachment),
                'updated_at'      => now(),
            ]);

            // تحديث الوسطاء
            DB::table('pt_associates_fks')->where([
                ['table_id', '=', $countryDetails->id],
                ['table_type', '=', self::DETAIL_TYPE]
            ])->delete();

            foreach ((array) ($input['associates_fks'] ?? null) as $associateId) {
                DB::table('pt_associates_fks')->insert([
                    'associate_id' => $associateId,
                    'table_id'     => $countryDetails->id,
                    'table_type'   => self::DETAIL_TYPE,
                    'added_by'     => $user->id,
                    'created_at'   => now(),
                    'updated_at'   => now(),
                ]);

                // One history row per associate (as before), filed under the design table type.
                $this->addHistory(
                    'associate update',
                    'Updated associates: [' . implode(',', $input['associates_fks']) . ']',
                    $id,
                    self::TABLE_TYPE,
                    $user
                );
            }

            // تحديث المستخدمين المعينين
            DB::table('pt_assigneds_fks')->where([
                ['table_id', '=', $countryDetails->id],
                ['table_type', '=', self::DETAIL_TYPE]
            ])->delete();

            foreach ((array) ($input['assigneds_fk'] ?? null) as $userId) {
                DB::table('pt_assigneds_fks')->insert([
                    'user_id'    => $userId,
                    'table_id'   => $countryDetails->id,
                    'table_type' => self::DETAIL_TYPE,
                    'created_at' => now(),
                ]);
            }

            // إضافة سجل في جدول history
            $this->addHistory('status update', 'updated', $id, self::DETAIL_TYPE, $user);

            // تحديث أو إدخال الـ Main Deadline
            $methodeId = $input['methode_id'] ?? null;
            $dateType = $input['date_type'] ?? null;
            $method = DB::table('pt_methodes')->where('id', $methodeId)->first();
            if ($method && $method->has_deadline == 1) {

                // احسب التاريخ حسب نوعه
                // KNOWN ISSUE (same as P-05): Periority_date is not a column of the design query.
                $dateValue = match ($dateType) {
                    'manual'    => $input['manual_date'] ?? null,
                    'Periority' => $application->Periority_date,
                    'pct'       => $application->pct_date,
                    default     => null
                };

                // امسح أي deadline قديم
                DB::table('pt_method_deadline_fks')
                    ->where('table_id', $countryDetails->id)
                    ->where('table_type', self::DETAIL_TYPE)
                    ->where('method_id', '!=', $methodeId)
                    ->delete();

                // أضف deadline جديد فقط
                if ($dateType != null) {
                    DB::table('pt_method_deadline_fks')->updateOrInsert(
                        [
                            'table_id'   => $countryDetails->id,
                            'table_type' => self::DETAIL_TYPE,
                            'method_id'  => $methodeId,
                            'country_id' => $countryDetails->country_id,
                            'date_type'  => $dateType,
                        ],
                        [
                            'date'       => $dateValue,
                            'added_by'   => $user->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            // تحديث الـ deadlines الفرعية (لو موجودة)
            if (isset($input['deadlines']) && is_array($input['deadlines'])) {
                foreach ($input['deadlines'] as $dl) {

                    if (!isset($dl['id']) || empty($dl['id'])) {
                        continue; // تجاهل العناصر غير المرتبطة بسجل
                    }

                    // تحقق من السجل الموجود
                    $existing = DB::table('pt_method_deadline_fks')
                        ->where('id', (int) $dl['id'])
                        ->where('table_id', $id)
                        ->where('table_type', self::DETAIL_TYPE)
                        ->first();

                    if (!$existing) {
                        continue; // لو مش لاقي السجل أو مش تبع نفس الصفحة
                    }

                    DB::table('pt_method_deadline_fks')
                        ->where('id', (int) $dl['id'])
                        ->update([
                            'deadline_add' => $dl['deadline_date'] ?? null,
                            'added_by'     => $user->id,
                            'updated_at'   => now(),
                        ]);
                }
            }

            // رفع الملفات أو الكومنت إن وُجد
            $note = $saveNoteFile();
            if ($note) {
                $this->addNote($countryDetails->id, self::DETAIL_TYPE, $note, $user);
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
     * @return array{data: object|null, results: array}
     */
    public function showData(int $id): array
    {
        $data = DB::table('pt_design_tkts as t')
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
                WHERE couf.table_id = t.id AND couf.table_type = 'pt_design_tkts'
            ) as countries"),
                DB::raw('(SELECT GROUP_CONCAT(s.service_name SEPARATOR ", ") FROM pt_service_types s
                JOIN pt_service_types_fks sf ON sf.pt_service_type_id = s.id
                WHERE sf.table_id = t.id) as services'),
                DB::raw('(SELECT GROUP_CONCAT(u.username SEPARATOR ", ") FROM users u
                JOIN pt_assigneds_fks uf ON uf.user_id  = u.id
                WHERE uf.table_id = t.id) as assigneds'),
                DB::raw('(SELECT methode_name FROM pt_methodes m
                WHERE m.id = t.methode_id AND m.table_type = "pt_design_tkts") as methodsName')
            )
            ->where('t.id', $id)
            ->first();

        return ['data' => $data, 'results' => $this->deadlinesFor($data)];
    }

    /**
     * Updates the design and replaces its associates, clients, applicants and assignees; adds new countries.
     *
     * KNOWN BUG (P-13, not fixed): assignees are deleted by table_id only (no table_type), so rows of
     * other tables with the same id are deleted too.
     *
     * @param callable $saveNoteFile see updateCountryDetails()
     * @return array{success: bool, error?: string}
     */
    public function update($id, array $input, User $user, callable $saveNoteFile): array
    {
        DB::beginTransaction();

        try {
            // تحديث البيانات الأساسية
            DB::table('pt_design_tkts')
                ->where('id', $id)
                ->update([
                    "application_status" => $input['application_status'] ?? null,
                    'client_ref'         => $input['client_ref'] ?? null,
                    'aipt_ref'           => $input['aipt_ref'] ?? null,
                    'design_title'       => $input['application_title'] ?? $input['design_title'] ?? null,
                    'filing_no'          => $input['filing_no'] ?? null,
                    'filing_date'        => $input['filing_date'] ?? null,
                    'registration_no'    => $input['registration_no'] ?? null,
                    'registration_date'  => $input['registration_date'] ?? null,
                    'methode_id'         => $input['methode_id'] ?? null,
                    'procedure_id'       => $input['procedure_id'] ?? null,
                    'updated_at'         => now(),
                ]);

            // تحديث علاقات الوسطاء (associates)
            DB::table('pt_associates_fks')->where('table_id', $id)->where('table_type', self::TABLE_TYPE)->delete();
            if (! empty($input['associates_fks'])) {
                foreach ($input['associates_fks'] as $associateId) {
                    DB::table('pt_associates_fks')->insert([
                        'associate_id' => $associateId,
                        'table_id' => $id,
                        'table_type' => self::TABLE_TYPE,
                        'added_by' => $user->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // تحديث علاقات العملاء (clients)
            DB::table('pt_clients_fks')->where('table_id', $id)->where('table_type', self::TABLE_TYPE)->delete();
            if (! empty($input['clients_fk'])) {
                foreach ($input['clients_fk'] as $clientId) {
                    DB::table('pt_clients_fks')->insert([
                        'pt_client_id' => $clientId,
                        'table_id' => $id,
                        'table_type' => self::TABLE_TYPE,
                    ]);
                }
            }

            // تحديث علاقات المتقدمين (applicants)
            DB::table('pt_applicants_fks')->where('table_id', $id)->where('table_type', self::TABLE_TYPE)->delete();
            if (! empty($input['applicants_fk'])) {
                foreach ($input['applicants_fk'] as $applicantId) {
                    DB::table('pt_applicants_fks')->insert([
                        'pt_applicant_id' => $applicantId,
                        'table_id' => $id,
                        'table_type' => self::TABLE_TYPE,
                    ]);
                }
            }

            if (! empty($input['countries_fk'])) {
                foreach ($input['countries_fk'] as $countryId) {

                    // أدخل الدولة فقط إذا لم تكن موجودة مسبقاً في pt_country_fks
                    $existsInCountries = DB::table('pt_country_fks')
                        ->where('table_id', $id)
                        ->where('table_type', self::TABLE_TYPE)
                        ->where('country_id', $countryId)
                        ->exists();

                    if (!$existsInCountries) {
                        DB::table('pt_country_fks')->insert([
                            'table_id'    => $id,
                            'table_type'  => self::TABLE_TYPE,
                            'country_id'  => $countryId,
                        ]);
                    }

                    $associate_id = $this->associateForCountry($input['associate_fk'][$countryId] ?? null, $countryId);

                    // أدخل فقط إذا ما كانت الدولة غير موجودة في country_details
                    $existsInDetails = DB::table('pt_country_details_tkts')
                        ->where('table_id', $id)
                        ->where('table_type', self::TABLE_TYPE)
                        ->where('country_id', $countryId)
                        ->exists();

                    if (!$existsInDetails) {
                        DB::table('pt_country_details_tkts')->insert([
                            'table_id'     => $id,
                            'table_type'   => self::TABLE_TYPE,
                            'country_id'   => $countryId,
                            'route'        => $input['route'] ?? null,
                            'associate_id' => $associate_id,
                            'methode_id'   => $input['methode_id'] ?? null,
                            'created_at'   => now(),
                            'updated_at'   => now(),
                        ]);
                    }
                }
            }

            // تحديث المستخدمين المعينين (assigned users)
            DB::table('pt_assigneds_fks')->where('table_id', $id)->delete();
            if (! empty($input['assigneds_fk'])) {
                foreach ($input['assigneds_fk'] as $userId) {
                    DB::table('pt_assigneds_fks')->insert([
                        'user_id' => $userId,
                        'table_id' => $id,
                        'table_type' => self::TABLE_TYPE,
                        'created_at' => now(),
                    ]);
                }
            }

            if ($id) {
                $this->addHistory('status update', 'updateds to ticket', $id, self::TABLE_TYPE, $user);
            }

            $note = $saveNoteFile();
            if ($note) {
                $this->addNote($id, self::TABLE_TYPE, $note, $user);
            }

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {

            DB::rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Deletes the design with its links, deadlines and country details.
     */
    public function delete(int $id): void
    {
        // حذف العلاقات المرتبطة
        foreach (['pt_clients_fks', 'pt_applicants_fks', 'pt_country_fks', 'pt_service_types_fks', 'pt_method_deadline_fks', 'pt_country_details_tkts'] as $table) {
            DB::table($table)->where('table_id', $id)->where('table_type', self::TABLE_TYPE)->delete();
        }

        // حذف التذكرة نفسها
        DB::table('pt_design_tkts')->where('id', $id)->delete();
    }

    public function find(int $id): ?object
    {
        return DB::table('pt_design_tkts')->where('id', $id)->first();
    }

    /**
     * @return array{transactions: \Illuminate\Support\Collection, transactionTypes: \Illuminate\Support\Collection, clients: \Illuminate\Support\Collection, countries: \Illuminate\Support\Collection}
     */
    public function transactionsPageData(int $id): array
    {
        return [
            'transactions' => DB::table('pt_transactions')
                ->where('patent_id', $id)
                ->orderBy('created_at', 'desc')
                ->get(),
            'transactionTypes' => DB::table('actions_type_transactions')
                ->where('department_id', self::PATENT_DEPARTMENT_ID)
                ->orderBy('name')
                ->get(),
            'clients' => $this->designClients($id),
            'countries' => DB::table('pt_countries')->orderBy('name')->get(),
        ];
    }

    /**
     * Pending transaction with a DSG-TXN-000123 reference, plus a history row.
     */
    public function createTransaction(int $designId, array $input, User $user): void
    {
        $referenceNo = $this->nextReferenceNo();

        // Calculate USD amount if exchange rate provided
        $exchangeRate = $input['exchange_rate'] ?? 1.0;
        $amountUsd = $input['amount'] * $exchangeRate;

        DB::table('pt_transactions')->insert([
            'reference_no' => $referenceNo,
            'patent_id' => $designId,
            'transaction_type_id' => $input['transaction_type_id'],
            'target_type' => $input['target_type'] ?? 'clients',
            'target_id' => $input['target_id'] ?? null,
            'country' => $input['country'] ?? null,
            'amount' => $input['amount'],
            'amount_usd' => $amountUsd,
            'currency' => $input['currency'],
            'exchange_rate' => $exchangeRate,
            'transaction_date' => $input['transaction_date'] ?? null,
            'deadline' => $input['deadline'] ?? null,
            'description' => $input['description'] ?? null,
            'status' => 'pending',
            'bill_status' => 'not_billed',
            'created_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->addHistory('Transaction Created', 'Transaction created: ' . $referenceNo, $designId, self::TABLE_TYPE, $user);
    }

    /**
     * One pending "filing" transaction (amount 0) per country detail that has a filing date.
     *
     * @return int number of transactions created
     */
    public function syncToTransactions(int $designId, User $user): int
    {
        $countryDetails = DB::table('pt_country_details_tkts')
            ->where('table_id', $designId)
            ->where('table_type', self::TABLE_TYPE)
            ->get();

        $clients = $this->designClients($designId);

        // Get default transaction type for filing
        $filingTransactionType = DB::table('actions_type_transactions')
            ->where('department_id', self::PATENT_DEPARTMENT_ID)
            ->where('name', 'LIKE', '%filing%')
            ->first();

        $transactionsCreated = 0;

        foreach ($countryDetails as $countryDetail) {
            $country = DB::table('pt_countries')->where('id', $countryDetail->country_id)->first();

            // Create filing transaction if filing date exists
            if ($countryDetail->filing_date && $filingTransactionType) {
                DB::table('pt_transactions')->insert([
                    'reference_no' => $this->nextReferenceNo(),
                    'patent_id' => $designId,
                    'transaction_type_id' => $filingTransactionType->id,
                    'target_type' => 'clients',
                    'target_id' => $clients->first()->id ?? null,
                    'country' => $country->code ?? $country->name,
                    'amount' => 0,
                    'amount_usd' => 0,
                    'currency' => 'USD',
                    'exchange_rate' => 1.0,
                    'transaction_date' => $countryDetail->filing_date,
                    'description' => 'Filing transaction for ' . ($country->name ?? 'Unknown Country'),
                    'status' => 'pending',
                    'bill_status' => 'not_billed',
                    'created_by' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $transactionsCreated++;
            }
        }

        $this->addHistory('Transactions Synced', "Synced {$transactionsCreated} transactions from design data", $designId, self::TABLE_TYPE, $user);

        return $transactionsCreated;
    }

    /**
     * Deadline rows of a design / country detail with the computed deadline date and remaining days.
     * Empty when its status has no deadline.
     */
    private function deadlinesFor($application): array
    {
        if (!$application || !$application->methode_id) {
            return [];
        }

        $hasDeadline = DB::table('pt_methodes')->where('id', $application->methode_id)->value('has_deadline');

        if ($hasDeadline != 1) {
            return [];
        }
        $methodeDeadlines = DB::table('pt_method_deadline_fks')
            ->where('method_id', $application->methode_id)
            ->where('table_id', $application->id)
            ->where('table_type', self::DETAIL_TYPE)
            ->get();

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
                    'remaining_days' => (int) now()->diffInDays($deadlineDate, false),
                    'is_done' => $methode->is_done,
                    'done_by' => $methode->done_by,
                ];
            }
        }

        return $results;
    }

    /**
     * The design with the earliest priority no/date of its country details.
     */
    private function designWithPriority($id): ?object
    {
        return DB::table('pt_design_tkts as t')
            ->select([
                't.*',
                DB::raw('(SELECT cdt.priority_no
                  FROM pt_country_details_tkts cdt
                  WHERE cdt.table_id = t.id
                  AND cdt.table_type = "pt_design_tkts"
                  AND cdt.priority_date IS NOT NULL
                  ORDER BY cdt.priority_date ASC
                  LIMIT 1) as priority_no'),

                DB::raw('(SELECT cdt.priority_date
                  FROM pt_country_details_tkts cdt
                  WHERE cdt.table_id = t.id
                  AND cdt.table_type = "pt_design_tkts"
                  AND cdt.priority_date IS NOT NULL
                  ORDER BY cdt.priority_date ASC
                  LIMIT 1) as priority_date'),
            ])
            ->where('t.id', $id)
            ->first();
    }

    /**
     * The associate only if it belongs to the country, else null.
     */
    private function associateForCountry($associateId, $countryId)
    {
        if ($associateId) {
            $belongs = DB::table('pt_associates')
                ->where('id', $associateId)
                ->where('country_id', $countryId)
                ->exists();

            if (! $belongs) {
                return null;
            }
        }

        return $associateId;
    }

    private function linkedIds(string $table, string $column, int $designId): array
    {
        return DB::table($table)
            ->where('table_type', self::TABLE_TYPE)
            ->where('table_id', $designId)
            ->pluck($column)
            ->toArray();
    }

    private function designClients(int $designId)
    {
        return DB::table('pt_clients as c')
            ->join('pt_clients_fks as cf', 'c.id', '=', 'cf.pt_client_id')
            ->where('cf.table_id', $designId)
            ->where('cf.table_type', self::TABLE_TYPE)
            ->select('c.id', 'c.client_name')
            ->get();
    }

    private function nextReferenceNo(): string
    {
        return 'DSG-TXN-' . str_pad(DB::table('pt_transactions')->max('id') + 1, 6, '0', STR_PAD_LEFT);
    }

    private function addHistory(string $type, string $comment, $tableId, string $tableType, User $user): void
    {
        DB::table('pt_histories')->insert([
            'type' => $type,
            'comment' => $comment,
            'file_path' => null,
            'table_id' => $tableId,
            'table_type' => $tableType,
            'added_by' => $user->id,
            'created_at' => now()
        ]);
    }

    /**
     * The database part of the old fileUploadPost(): the "Notes" history row, then its log line.
     *
     * @param array $note ['comment' => string, 'file_path' => ?string, 'log' => string] from the controller
     */
    private function addNote($tableId, string $tableType, array $note, User $user): void
    {
        DB::table('pt_histories')->insert([
            'type' => 'Notes',
            'comment' => $note['comment'],
            'file_path' => $note['file_path'],
            'table_id' => $tableId,
            'table_type' => $tableType,
            'added_by' => $user->id,
            'created_at' => now()
        ]);

        Log::info($note['log']);
    }
}
