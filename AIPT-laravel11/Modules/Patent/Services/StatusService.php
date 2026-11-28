<?php

namespace Modules\Patent\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Patent statuses ("methodes") and their per-country deadline rows.
 */
class StatusService
{
    private const TABLE = 'pt_methodes';

    private const TABLE_TYPE_LABELS = [
        'pt_patent_tkts' => 'Patents',
        'pt_copyright_tkts' => 'Copyrights ',
        'pt_utility_model_tkts' => 'Utility Models',
        'pt_design_tkts' => 'Designs',
    ];

    public function all(): Collection
    {
        return DB::table(self::TABLE)->get()->map(function ($status) {
            $status->table_type_display = self::TABLE_TYPE_LABELS[$status->table_type] ?? $status->table_type;

            return $status;
        });
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->first();
    }

    /**
     * Creates the status; with a deadline, adds a '0day' deadline row for every country. One transaction.
     *
     * @return array{success: bool, error?: string}
     */
    public function create(array $data, $userId): array
    {
        DB::beginTransaction();

        try {
            $id = DB::table('pt_methodes')->insertGetId([
                'methode_name' => $data['methode_name'],
                'color' => $data['color'],
                'table_type' => $data['table_type'],
                'has_deadline' => ($data['has_deadline'] ?? null) ? 1 : 0,
                'added_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($data['has_deadline'] ?? null) {
                $countries = DB::table('pt_countries')->select('id')->get();

                foreach ($countries as $country) {
                    DB::table('pt_country_deadlines')->insert([
                        'country_id' => $country->id,
                        'methode_id' => $id,
                        'deadline_value' => '0day',
                    ]);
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
     * With a deadline: add the missing country rows. Without: remove all of them. One transaction.
     *
     * @return array{success: bool, error?: string}
     */
    public function update($id, array $data): array
    {
        DB::beginTransaction();

        try {
            DB::table('pt_methodes')->where('id', $id)->update([
                'methode_name' => $data['methode_name'],
                'color' => $data['color'],
                'table_type' => $data['table_type'],
                'has_deadline' => ($data['has_deadline'] ?? null) ? 1 : 0,
                'updated_at' => now(),
            ]);

            if ($data['has_deadline'] ?? null) {
                $allCountries = DB::table('pt_countries')->select('id')->get();

                foreach ($allCountries as $country) {
                    $exists = DB::table('pt_country_deadlines')
                        ->where('methode_id', $id)
                        ->where('country_id', $country->id)
                        ->exists();

                    if (!$exists) {
                        DB::table('pt_country_deadlines')->insert([
                            'country_id' => $country->id,
                            'methode_id' => $id,
                            'deadline_value' => '0day',
                        ]);
                    }
                }
            } else {
                DB::table('pt_country_deadlines')->where('methode_id', $id)->delete();
            }

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, status?: ?object, error?: string} 'status' = the deleted row (for the log)
     */
    public function delete($id): array
    {
        try {
            $Staus = DB::table('pt_methodes')->where('id', $id)->first();
            DB::table('pt_methodes')->where('id', $id)->delete();
            DB::table('pt_country_deadlines')->where('methode_id', $id)->delete();

            return ['success' => true, 'status' => $Staus];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}
