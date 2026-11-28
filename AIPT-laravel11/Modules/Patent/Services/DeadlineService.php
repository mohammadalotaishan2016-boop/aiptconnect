<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Open deadlines of patent country details (pt_method_deadline_fks) and marking them done.
 */
class DeadlineService
{
    public function __construct(
        protected PatentNotificationService $notificationService
    ) {
    }

    /**
     * Open deadlines with the computed deadline date: base date + country deadline days,
     * or the manual date (deadline_add) when set.
     *
     * @param array $filters only filled values: aipt_ref, country_id, method_id
     */
    public function openDeadlines(array $filters): array
    {
        $rawDeadlines = DB::table('pt_method_deadline_fks as d')
            ->join('pt_country_details_tkts as cd', 'd.table_id', '=', 'cd.id')
            ->join('pt_countries as c', 'd.country_id', '=', 'c.id')
            ->join('pt_methodes as m', 'd.method_id', '=', 'm.id')
            ->join('pt_patent_tkts as t', 'cd.table_id', '=', 't.id')
            ->select(
                'd.id',
                'cd.id as deadline_id',
                'd.is_done as is_done',
                'd.done_by as done_by',
                'd.date',
                'd.deadline_add',
                'd.date_type',
                'd.method_id',
                'd.country_id',
                'cd.filing_no',
                't.aipt_ref',
                't.id as ticket_id',
                'c.name as country_name',
                'm.methode_name'
            )
            // Exclude deadlines that are marked as done
            ->where(function ($q) {
                $q->where('d.is_done', 0)
                    ->orWhereNull('d.is_done');
            })
            ->when(isset($filters['aipt_ref']), fn ($query) => $query->where('t.aipt_ref', 'like', '%' . $filters['aipt_ref'] . '%'))
            ->when(isset($filters['country_id']), fn ($query) => $query->where('d.country_id', $filters['country_id']))
            ->when(isset($filters['method_id']), fn ($query) => $query->where('d.method_id', $filters['method_id']))
            ->get();

        // نجيب أسماء الدول والميثودز مرة واحدة
        $countryNames = DB::table('pt_countries')->pluck('name', 'id')->toArray();
        $methodNames = DB::table('pt_methodes')->pluck('methode_name', 'id')->toArray();

        $results = [];

        foreach ($rawDeadlines as $row) {
            if (empty($row->date) && empty($row->deadline_add)) continue;
            $deadlineInfo = DB::table('pt_country_deadlines')
                ->where('methode_id', $row->method_id)
                ->where('country_id', $row->country_id)
                ->first();

            if (!$deadlineInfo || empty($deadlineInfo->deadline_value)) continue;

            preg_match('/(\d+)/', $deadlineInfo->deadline_value, $matches);
            $days = isset($matches[1]) ? intval($matches[1]) : 0;

            $filingDate = Carbon::parse($row->date);
            $deadlineDate = $filingDate->copy()->addDays((int) $days);

            if (!empty($row->deadline_add)) {
                $deadlineDate = Carbon::parse($row->deadline_add);
            }

            $results[] = [
                'id'              => $row->deadline_id,
                'id_methode'      => $row->id,
                'aipt_ref'        => $row->aipt_ref,
                'country'         => $countryNames[$row->country_id] ?? 'Unknown',
                'method'          => $methodNames[$row->method_id] ?? 'Unknown',
                'filing_type'     => $row->date_type,
                'filing_date'     => $filingDate->toDateString(),
                'filing_no'       => $row->filing_no,
                'deadline_value'  => $deadlineInfo->deadline_value,
                'deadline_date'   => $deadlineDate->toDateString(),
                'remaining_days'  => (int) now()->diffInDays($deadlineDate, false),
                'is_done'         => $row->is_done,
                'done_by'         => $row->done_by,
            ];
        }

        return $results;
    }

    /**
     * @return array{countries: Collection, methods: Collection}
     */
    public function filterOptions(): array
    {
        return [
            'countries' => DB::table('pt_countries')->get(),
            'methods' => DB::table('pt_methodes')->get(),
        ];
    }

    /**
     * Rows for the AJAX table: deadline = country detail filing date + deadline_add days.
     *
     * KNOWN ISSUES (P-15, not fixed): reads t.client_id / t.associate_id / t.application_type, which
     * pt_patent_tkts may not have, and done_by is not selected.
     *
     * @param array $filters only filled values: aipt_ref, country_id, method_id, client_id, associate_id
     */
    public function tableRows(array $filters): Collection
    {
        return DB::table('pt_method_deadline_fks as d')
            ->join('pt_country_details_tkts as cd', 'd.table_id', '=', 'cd.id')
            ->join('pt_countries as c', 'd.country_id', '=', 'c.id')
            ->join('pt_methodes as m', 'd.method_id', '=', 'm.id')
            ->join('pt_patent_tkts as t', 'cd.table_id', '=', 't.id')
            ->leftJoin('pt_clients as cl', 't.client_id', '=', 'cl.id')
            ->leftJoin('pt_associates as a', 't.associate_id', '=', 'a.id')
            ->select(
                'd.id',
                'cd.id as deadline_id',
                'd.is_done as is_done',
                'd.date',
                'd.deadline_add',
                'd.date_type',
                't.aipt_ref',
                'c.name as country',
                'm.methode_name as method',
                't.application_type as filing_type',
                'cd.filing_date',
                'cd.filing_no',
                'cl.client_name',
                'a.associate_name'
            )
            // Exclude deadlines that are marked as done
            ->where(function ($q) {
                $q->where('d.is_done', 0)
                    ->orWhereNull('d.is_done');
            })
            ->when(isset($filters['aipt_ref']), fn ($query) => $query->where('t.aipt_ref', 'like', '%' . $filters['aipt_ref'] . '%'))
            ->when(isset($filters['country_id']), fn ($query) => $query->where('c.id', $filters['country_id']))
            ->when(isset($filters['method_id']), fn ($query) => $query->where('m.id', $filters['method_id']))
            ->when(isset($filters['client_id']), fn ($query) => $query->where('cl.id', $filters['client_id']))
            ->when(isset($filters['associate_id']), fn ($query) => $query->where('a.id', $filters['associate_id']))
            ->get()
            ->map(function ($row) {
                $filingDate = $row->filing_date;
                $daysToAdd = intval($row->deadline_add ?? 0);
                $deadlineDate = $filingDate ? Carbon::parse($filingDate)->addDays((int) $daysToAdd) : null;
                return [
                    'id' => $row->deadline_id,
                    'aipt_ref' => $row->aipt_ref,
                    'country' => $row->country,
                    'method' => $row->method,
                    'filing_type' => $row->filing_type,
                    'filing_date' => $filingDate,
                    'filing_no' => $row->filing_no,
                    'deadline_value' => $row->deadline_add . ' days',
                    'deadline_date' => $deadlineDate ? $deadlineDate->format('Y-m-d') : 'N/A',
                    'remaining_days' => $deadlineDate ? (int) $deadlineDate->diffInDays(now(), false) * -1 : 0,
                    'is_done' => $row->is_done,
                    'done_by' => $row->done_by
                ];
            });
    }

    /**
     * Marks (or unmarks) a deadline done, writes the history row and notifies.
     *
     * @return string the history comment, e.g. "Marked as done: Examination Egypt"
     */
    public function markDone(int $id, bool $isDone, User $user): string
    {
        DB::table('pt_method_deadline_fks')
            ->where('id', $id)
            ->update([
                'is_done' => $isDone ? 1 : 0,
                'done_by' => $user->id
            ]);

        // Get method name for logging
        $method = DB::table('pt_method_deadline_fks as cd')
            ->join('pt_methodes as m', 'cd.method_id', '=', 'm.id')
            ->join('pt_countries as z', 'cd.country_id', '=', 'z.id')
            ->where('cd.id', $id)
            ->select('m.methode_name', 'cd.table_id', 'z.name')
            ->first();

        $comment = ($isDone ? 'Marked as done: ' : 'Unmarked done: ') . ($method->methode_name ?? 'Unknown') . ' ' . ($method->name ?? 'Unknown');

        DB::table('pt_histories')->insert([
            'type' => 'deadline done',
            'comment' => $comment,
            'file_path' => null,
            'table_id' => $method->table_id,
            'table_type' => 'pt_country_details_tkts',
            'added_by' => $user->id,
            'created_at' => now(),
        ]);

        $this->notificationService->notifyFromHistory(
            (int) $method->table_id,
            'pt_country_details_tkts',
            'deadline done',
            $comment
        );

        return $comment;
    }
}
