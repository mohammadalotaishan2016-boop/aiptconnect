<?php

namespace Modules\Litigation\Services;

use Illuminate\Support\Facades\DB;

/**
 * Tells whether a lookup record (client, status, procedure, associate) is still referenced, so it is not
 * permanently deleted from the Trash screen while cases or other records point at it.
 * Soft-deleted referencing rows count too: they can be restored.
 */
class RecordUsageService
{
    /** lookup table => [referencing table => column] */
    private const REFERENCES = [
        'li_clients' => [
            'li_cases' => 'client_id',
            'li_opponent_trademarks' => 'client_id',
        ],
        'li_methodes' => [
            'li_cases' => 'methode_id',
            'li_opponent_trademarks' => 'methode_id',
        ],
        'li_procedures' => [
            'li_cases' => 'procedure_id',
            'li_opponent_trademarks' => 'procedure_id',
            'li_requirments' => 'procedure_id',
        ],
        'li_associates' => [
            'li_cases' => 'associate_id',
            'li_opponent_trademarks' => 'associate_id',
        ],
    ];

    private const LABELS = [
        'li_cases' => 'case(s)',
        'li_opponent_trademarks' => 'opponent trademark(s)',
        'li_requirments' => 'requirement(s)',
    ];

    /**
     * Referencing rows per table, only the non-zero ones, e.g. ['li_cases' => 3].
     */
    public static function usage(string $table, int $id): array
    {
        $usage = [];
        foreach (self::REFERENCES[$table] as $referencingTable => $column) {
            $count = DB::table($referencingTable)->where($column, $id)->count();
            if ($count > 0) {
                $usage[$referencingTable] = $count;
            }
        }

        return $usage;
    }

    /**
     * "3 case(s) and 1 opponent trademark(s)".
     */
    public static function describe(array $usage): string
    {
        $parts = [];
        foreach ($usage as $table => $count) {
            $parts[] = $count . ' ' . self::LABELS[$table];
        }

        return implode(' and ', $parts);
    }
}
