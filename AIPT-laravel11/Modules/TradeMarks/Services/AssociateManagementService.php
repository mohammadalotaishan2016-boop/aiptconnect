<?php

namespace Modules\TradeMarks\Services;

use App\Models\Associate;
use App\Support\IdentityMasker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class AssociateManagementService
{
    public function getListing(array $filters, bool $includeDeleted = false)
    {
        $query = DB::table('associates')
            ->leftJoin('countries', 'countries.id', '=', 'associates.country_id')
            ->leftJoin('users', 'users.id', '=', 'associates.added_by')
            ->select(
                'associates.id',
                'associates.img_path',
                'associates.associate_name',
                'associates.code',
                'countries.country_name',
                'users.username'
            );

        if ($includeDeleted) {
            $query->addSelect('associates.deleted_at')->whereNotNull('associates.deleted_at');
        } else {
            $query->whereNull('associates.deleted_at');
        }

        $search = $filters['search'] ?? '';
        if ($search !== '') {
            $canSeeName = IdentityMasker::canSee(IdentityMasker::TYPE_ASSOCIATE);
            $query->where(function ($builder) use ($search, $canSeeName) {
                if ($canSeeName) {
                    $builder->where('associates.associate_name', 'LIKE', "%{$search}%")
                        ->orWhere('associates.code', 'LIKE', "%{$search}%");
                } else {
                    $builder->where('associates.code', 'LIKE', "%{$search}%");
                }
                $builder->orWhere('countries.country_name', 'LIKE', "%{$search}%")
                    ->orWhere('users.username', 'LIKE', "%{$search}%");
            });
        }

        if (($filters['country_filter'] ?? '') !== '') {
            $query->where('associates.country_id', $filters['country_filter']);
        }

        $sortColumns = [
            'associate_name' => 'associates.associate_name',
            'country_name' => 'countries.country_name',
            'username' => 'users.username',
            'deleted_at' => 'associates.deleted_at',
        ];
        $defaultSort = $includeDeleted ? 'deleted_at' : 'associate_name';
        $sortBy = $filters['sort_by'] ?? $defaultSort;
        if (!isset($sortColumns[$sortBy]) || (!$includeDeleted && $sortBy === 'deleted_at')) {
            $sortBy = $defaultSort;
        }
        $sortOrder = strtolower($filters['sort_order'] ?? ($includeDeleted ? 'desc' : 'asc')) === 'desc' ? 'desc' : 'asc';

        $associates = $query->orderBy($sortColumns[$sortBy], $sortOrder)
            ->paginate($filters['per_page'] ?? 15)
            ->appends(array_diff_key($filters, ['page' => true]));

        return [
            'associates' => $associates,
            'countries' => $this->getCountries(),
        ];
    }

    public function getCountries()
    {
        return DB::table('countries')
            ->whereNull('deleted_at')
            ->orderBy('country_name')
            ->get(['id', 'country_name'])
            ->all();
    }

    public function getUsers()
    {
        return DB::table('users')
            ->whereNull('deleted_at')
            ->get(['id', 'username'])
            ->all();
    }

    public function findActive(int $id): array
    {
        $associate = DB::table('associates')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->get()
            ->all();

        return $associate;
    }

    public function create(array $attributes, ?UploadedFile $image, int $userId, string $userName, array $requestData): Associate
    {
        $filename = $image ? $this->storeImage($image, $attributes['name']) : null;

        $associate = Associate::create([
            'associate_name' => $attributes['name'],
            'code' => $this->normalizeCode($attributes['code'] ?? null),
            'img_path' => $filename,
            'country_id' => $attributes['country'],
            'added_by' => $userId,
        ]);

        Log::info(json_encode($requestData) . '/' . $userName);

        return $associate;
    }

    public function update(
        int $id,
        array $attributes,
        ?UploadedFile $image,
        bool $canEditName,
        int $userId,
        string $userName,
        array $requestData
    ): bool {
        $associate = Associate::query()->findOrFail($id);
        $payload = [
            'country_id' => $attributes['country'],
            'added_by' => $userId,
        ];

        if ($canEditName && !empty($attributes['name'])) {
            $payload['associate_name'] = $attributes['name'];
        }
        if (!empty($attributes['code'])) {
            $payload['code'] = $this->normalizeCode($attributes['code']);
        }
        if ($image) {
            $payload['img_path'] = $this->storeImage($image, $attributes['name'] ?? $associate->associate_name);
        }

        $updated = $associate->update($payload);
        Log::info(json_encode($requestData) . '/' . $userName);

        return $updated;
    }

    public function delete(int $id, string $userName): bool
    {
        $associate = Associate::query()->find($id);
        if (!$associate) {
            return false;
        }

        $associate->delete();
        Log::info("Associate soft deleted: ID {$id} by user: {$userName}");

        return true;
    }

    public function getConsolidationOptions()
    {
        return DB::table('associates')
            ->select('id', 'associate_name', 'code', 'country_id')
            ->whereNull('deleted_at')
            ->orderBy('associate_name')
            ->get();
    }

    public function consolidate(int $targetId, array $sourceIds, string $userName): array
    {
        if (in_array($targetId, $sourceIds)) {
            throw new \InvalidArgumentException('Target associate cannot be in the source list');
        }

        $result = DB::transaction(function () use ($targetId, $sourceIds) {
            $target = DB::table('associates')->where('id', $targetId)->first();
            $sources = DB::table('associates')->whereIn('id', $sourceIds)->get();
            $updatedTickets = DB::table('trade_mark_tickets')
                ->whereIn('associate_id', $sourceIds)
                ->update(['associate_id' => $targetId]);
            $updatedClients = DB::table('clients')
                ->whereIn('associate_id', $sourceIds)
                ->update(['associate_id' => $targetId]);

            return [
                'target_name' => $target->associate_name,
                'source_names' => $sources->pluck('associate_name'),
                'source_count' => count($sourceIds),
                'updated_tickets' => $updatedTickets,
                'updated_clients' => $updatedClients,
            ];
        });

        Log::info('Associate consolidation completed', [
            'user' => $userName,
            'target_associate' => $result['target_name'],
            'source_associates' => $result['source_names'],
            'updated_tickets' => $result['updated_tickets'],
            'updated_clients' => $result['updated_clients'],
            'source_associates_count' => $result['source_count'],
        ]);

        return $result;
    }

    public function restore(int $id, string $userName): string
    {
        $associate = Associate::withTrashed()->find($id);
        if (!$associate) {
            return 'not_found';
        }
        if (!$associate->trashed()) {
            return 'not_deleted';
        }

        $associate->restore();
        Log::info("Associate restored: ID {$id} by user: {$userName}");

        return 'restored';
    }

    public function forceDelete(int $id, string $userName): string
    {
        $associate = Associate::withTrashed()->find($id);
        if (!$associate) {
            return 'not_found';
        }
        if (!$associate->trashed()) {
            return 'not_deleted';
        }

        $associate->forceDelete();
        Log::info("Associate permanently deleted: ID {$id} by user: {$userName}");

        return 'deleted';
    }

    public function normalizeCode(?string $code): ?string
    {
        return $code === null || trim($code) === '' ? null : strtoupper(trim($code));
    }

    private function storeImage(UploadedFile $image, string $name): string
    {
        $directory = public_path('associateimage');
        File::ensureDirectoryExists($directory);

        $filename = (string) Str::uuid() . '_' . now()->format('YmdHis') . '_' .
            Str::slug($name) . '.' . $image->extension();
        $image->move($directory, $filename);

        return $filename;
    }
}
