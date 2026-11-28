<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClientTypeService
{
    private const TABLE = 'pt_client_types';

    public function all(): Collection
    {
        return DB::table(self::TABLE)->get();
    }

    public function create(?string $name, User $user): void
    {
        DB::table(self::TABLE)->insert([
            'type_client_name' => $name,
            'added_by' => $user->id,
        ]);

        Log::info('Client type created', ['name' => $name, 'by' => $user->name]);
    }

    public function update(int $id, ?string $name, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'type_client_name' => $name,
        ]);

        Log::info('Client type updated', ['id' => $id, 'name' => $name, 'by' => $user->name]);
    }

    public function delete(int $id, User $user): void
    {
        $type = DB::table(self::TABLE)->where('id', $id)->first();
        DB::table(self::TABLE)->where('id', $id)->delete();

        Log::info('Client type deleted', ['type' => $type, 'by' => $user->name]);
    }
}
