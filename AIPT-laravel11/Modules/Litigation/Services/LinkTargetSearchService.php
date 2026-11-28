<?php

namespace Modules\Litigation\Services;

use Illuminate\Support\Facades\DB;

/**
 * Search for the "Link Related Case" select on the case edit page: the tickets of one department,
 * by AIPT ref or name, in the {results, pagination} shape Select2 expects.
 */
class LinkTargetSearchService
{
    private const PER_PAGE = 20;

    /** per link type (li_cases_ids.type): table, the two searched columns, and whether it has deleted_at */
    private const TARGETS = [
        1 => ['table' => 'pt_patent_tkts', 'ref' => 'aipt_ref', 'name' => 'application_title', 'soft' => false],
        2 => ['table' => 'trade_mark_tickets', 'ref' => 'aiptref', 'name' => 'trademark_name', 'soft' => true],
        3 => ['table' => 'tmw_drafts', 'ref' => 'filing_no', 'name' => 'Applicant', 'soft' => false],
        4 => ['table' => 'li_cases', 'ref' => 'aiptref', 'name' => 'title', 'soft' => true],
    ];

    public function search(int $type, string $term, int $page, int $caseId): array
    {
        $target = self::TARGETS[$type];

        $rows = DB::table($target['table'])
            ->select('id', $target['ref'] . ' as ref', $target['name'] . ' as name')
            ->when($term !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->where($target['ref'], 'like', "%{$term}%")
                ->orWhere($target['name'], 'like', "%{$term}%")))
            ->when($target['soft'], fn ($query) => $query->whereNull('deleted_at'))
            // a case is not linked to itself
            ->when($type === 4, fn ($query) => $query->where('id', '!=', $caseId))
            ->orderByDesc('id')
            ->simplePaginate(self::PER_PAGE, ['*'], 'page', $page);

        return [
            'results' => $rows->getCollection()->map(fn ($row) => [
                'id' => $row->id,
                'text' => $this->label($row->ref, $row->name, $row->id),
            ])->values(),
            'pagination' => ['more' => $rows->hasMorePages()],
        ];
    }
        
    /** "ref - name" of a linked ticket, the same text the search shows; null when the ticket no longer exists */
    public function describe(int $type, int $id): ?string
    {
        $target = self::TARGETS[$type] ?? null;
        if (!$target) {
            return null;
        }
        $row = DB::table($target['table'])
            ->where('id', $id)
            ->when($target['soft'], fn ($query) => $query->whereNull('deleted_at'))
            ->first([$target['ref'] . ' as ref', $target['name'] . ' as name']);


        return $row ? $this->label($row->ref, $row->name, $id) : null;
    }

    private function label($ref, $name, $id): string
    {
        return trim(($ref ?? '') . ' - ' . ($name ?? ''), ' -') ?: '#' . $id;
    }

}
