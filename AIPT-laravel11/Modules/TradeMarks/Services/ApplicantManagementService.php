<?php

namespace Modules\TradeMarks\Services;

use App\Models\Applicant;
use App\Support\IdentityMasker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApplicantManagementService
{
    private const LIST_COLUMNS = [
        'applicants.id',
        'applicants.name',
        'applicants.name_en',
        'applicants.name_ar',
        'applicants.address_en',
        'applicants.address_ar',
        'applicants.code',
        'countries.country_name',
        'users.username',
    ];

    public function getListing(array $filters, bool $includeDeleted = false)
    {
        $query = DB::table('applicants')
            ->leftJoin('countries', 'countries.id', '=', 'applicants.country_id')
            ->leftJoin('users', 'users.id', '=', 'applicants.added_by')
            ->select(self::LIST_COLUMNS)
            ->when($includeDeleted, function ($query) {
                $query->addSelect('applicants.deleted_at')
                    ->whereNotNull('applicants.deleted_at');
            }, function ($query) {
                $query->whereNull('applicants.deleted_at');
            });

        $this->applyFilters($query, $filters, IdentityMasker::TYPE_APPLICANT, [
            'name' => 'applicants.name',
            'country_name' => 'countries.country_name',
            'username' => 'users.username',
            'deleted_at' => 'applicants.deleted_at',
        ], ['name', 'country_name', 'username', 'deleted_at'], $includeDeleted ? 'deleted_at' : 'name', $includeDeleted ? 'desc' : 'asc');

        $applicants = $query
            ->paginate($filters['per_page'] ?? 15)
            ->appends(array_diff_key($filters, ['page' => true]));

        return [
            'applicants' => $applicants,
            'countries' => $this->getCountries(),
        ];
    }

    public function getCountries()
    {
        return DB::table('countries')
            ->whereNull('deleted_at')
            ->orderBy('country_name')
            ->get(['id', 'country_name']);
    }

    public function create(array $attributes, int $userId, string $userName, array $requestData): Applicant
    {
        $applicant = Applicant::create([
            'name' => $attributes['name_en'],
            'name_en' => $attributes['name_en'],
            'name_ar' => $attributes['name_ar'] ?? null,
            'address_en' => $attributes['address_en'] ?? null,
            'address_ar' => $attributes['address_ar'] ?? null,
            'code' => $this->normalizeCode($attributes['code'] ?? null),
            'country_id' => $attributes['country'] ?? null,
            'added_by' => $userId,
        ]);

        Log::info(json_encode($requestData) . '/' . $userName);

        return $applicant;
    }

    public function update(Applicant $applicant, array $attributes, array $requestData, string $userName): Applicant
    {
        $payload = array_intersect_key($attributes, array_flip([
            'name_en',
            'name_ar',
            'address_en',
            'address_ar',
        ]));

        if (array_key_exists('country_id', $attributes)) {
            $payload['country_id'] = $attributes['country_id'];
        }
        if (!empty($attributes['code'])) {
            $payload['code'] = $this->normalizeCode($attributes['code']);
        }

        $applicant->fill($payload)->save();
        Log::info(json_encode($requestData) . '/' . $userName);

        return $applicant;
    }

    public function delete(Applicant $applicant, string $userName): void
    {
        $applicant->delete();
        Log::info("Applicant soft deleted: ID {$applicant->id} by user: {$userName}");
    }

    public function getConsolidationOptions()
    {
        return DB::table('applicants')
            ->select('id', 'name', 'code', 'country_id')
            ->whereNull('deleted_at')
            ->orderBy('name')
            ->get();
    }

    public function consolidate(int $targetId, array $sourceIds, string $userName): array
    {
        if (in_array($targetId, $sourceIds)) {
            throw new \InvalidArgumentException('Target applicant cannot be in the source list');
        }

        $result = DB::transaction(function () use ($targetId, $sourceIds) {
            $target = DB::table('applicants')->where('id', $targetId)->first();
            $sources = DB::table('applicants')->whereIn('id', $sourceIds)->get();
            $updatedTickets = DB::table('trade_mark_tickets')
                ->whereIn('applicant_id', $sourceIds)
                ->update(['applicant_id' => $targetId]);

            return [
                'target_name' => $target->name,
                'source_names' => $sources->pluck('name'),
                'source_count' => count($sourceIds),
                'updated_tickets' => $updatedTickets,
            ];
        });

        Log::info('Applicant consolidation completed', [
            'user' => $userName,
            'target_applicant' => $result['target_name'],
            'source_applicants' => $result['source_names'],
            'updated_tickets' => $result['updated_tickets'],
            'source_applicants_count' => $result['source_count'],
        ]);

        return $result;
    }

    public function restore(int $id, string $userName): string
    {
        $applicant = Applicant::withTrashed()->find($id);
        if (!$applicant) {
            return 'not_found';
        }
        if (!$applicant->trashed()) {
            return 'not_deleted';
        }

        $applicant->restore();
        Log::info("Applicant restored: ID {$id} by user: {$userName}");

        return 'restored';
    }

    public function forceDelete(int $id, string $userName): string
    {
        $applicant = Applicant::withTrashed()->find($id);
        if (!$applicant) {
            return 'not_found';
        }
        if (!$applicant->trashed()) {
            return 'not_deleted';
        }

        $applicant->forceDelete();
        Log::info("Applicant permanently deleted: ID {$id} by user: {$userName}");

        return 'deleted';
    }

    public function normalizeCode(?string $code): ?string
    {
        return $code === null || trim($code) === '' ? null : strtoupper(trim($code));
    }

    private function applyFilters(
        $query,
        array $filters,
        string $identityType,
        array $sortColumns,
        array $allowedSorts,
        string $defaultSort,
        string $defaultOrder
    ): void {
        $search = $filters['search'] ?? '';
        if ($search !== '') {
            $query->where(function ($builder) use ($search, $identityType) {
                if (IdentityMasker::canSee($identityType)) {
                    $builder->where('applicants.name', 'LIKE', "%{$search}%")
                        ->orWhere('applicants.name_en', 'LIKE', "%{$search}%")
                        ->orWhere('applicants.name_ar', 'LIKE', "%{$search}%")
                        ->orWhere('applicants.address_en', 'LIKE', "%{$search}%")
                        ->orWhere('applicants.address_ar', 'LIKE', "%{$search}%")
                        ->orWhere('applicants.code', 'LIKE', "%{$search}%");
                } else {
                    $builder->where('applicants.code', 'LIKE', "%{$search}%");
                }

                $builder->orWhere('countries.country_name', 'LIKE', "%{$search}%")
                    ->orWhere('users.username', 'LIKE', "%{$search}%");
            });
        }

        if (($filters['country_filter'] ?? '') !== '') {
            $query->where('applicants.country_id', $filters['country_filter']);
        }

        $sortBy = $filters['sort_by'] ?? $defaultSort;
        $sortOrder = $filters['sort_order'] ?? $defaultOrder;
        if (!in_array($sortBy, $allowedSorts, true)) {
            $sortBy = $defaultSort;
        }
        $sortOrder = strtolower($sortOrder) === 'desc' ? 'desc' : 'asc';

        $query->orderBy($sortColumns[$sortBy], $sortOrder);
    }
}
