<?php

namespace Modules\TradeMarks\Services;

use App\Models\Procedure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcedureManagementService
{
    public function getListing(array $filters, bool $includeDeleted = false): array
    {
        $query = DB::table('procedures')
            ->leftJoin('methodes', 'methodes.id', '=', 'procedures.methode_id')
            ->leftJoin('users', 'users.id', '=', 'procedures.added_by')
            ->select(
                'procedures.id',
                'procedures.procedure_name',
                'users.username',
                'methodes._methode_name',
                'methodes.color'
            );

        if ($includeDeleted) {
            $query->addSelect('procedures.deleted_at')->whereNotNull('procedures.deleted_at');
        } else {
            $query->whereNull('procedures.deleted_at');
        }

        $search = $filters['search'] ?? '';
        if (is_string($search) && $search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('procedures.procedure_name', 'LIKE', "%{$search}%")
                    ->orWhere('methodes._methode_name', 'LIKE', "%{$search}%")
                    ->orWhere('users.username', 'LIKE', "%{$search}%");
            });
        }
        if (($filters['methode_filter'] ?? '') !== '') {
            $query->where('procedures.methode_id', $filters['methode_filter']);
        }

        $sortColumns = [
            'procedure_name' => 'procedures.procedure_name',
            '_methode_name' => 'methodes._methode_name',
            'username' => 'users.username',
            'deleted_at' => 'procedures.deleted_at',
        ];
        $defaultSort = $includeDeleted ? 'deleted_at' : 'procedure_name';
        $sortBy = $filters['sort_by'] ?? $defaultSort;
        if (!is_string($sortBy) || !isset($sortColumns[$sortBy]) || (!$includeDeleted && $sortBy === 'deleted_at')) {
            $sortBy = $defaultSort;
        }
        $sortOrder = is_string($filters['sort_order'] ?? null) && strtolower($filters['sort_order']) === 'desc'
            ? 'desc'
            : ($includeDeleted ? 'desc' : 'asc');

        $procedures = $query->orderBy($sortColumns[$sortBy], $sortOrder)
            ->paginate($filters['per_page'] ?? 15)
            ->appends(array_diff_key($filters, ['page' => true]));

        return [
            'procedures' => $procedures,
            'methodes' => $this->getMethodes(true),
        ];
    }

    public function getMethodes(bool $withColor = false)
    {
        $columns = $withColor ? ['id', '_methode_name', 'color'] : ['id', '_methode_name'];

        return DB::table('methodes')
            ->select($columns)
            ->whereNull('deleted_at')
            ->orderBy('_methode_name')
            ->get();
    }

    public function findActive(int $id): ?Procedure
    {
        return Procedure::query()->find($id);
    }

    public function getEditData(int $id): array
    {
        $procedure = DB::table('procedures')
            ->leftJoin('methodes', 'methodes.id', '=', 'procedures.methode_id')
            ->leftJoin('users', 'users.id', '=', 'procedures.added_by')
            ->select(
                'procedures.id',
                'procedures.procedure_name',
                'users.username',
                'methodes.id as mid',
                'methodes._methode_name',
                'methodes.color'
            )
            ->where('procedures.id', $id)
            ->whereNull('procedures.deleted_at')
            ->first();

        return [
            'procedures' => $procedure ? [$procedure] : [],
            'methode' => $this->getMethodes(true),
        ];
    }

    public function create(array $attributes, int $userId, string $userName, array $requestData): ?Procedure
    {
        $procedure = Procedure::create([
            'procedure_name' => $attributes['name'],
            'methode_id' => $attributes['methodes'],
            'added_by' => $userId,
        ]);

        if ($procedure) {
            Log::info(json_encode($requestData) . '/' . $userName);
        }

        return $procedure;
    }

    public function update(Procedure $procedure, array $attributes, array $requestData, string $userName): bool
    {
        $updated = $procedure->update([
            'procedure_name' => $attributes['name'],
            'methode_id' => $attributes['methodes'],
        ]);
        Log::info(json_encode($requestData) . '/' . $userName);

        return $updated;
    }

    public function delete(int $id, string $userName): string
    {
        $procedure = Procedure::withTrashed()->find($id);
        if (!$procedure) {
            return 'not_found';
        }
        if ($procedure->trashed()) {
            return 'already_deleted';
        }

        $procedure->delete();
        Log::info("Procedure soft deleted: ID {$id} by user: {$userName}");

        return 'deleted';
    }

    public function getConsolidationOptions()
    {
        return DB::table('procedures')
            ->leftJoin('methodes', 'methodes.id', '=', 'procedures.methode_id')
            ->select('procedures.id', 'procedures.procedure_name', 'procedures.methode_id', 'methodes._methode_name')
            ->whereNull('procedures.deleted_at')
            ->orderBy('procedures.procedure_name')
            ->get();
    }

    public function consolidate(int $targetId, array $sourceIds, string $userName): array
    {
        if (in_array($targetId, $sourceIds)) {
            throw new \InvalidArgumentException('Target procedure cannot be in the source list');
        }

        $result = DB::transaction(function () use ($targetId, $sourceIds) {
            $target = DB::table('procedures')->where('id', $targetId)->first();
            $sources = DB::table('procedures')->whereIn('id', $sourceIds)->get();
            $updatedTickets = DB::table('trade_mark_tickets')
                ->whereIn('procedure_id', $sourceIds)
                ->update(['procedure_id' => $targetId]);
            $updatedRequirements = DB::table('requirments')
                ->whereIn('procedure_id', $sourceIds)
                ->update(['procedure_id' => $targetId]);

            return [
                'target_name' => $target->procedure_name,
                'source_names' => $sources->pluck('procedure_name'),
                'source_count' => count($sourceIds),
                'updated_tickets' => $updatedTickets,
                'updated_requirements' => $updatedRequirements,
            ];
        });

        Log::info('Procedure consolidation completed', [
            'user' => $userName,
            'target_procedure' => $result['target_name'],
            'source_procedures' => $result['source_names'],
            'updated_tickets' => $result['updated_tickets'],
            'updated_requirements' => $result['updated_requirements'],
            'source_procedures_count' => $result['source_count'],
        ]);

        return $result;
    }

    public function restore(int $id, string $userName): string
    {
        $procedure = Procedure::withTrashed()->find($id);
        if (!$procedure) {
            return 'not_found';
        }
        if (!$procedure->trashed()) {
            return 'not_deleted';
        }

        $procedure->restore();
        Log::info("Procedure restored: ID {$id} by user: {$userName}");

        return 'restored';
    }

    public function forceDelete(int $id, string $userName): string
    {
        $procedure = Procedure::withTrashed()->find($id);
        if (!$procedure) {
            return 'not_found';
        }
        if (!$procedure->trashed()) {
            return 'not_deleted';
        }

        $procedure->forceDelete();
        Log::info("Procedure permanently deleted: ID {$id} by user: {$userName}");

        return 'deleted';
    }
}
