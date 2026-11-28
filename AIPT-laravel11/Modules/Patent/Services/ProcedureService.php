<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcedureService
{
    private const TABLE = 'pt_procedures';

    private const TABLE_TYPE_LABELS = [
        'pt_patent_tkts' => 'Patents',
        'pt_copyright_tkts' => 'Copyrights',
        'pt_utility_model_tkts' => 'Utility Models',
        'pt_design_tkts' => 'Designs',
    ];

    public function tableTypes(): array
    {
        return self::TABLE_TYPE_LABELS;
    }

    public function methodOptions(): Collection
    {
        return DB::table('pt_methodes')->select('id', 'methode_name')->get();
    }

    public function all(?string $tableType = null): Collection
    {
        $procedures = DB::table(self::TABLE)
            ->leftJoin('pt_methodes', 'pt_methodes.id', '=', 'pt_procedures.method_id')
            ->select('pt_procedures.*', 'pt_methodes.methode_name')
            ->when($tableType, fn ($query) => $query->where('pt_procedures.table_type', $tableType))
            ->get();

        foreach ($procedures as $procedure) {
            $procedure->table_type_display = self::TABLE_TYPE_LABELS[$procedure->table_type] ?? $procedure->table_type;
        }

        return $procedures;
    }

    public function allByName(): Collection
    {
        return DB::table(self::TABLE)->orderBy('procedure_name')->get();
    }

    public function byMethod(int $methodId): Collection
    {
        return DB::table(self::TABLE)->where('method_id', $methodId)->get();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->first();
    }

    public function create(array $data, User $user): void
    {
        DB::table(self::TABLE)->insert([
            'procedure_name' => $data['procedure_name'],
            'method_id' => $data['method_id'] ?? null,
            'table_type' => $data['table_type'],
            'added_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('Procedure Created', ['user' => $user->name, 'data' => $data]);
    }

    public function update(int $id, array $data, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'procedure_name' => $data['procedure_name'],
            'method_id' => $data['method_id'] ?? null,
            'table_type' => $data['table_type'],
            'updated_at' => now(),
        ]);

        Log::info('Procedure Updated', ['user' => $user->name, 'data' => $data]);
    }

    public function delete(int $id): void
    {
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    /**
     * Moves patent tickets from the source procedures to the target, then deletes the sources. One transaction.
     *
     * @return array{success: bool, target?: object, deleted?: int, error?: string}
     */
    public function consolidate($targetId, $sourceIds, User $user): array
    {
        DB::beginTransaction();

        try {
            $target = DB::table('pt_procedures')->where('id', $targetId)->first();

            $updatedTickets = $this->updateProcedures($targetId, $sourceIds);

            $deleted = DB::table('pt_procedures')->whereIn('id', $sourceIds)->delete();

            DB::commit();

            Log::info('Procedures Consolidated', [
                'user' => $user->name,
                'target' => $target->procedure_name,
                'sources' => $sourceIds,
                'updated_tickets' => $updatedTickets
            ]);

            return ['success' => true, 'target' => $target, 'deleted' => $deleted];

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Procedure Consolidation Failed', [
                'error' => $e->getMessage(),
                'user' => $user->name
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /* =========================
        UPDATE FOREIGN KEYS
    ========================== */
    private function updateProcedures($targetId, $sourceIds)
    {
        return DB::table('pt_patent_tkts')
            ->whereIn('procedure_id', $sourceIds)
            ->update(['procedure_id' => $targetId]);
    }
}
