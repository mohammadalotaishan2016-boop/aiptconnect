<?php

namespace Modules\TradeMarks\Services;

use App\Models\Client;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ClientManagementService
{
    public function getIndexClients()
    {
        return DB::select("SELECT
                clients.id,
                clients.client_name,
                clients.img_path,
                COALESCE(countries.country_name, 'N/A') as country_name,
                clients.code,
                COALESCE(type_clients.type_client_name, 'N/A') as type_client_name,
                COALESCE(associates.associate_name, 'N/A') as associate_name,
                associates.code as associate_code,
                associates.id as associate_id,
                CASE
                    WHEN li_clients.id IS NOT NULL
                        AND EXISTS (
                            SELECT 1 FROM li_cases lc
                            WHERE lc.client_id = li_clients.id
                        )
                        AND EXISTS (
                            SELECT 1 FROM li_cases lc2
                            INNER JOIN li_cases_ids lci ON lci.case_id = lc2.id AND lci.type = 2
                            INNER JOIN trade_mark_tickets tm ON tm.id = lci.id_tkt
                            WHERE lc2.client_id = li_clients.id
                            AND tm.deleted_at IS NULL
                            AND (
                                ABS(TIMESTAMPDIFF(MINUTE, clients.created_at, tm.created_at)) <= 5
                                OR li_clients.created_at <= clients.created_at
                            )
                        )
                    THEN 1
                    ELSE 0
                END as is_litigation_client
            FROM clients
            LEFT JOIN countries
                ON countries.id = clients.country_id AND countries.deleted_at IS NULL
            LEFT JOIN type_clients
                ON type_clients.id = clients.type_clients_id AND type_clients.deleted_at IS NULL
            LEFT JOIN associates
                ON associates.id = clients.associate_id AND associates.deleted_at IS NULL
            LEFT JOIN li_clients
                ON li_clients.client_name = clients.client_name AND li_clients.deleted_at IS NULL
            WHERE clients.deleted_at IS NULL
            ORDER BY clients.client_name");
    }

    public function getFormOptions(): array
    {
        return [
            'countries' => DB::table('countries')->select('id', 'country_name')->whereNull('deleted_at')->get(),
            'type_clients' => DB::table('type_clients')->select('id', 'type_client_name')->whereNull('deleted_at')->get(),
            'associates' => DB::table('associates')->select('id', 'associate_name', 'code')->whereNull('deleted_at')->get(),
        ];
    }

    public function getClientViewData(int $id): ?array
    {
        $client = DB::table('clients')->where('id', $id)->whereNull('deleted_at')->get();
        if ($client->isEmpty()) {
            return null;
        }

        return array_merge($this->getFormOptions(), ['client' => $client]);
    }

    public function create(array $attributes, UploadedFile $image, int $userId, string $userName, array $requestData): Client
    {
        $imageName = $this->makeImageName($attributes['name'], $image);
        $this->storeImage($image, $imageName);

        $client = Client::create([
            'client_name' => $attributes['name'],
            'code' => !empty($attributes['code']) ? strtoupper(trim($attributes['code'])) : null,
            'country_id' => $attributes['country'],
            'type_clients_id' => $attributes['type_client'],
            'added_by' => $userId,
            'associate_id' => 2,
            'img_path' => $imageName,
            'following' => null,
        ]);

        Log::info(json_encode($requestData) . '/' . $userName);

        return $client;
    }

    public function update(
        int $id,
        array $attributes,
        ?UploadedFile $image,
        int $userId,
        string $userName,
        array $requestData
    ): bool {
        $client = Client::query()->find($id);
        if (!$client) {
            return false;
        }
        $imageName = $client->img_path;

        if ($image !== null) {
            $imageName = $this->makeImageName($attributes['name'] ?? $client->client_name, $image);
            $this->storeImage($image, $imageName);
        }

        $update = [
            'country_id' => $attributes['country'],
            'type_clients_id' => $attributes['type_client'],
            'added_by' => $userId,
            'associate_id' => 1,
            'img_path' => $imageName,
            'following' => null,
        ];
        if (isset($attributes['name']) && $attributes['name'] !== '') {
            $update['client_name'] = $attributes['name'];
        }
        if (isset($attributes['code']) && $attributes['code'] !== '') {
            $update['code'] = strtoupper(trim($attributes['code']));
        }

        $updated = $client->update($update);
        Log::info(json_encode($requestData) . '/' . $userName);

        return $updated;
    }

    public function delete(int $id, string $userName): string
    {
        $client = Client::query()->find($id);
        if (!$client) {
            return 'not_found';
        }

        $client->delete();
        Log::info("Client soft deleted: ID {$id} by user: {$userName}");

        return 'deleted';
    }

    public function getConsolidationClients()
    {
        return DB::table('clients')
            ->select('id', 'client_name', 'code', 'country_id', 'type_clients_id', 'associate_id')
            ->whereNull('deleted_at')
            ->orderBy('client_name')
            ->get();
    }

    public function consolidate(int $targetId, array $sourceIds, string $userName): array
    {
        if (in_array($targetId, $sourceIds)) {
            throw new \InvalidArgumentException('Target client cannot be in the source list');
        }

        $result = DB::transaction(function () use ($targetId, $sourceIds) {
            $target = DB::table('clients')->where('id', $targetId)->first();
            $sources = DB::table('clients')->whereIn('id', $sourceIds)->get();
            $updatedTickets = DB::table('trade_mark_tickets')
                ->whereIn('client_id', $sourceIds)
                ->update(['client_id' => $targetId]);

            return [
                'target_name' => $target->client_name,
                'source_names' => $sources->pluck('client_name'),
                'source_count' => count($sourceIds),
                'updated_tickets' => $updatedTickets,
            ];
        });

        Log::info('Client consolidation completed', [
            'user' => $userName,
            'target_client' => $result['target_name'],
            'source_clients' => $result['source_names'],
            'updated_tickets' => $result['updated_tickets'],
            'source_clients_count' => $result['source_count'],
        ]);

        return $result;
    }

    public function getTrashedClients()
    {
        return DB::table('clients')
            ->join('countries', 'countries.id', '=', 'clients.country_id')
            ->join('type_clients', 'type_clients.id', '=', 'clients.type_clients_id')
            ->join('associates', 'associates.id', '=', 'clients.associate_id')
            ->whereNotNull('clients.deleted_at')
            ->orderByDesc('clients.deleted_at')
            ->get([
                'clients.id', 'clients.client_name', 'clients.img_path',
                'countries.country_name', 'clients.code', 'type_clients.type_client_name',
                'associates.associate_name', 'clients.deleted_at',
            ]);
    }

    public function restore(int $id, string $userName): string
    {
        $client = Client::withTrashed()->find($id);
        if (!$client) {
            return 'not_found';
        }
        if (!$client->trashed()) {
            return 'not_deleted';
        }

        $client->restore();
        Log::info("Client restored: ID {$id} by user: {$userName}");

        return 'restored';
    }

    public function forceDelete(int $id, string $userName): string
    {
        $client = Client::withTrashed()->find($id);
        if (!$client) {
            return 'not_found';
        }
        if (!$client->trashed()) {
            return 'not_deleted';
        }

        $client->forceDelete();
        Log::info("Client permanently deleted: ID {$id} by user: {$userName}");

        return 'deleted';
    }

    private function makeImageName(string $clientName, UploadedFile $image): string
    {
        $extension = $image->extension();

        return uniqid() . now()->format('YmdHis') . '.' . Str::slug($clientName) . '.' . $extension;
    }

    private function storeImage(UploadedFile $image, string $imageName): void
    {
        $directory = public_path('clientimages');
        File::ensureDirectoryExists($directory);
        $image->move($directory, $imageName);
    }
}
