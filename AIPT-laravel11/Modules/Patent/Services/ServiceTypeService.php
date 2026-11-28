<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ServiceTypeService
{
    private const TABLE = 'pt_service_types';

    public function tableTypes(): Collection
    {
        return DB::table(self::TABLE)
            ->select('table_type')
            ->distinct()
            ->pluck('table_type');
    }

    public function all(?string $tableType = null): Collection
    {
        return DB::table(self::TABLE . ' as s')
            ->leftJoin('users as u', 'u.id', '=', 's.added_by')
            ->select('s.*', 'u.name as added_by_name')
            ->when($tableType, fn ($query) => $query->where('s.table_type', $tableType))
            ->get();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->find($id);
    }

    public function create(array $data, User $user): void
    {
        DB::table(self::TABLE)->insert([
            'service_name' => $data['service_name'] ?? null,
            'description' => $data['description'] ?? null,
            'table_type' => $data['table_type'] ?? null,
            'added_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function update(int $id, array $data): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'service_name' => $data['service_name'] ?? null,
            'description' => $data['description'] ?? null,
            'table_type' => $data['table_type'] ?? null,
            'updated_at' => now(),
        ]);
    }

    public function delete(int $id): void
    {
        DB::table(self::TABLE)->where('id', $id)->delete();
    }
}
