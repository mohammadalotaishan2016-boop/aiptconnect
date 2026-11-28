<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApplicantService
{
    private const TABLE = 'pt_applicants';

    public function countryOptions(): Collection
    {
        return DB::table('pt_countries')->get();
    }

    public function all(array $filters = []): Collection
    {
        return DB::table(self::TABLE)
            ->leftJoin('pt_countries', 'pt_countries.id', '=', 'pt_applicants.country_id')
            ->select('pt_applicants.*', 'pt_countries.name as country_name')
            ->when($filters['name'] ?? null, function ($query, $name) {
                $query->where(function ($q) use ($name) {
                    $q->where('pt_applicants.name', 'like', "%{$name}%")
                        ->orWhere('pt_applicants.name_en', 'like', "%{$name}%")
                        ->orWhere('pt_applicants.name_ar', 'like', "%{$name}%");
                });
            })
            ->when($filters['country_id'] ?? null, fn ($query, $countryId) => $query->where('pt_applicants.country_id', $countryId))
            ->get();
    }

    public function allByName(): Collection
    {
        return DB::table(self::TABLE)->select('*')->orderBy('name')->get();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->first();
    }

    public function create(array $data, User $user): int
    {
        $id = DB::table(self::TABLE)->insertGetId($this->columns($data) + [
            'added_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('Patent applicant created', ['data' => $data, 'by' => $user->name]);

        return $id;
    }

    public function update(int $id, array $data): void
    {
        DB::table(self::TABLE)->where('id', $id)->update($this->columns($data) + [
            'updated_at' => now(),
        ]);
    }

    public function delete(int $id): void
    {
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    /**
     * Moves applicant links from the source applicants to the target, then deletes the sources.
     *
     * @return array{target: object, deleted: int, updated: int}
     */
    /**
     * Moves the links of the source applicants to the target, then deletes the sources. One transaction.
     *
     * @return array{success: bool, target?: object, deleted?: int, updated?: int, error?: string}
     */
    public function consolidate($targetClientId, $sourceClientIds, User $user): array
    {
        try {
            DB::beginTransaction();

            // Get client names for logging
            $targetClient = DB::table('pt_applicants')->where('id', $targetClientId)->first();
            $sourceClients = DB::table('pt_applicants')->whereIn('id', $sourceClientIds)->get();
            // Update foreign keys in trade_mark_tickets table
            $updatedTickets = $this->updateApplication($targetClientId, $sourceClientIds);

            // Update foreign keys in patent_tickets table if it exists


            // Delete source clients
            $deletedClients = DB::table('pt_applicants')->whereIn('id', $sourceClientIds)->delete();

            DB::commit();

            // Log the consolidation
            Log::info('Client consolidation completed', [
                'user' => $user->name,
                'target_client' => $targetClient->name,
                'source_clients' => $sourceClients->pluck('name'),
                'updated_tickets' => $updatedTickets,
                'deleted_clients' => $deletedClients
            ]);

            return ['success' => true, 'target' => $targetClient, 'deleted' => $deletedClients, 'updated' => $updatedTickets];

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Client consolidation failed', [
                'error' => $e->getMessage(),
                'user' => $user->name
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function updateApplication($targetClientId, $sourceClientIds)
    {
        return DB::table('pt_applicants_fks')
            ->whereIn('pt_applicant_id', $sourceClientIds)
            ->update(['pt_applicant_id' => $targetClientId]);
    }

    private function columns(array $data): array
    {
        return [
            'name' => ($data['name_en'] ?? null) ?: ($data['name_ar'] ?? null),
            'name_en' => $data['name_en'] ?? null,
            'name_ar' => $data['name_ar'] ?? null,
            'address_en' => $data['address_en'] ?? null,
            'address_ar' => $data['address_ar'] ?? null,
            'country_id' => $data['country_id'] ?? null,
            'type' => $data['type'] ?? null,
        ];
    }
}
