<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ClientService
{
    private const TABLE = 'pt_clients';

    public function all(): Collection
    {
        return DB::table(self::TABLE)
            ->join('pt_countries', 'pt_clients.country_id', '=', 'pt_countries.id')
            ->join('pt_client_types', 'pt_clients.type_clients_id', '=', 'pt_client_types.id')
            ->select('pt_clients.*', 'pt_countries.name as country_name', 'pt_client_types.type_client_name')
            ->get();
    }

    /**
     * @return array{countries: Collection, clientTypes: Collection}
     */
    public function formOptions(): array
    {
        return [
            'countries' => DB::table('pt_countries')->get(),
            'clientTypes' => DB::table('pt_client_types')->get(),
        ];
    }

    public function allByName(): Collection
    {
        return DB::table(self::TABLE)->select('*')->orderBy('client_name')->get();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->first();
    }

    public function create(array $data, User $user): int
    {
        $id = DB::table(self::TABLE)->insertGetId([
            'client_name' => $data['client_name'],
            'country_id' => $data['country_id'],
            'type_clients_id' => $data['type_clients_id'],
            'added_by' => $user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Log::info('Patent client created', ['data' => $data, 'by' => $user->name]);

        return $id;
    }

    public function update(int $id, array $data, User $user): void
    {
        DB::table(self::TABLE)->where('id', $id)->update([
            'client_name' => $data['client_name'],
            'country_id' => $data['country_id'],
            'type_clients_id' => $data['type_clients_id'],
            'updated_at' => now(),
        ]);

        Log::info('Patent client updated', ['id' => $id, 'data' => $data, 'by' => $user->name]);
    }

    public function delete(int $id, User $user): void
    {
        $client = DB::table(self::TABLE)->where('id', $id)->first();
        Log::info('Patent client deleted', ['client' => $client, 'by' => $user->name]);
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    /**
     * Moves client links from the source clients to the target, then deletes the sources.
     *
     * @return array{target: object, deleted: int, updated: int}
     */
    /**
     * Moves the links of the source clients to the target, then deletes the sources. One transaction.
     *
     * @return array{success: bool, target?: object, deleted?: int, updated?: int, error?: string}
     */
    public function consolidate($targetClientId, $sourceClientIds, User $user): array
    {
        try {
            DB::beginTransaction();

            // Get client names for logging
            $targetClient = DB::table('pt_clients')->where('id', $targetClientId)->first();
            $sourceClients = DB::table('pt_clients')->whereIn('id', $sourceClientIds)->get();
            // Update foreign keys in trade_mark_tickets table
            $updatedTickets = $this->updateApplication($targetClientId, $sourceClientIds);

            // Update foreign keys in patent_tickets table if it exists


            // Delete source clients
            $deletedClients = DB::table('pt_clients')->whereIn('id', $sourceClientIds)->delete();

            DB::commit();

            // Log the consolidation
            Log::info('Client consolidation completed', [
                'user' => $user->name,
                'target_client' => $targetClient->client_name,
                'source_clients' => $sourceClients->pluck('client_name'),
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
        return DB::table('pt_clients_fks')
            ->whereIn('pt_client_id', $sourceClientIds)
            ->update(['pt_client_id' => $targetClientId]);
    }
}
