<?php

namespace Modules\Patent\Support;

use Illuminate\Support\Facades\DB;

/**
 * Resolves pt_country_details_tkts ↔ root pt_patent_tkts and descendant country-detail rows.
 */
class PatentCountryDetailScope
{
    public static function getRootPatentApplicationIdFromCountryDetailId(int $countryDetailId): ?int
    {
        $row = DB::table('pt_country_details_tkts')->where('id', $countryDetailId)->first();
        if (! $row) {
            return null;
        }
        if ($row->table_type === 'pt_patent_tkts') {
            return (int) $row->table_id;
        }

        return self::getRootPatentApplicationIdFromCountryDetailId((int) $row->table_id);
    }

    /**
     * All pt_country_details_tkts rows under a patent application (recursive).
     *
     * @return list<int>
     */
    public static function getAllCountryDetailIdsForPatentApplication(int $patentApplicationId): array
    {
        $ids = [];
        $roots = DB::table('pt_country_details_tkts')
            ->where('table_type', 'pt_patent_tkts')
            ->where('table_id', $patentApplicationId)
            ->pluck('id');
        $queue = $roots->all();
        while (! empty($queue)) {
            $id = (int) array_shift($queue);
            $ids[] = $id;
            $children = DB::table('pt_country_details_tkts')
                ->where('table_type', 'pt_country_details_tkts')
                ->where('table_id', $id)
                ->pluck('id');
            foreach ($children as $c) {
                $queue[] = $c;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * This country-detail row and all nested sub-applications under it.
     *
     * @return list<int>
     */
    public static function getCountryDetailDescendantIdsIncludingSelf(int $countryDetailId): array
    {
        $ids = [(int) $countryDetailId];
        $queue = [(int) $countryDetailId];
        while (! empty($queue)) {
            $id = (int) array_shift($queue);
            $children = DB::table('pt_country_details_tkts')
                ->where('table_type', 'pt_country_details_tkts')
                ->where('table_id', $id)
                ->pluck('id');
            foreach ($children as $c) {
                $c = (int) $c;
                $ids[] = $c;
                $queue[] = $c;
            }
        }

        return array_values(array_unique($ids));
    }
}
