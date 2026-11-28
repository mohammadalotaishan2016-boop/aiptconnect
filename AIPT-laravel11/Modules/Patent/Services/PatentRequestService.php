<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PatentRequestService
{
    private const TABLE = 'pt_requests';

    private const APPLICATION_TYPE = 'pt_patent_tkts';

    public function all(): Collection
    {
        return $this->withApplicationRef()->get();
    }

    public function find(int $id): ?object
    {
        return $this->withApplicationRef()->where('r.id', $id)->first();
    }

    public function applicationOptions(): Collection
    {
        return DB::table(self::APPLICATION_TYPE)->select('id', 'aipt_ref')->get();
    }

    public function create(array $data, User $user): void
    {
        DB::table(self::TABLE)->insert([
            'type' => $data['type'] ?? null,
            'answred' => 0,
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'] ?? null,
            'response' => '',
            'added_by' => $user->id,
            'handeled_by' => null,
            'table_type' => self::APPLICATION_TYPE,
            'table_id' => $data['table_id'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('Patent request created', ['data' => $data, 'by' => $user->name]);
    }

    public function update(int $id, array $data, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'answred' => $data['answred'] ?? null,
            'name' => $data['name'] ?? null,
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'] ?? null,
            'response' => $data['response'] ?? null,
            'handeled_by' => $user->id,
            'table_id' => $data['table_id'] ?? null,
            'updated_at' => now(),
        ]);

        Log::info('Patent request updated', ['id' => $id, 'data' => $data, 'by' => $user->name]);
    }

    public function delete(int $id): void
    {
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    private function withApplicationRef(): Builder
    {
        return DB::table(self::TABLE . ' as r')
            ->leftJoin(self::APPLICATION_TYPE . ' as a', function ($join) {
                $join->on('r.table_id', '=', 'a.id')->where('r.table_type', self::APPLICATION_TYPE);
            })
            ->select('r.*', 'a.aipt_ref');
    }
}
