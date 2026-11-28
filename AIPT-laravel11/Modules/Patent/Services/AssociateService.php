<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AssociateService
{
    private const TABLE = 'pt_associates';

    /** Tables (besides pt_associates_fks) with an associate_id that points to pt_associates. */
    private const ASSOCIATE_REFERENCE_TABLES = [
        'pt_country_details_tkts', 'pt_patent_tkts', 'pt_design_tkts',
        'pt_copyright_tkts', 'pt_utility_model_tkts', 'pt_annual_fee_deadlines',
    ];

    public function countryOptions(): Collection
    {
        return DB::table('pt_countries')->select('id', 'name')->get();
    }

    /**
     * @param array{name?: string, country?: int|string} $filters only filled values
     */
    public function all(array $filters = []): Collection
    {
        return DB::table(self::TABLE . ' as a')
            ->leftJoin('pt_countries as c', 'c.id', '=', 'a.country_id')
            ->select('a.id', 'a.associate_name', 'c.name as country_name')
            ->when(isset($filters['name']), fn ($query) => $query->where('a.associate_name', 'like', '%' . $filters['name'] . '%'))
            ->when(isset($filters['country']), fn ($query) => $query->where('c.id', $filters['country']))
            ->get();
    }

    public function allByName(): Collection
    {
        return DB::table(self::TABLE)->select('*')->orderBy('associate_name')->get();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->first();
    }

    public function create(array $data, User $user): void
    {
        DB::table(self::TABLE)->insert([
            'associate_name' => $data['associate_name'],
            'country_id' => $data['country_id'],
            'added_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('Patent associate created', ['data' => $data, 'by' => $user->name]);
    }

    public function update(int $id, array $data, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'associate_name' => $data['associate_name'],
            'country_id' => $data['country_id'],
            'updated_at' => now(),
        ]);

        Log::info('Patent associate updated', ['id' => $id, 'data' => $data, 'by' => $user->name]);
    }

    public function delete(int $id): void
    {
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    /**
     * Merges duplicate associates into the one that is kept: moves their links (pt_associates_fks) and every other
     * associate_id that points to them, then deletes them. One transaction.
     *
     * @return array{success: bool, target?: object, deleted?: int, updated?: int, error?: string}
     */
    public function consolidate($targetAssociateId, $sourceAssociateIds, User $user): array
    {
        try {
            DB::beginTransaction();

            // Get associate names for logging
            $targetAssociate = DB::table(self::TABLE)->where('id', $targetAssociateId)->first();
            $sourceAssociates = DB::table(self::TABLE)->whereIn('id', $sourceAssociateIds)->get();

            // Move the links and the other references to the kept associate
            $updatedLinks = $this->updateApplication($targetAssociateId, $sourceAssociateIds);
            $updatedReferences = $this->moveAssociateReferences($targetAssociateId, $sourceAssociateIds);

            // Delete source associates
            $deletedAssociates = DB::table(self::TABLE)->whereIn('id', $sourceAssociateIds)->delete();

            DB::commit();

            // Log the consolidation
            Log::info('Associate consolidation completed', [
                'user' => $user->name,
                'target_associate' => $targetAssociate->associate_name,
                'source_associates' => $sourceAssociates->pluck('associate_name'),
                'updated_links' => $updatedLinks,
                'updated_references' => $updatedReferences,
                'deleted_associates' => $deletedAssociates
            ]);

            return [
                'success' => true,
                'target' => $targetAssociate,
                'deleted' => $deletedAssociates,
                'updated' => $updatedLinks + array_sum($updatedReferences),
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Associate consolidation failed', [
                'error' => $e->getMessage(),
                'user' => $user->name
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function updateApplication($targetAssociateId, $sourceAssociateIds)
    {
        return DB::table('pt_associates_fks')
            ->whereIn('associate_id', $sourceAssociateIds)
            ->update(['associate_id' => $targetAssociateId]);
    }

    /**
     * Re-points the other associate_id columns. Without this, deleting the merged associates would clear them
     * (their foreign keys are ON DELETE SET NULL).
     *
     * @return array<string, int> updated rows per table
     */
    private function moveAssociateReferences($targetAssociateId, $sourceAssociateIds): array
    {
        $updated = [];
        foreach (self::ASSOCIATE_REFERENCE_TABLES as $table) {
            if (Schema::hasColumn($table, 'associate_id')) {
                $updated[$table] = DB::table($table)
                    ->whereIn('associate_id', $sourceAssociateIds)
                    ->update(['associate_id' => $targetAssociateId]);
            }
        }

        return $updated;
    }
}
