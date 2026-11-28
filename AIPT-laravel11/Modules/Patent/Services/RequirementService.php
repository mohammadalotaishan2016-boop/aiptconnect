<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RequirementService
{
    private const TABLE = 'pt_requirments';

    public function filterOptions(): array
    {
        return [
            'countries' => DB::table('pt_countries')->get(),
            'procedures' => DB::table('pt_procedures')->get(),
        ];
    }

    public function all(array $filters = []): Collection
    {
        return DB::table(self::TABLE)
            ->leftJoin('pt_countries', 'pt_countries.id', '=', 'pt_requirments.country_id')
            ->leftJoin('pt_procedures', 'pt_procedures.id', '=', 'pt_requirments.procedure_id')
            ->leftJoin('users', 'users.id', '=', 'pt_requirments.approved_by')
            ->select(
                'pt_requirments.id',
                'pt_requirments.requirements as requirements',
                'pt_requirments.country_id',
                'pt_requirments.procedure_id',
                'pt_requirments.approval_status',
                'pt_requirments.disapproval_reason',
                'pt_countries.name as country_name',
                'pt_procedures.procedure_name',
                'users.name as approver_name'
            )
            ->when($filters['country_id'] ?? null, fn ($query, $countryId) => $query->where('pt_requirments.country_id', $countryId))
            ->when($filters['procedure_id'] ?? null, fn ($query, $procedureId) => $query->where('pt_requirments.procedure_id', $procedureId))
            ->get();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->find($id);
    }

    public function create(array $data, User $user): void
    {
        DB::table(self::TABLE)->insert([
            'requirements' => $data['requirements'],
            'country_id' => $data['country_id'],
            'procedure_id' => $data['procedure_id'],
            'created_at' => now(),
            'added_by' => $user->id,
        ]);
    }

    /**
     * Editing a requirement sends it back for approval.
     */
    public function update(int $id, array $data): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'requirements' => $data['requirements'],
            'country_id' => $data['country_id'],
            'procedure_id' => $data['procedure_id'],
            'updated_at' => now(),
            'approval_status' => 'pending',
            'approved_by' => null,
            'disapproval_reason' => null,
            'approved_at' => null,
        ]);
    }

    public function delete(int $id): void
    {
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    public function approve(int $id, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'approval_status' => 'approved',
            'approved_by' => $user->id,
            'approved_at' => now(),
            'disapproval_reason' => null,
        ]);
    }

    public function disapprove(int $id, string $reason, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'approval_status' => 'disapproved',
            'approved_by' => $user->id,
            'disapproval_reason' => $reason,
            'approved_at' => now(),
        ]);
    }
}
