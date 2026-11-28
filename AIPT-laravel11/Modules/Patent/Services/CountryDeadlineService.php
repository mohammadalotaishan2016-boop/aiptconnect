<?php

namespace Modules\Patent\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CountryDeadlineService
{
    private const TABLE = 'pt_country_deadlines';

    private const TABLE_TYPE_LABELS = [
        'pt_patent_tkts' => 'Patents',
        'pt_copyright_tkts' => 'Copyrights',
        'pt_utility_model_tkts' => 'Utility Models',
        'pt_design_tkts' => 'Designs',
    ];

    public function filterOptions(): array
    {
        return [
            'countries' => DB::table('pt_countries')->select('id', 'name')->get(),
            'statuses' => DB::table('pt_methodes')->select('id', 'methode_name')->get(),
        ];
    }

    public function all(array $filters = []): Collection
    {
        $deadlines = DB::table(self::TABLE . ' as d')
            ->join('pt_countries as c', 'c.id', '=', 'd.country_id')
            ->join('pt_methodes as m', 'm.id', '=', 'd.methode_id')
            ->select('d.id', 'd.deadline_value', 'c.name as country_name', 'm.methode_name', 'm.table_type')
            ->when($filters['country_id'] ?? null, fn ($query, $countryId) => $query->where('c.id', $countryId))
            ->when($filters['status_id'] ?? null, fn ($query, $statusId) => $query->where('m.id', $statusId))
            ->when($filters['table_type'] ?? null, fn ($query, $tableType) => $query->where('m.table_type', $tableType))
            ->get();

        foreach ($deadlines as $deadline) {
            $deadline->table_type_display = self::TABLE_TYPE_LABELS[$deadline->table_type] ?? $deadline->table_type;
        }

        return $deadlines;
    }

    /**
     * CountryDeadlineController::update (not routed).
     */
    public function update($id, $value): void
    {
        DB::table('pt_country_deadlines')
            ->where('id', $id)
            ->update([
                'deadline_value' => $value,
                'updated_at' => now()
            ]);
    }

    /**
     * CountryDeadlineController::updateDeadline (route patent.country_deadlines.update).
     *
     * @return array{success: bool, error?: string}
     */
    public function updateDeadline($id, $value): array
    {
        try {
            DB::table('pt_country_deadlines')->where('id', $id)->update([
                'deadline_value' => $value,
            ]);

            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
