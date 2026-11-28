<?php

namespace Modules\POA\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class POAApplicantLookupService
{
    public const MODULE_TRADEMARKS = 'trademarks';

    public const MODULE_PATENT = 'patent';

    public const MODULE_LITIGATION = 'litigation';

    /**
     * @return array<int, array{code: string, label: string}>
     */
    public function modules(): array
    {
        return [
            ['code' => self::MODULE_TRADEMARKS, 'label' => 'Trade Marks'],
            ['code' => self::MODULE_PATENT, 'label' => 'Patent'],
            ['code' => self::MODULE_LITIGATION, 'label' => 'Litigation'],
        ];
    }

    public function isValidModule(string $module): bool
    {
        return in_array($module, [
            self::MODULE_TRADEMARKS,
            self::MODULE_PATENT,
            self::MODULE_LITIGATION,
        ], true);
    }

    /**
     * @return array<int, array{id: int, text: string, name: string, name_en: string|null, name_ar: string|null, address_en: string|null, address_ar: string|null}>
     */
    public function search(string $module, ?string $term = null, int $limit = 50, ?array $onlyIds = null): array
    {
        if (is_array($onlyIds) && $onlyIds === []) {
            return [];
        }

        $query = $this->baseQuery($module);

        if (is_array($onlyIds)) {
            $query->whereIn($this->table($module).'.id', array_map('intval', $onlyIds));
        }

        if ($term) {
            $this->applySearch($query, $module, $term);
        }

        return $query
            ->orderBy($this->orderColumn($module))
            ->limit($limit)
            ->get()
            ->map(fn ($row) => $this->formatRow($module, $row))
            ->values()
            ->all();
    }

    public function find(string $module, int $id): ?array
    {
        $row = $this->baseQuery($module)->where($this->table($module) . '.id', $id)->first();

        if (! $row) {
            return null;
        }

        return $this->formatRow($module, $row);
    }

    public function exists(string $module, int $id): bool
    {
        return $this->baseQuery($module)->where($this->table($module) . '.id', $id)->exists();
    }

    public function resolveName(string $module, int $id): ?string
    {
        return $this->find($module, $id)['name_en'] ?? null;
    }

    /**
     * Bilingual applicant fields for POA document composition.
     *
     * @return array{applicant_name: string, applicant_name_ar: string|null, applicant_address: string, applicant_address_ar: string|null}|null
     */
    public function documentFields(string $module, int $id): ?array
    {
        $applicant = $this->find($module, $id);
        if (! $applicant) {
            return null;
        }
        return [
            'applicant_name' => $applicant['name_en'] ?? $applicant['name'] ?? '',
            'applicant_name_ar' => $applicant['name_ar']?? $applicant['name'] ,
            'applicant_address' => $applicant['address_en'] ?? '',
            'applicant_address_ar' => $applicant['address_ar'],
        ];
    }

    protected function table(string $module): string
    {
        return match ($module) {
            self::MODULE_TRADEMARKS => 'applicants',
            self::MODULE_PATENT => 'pt_applicants',
            self::MODULE_LITIGATION => 'li_clients',
            default => throw new InvalidArgumentException("Unknown module: {$module}"),
        };
    }

    protected function orderColumn(string $module): string
    {
        return match ($module) {
            self::MODULE_LITIGATION => 'client_name',
            default => Schema::hasColumn($this->table($module), 'name_en') ? 'name_en' : 'name',
        };
    }

    /**
     * @return \Illuminate\Database\Query\Builder
     */
    protected function baseQuery(string $module)
    {
        return match ($module) {
            self::MODULE_TRADEMARKS => DB::table('applicants')
                ->whereNull('deleted_at')
                ->select($this->selectColumns('applicants')),

            self::MODULE_PATENT => DB::table('pt_applicants')
                ->select($this->selectColumns('pt_applicants')),

            self::MODULE_LITIGATION => DB::table('li_clients')
                ->whereNull('deleted_at')
                ->select([
                    'id',
                    DB::raw('client_name as name'),
                    DB::raw('client_name as name_en'),
                    DB::raw('NULL as name_ar'),
                    DB::raw('NULL as address_en'),
                    DB::raw('NULL as address_ar'),
                ]),

            default => throw new InvalidArgumentException("Unknown module: {$module}"),
        };
    }

    /**
     * @return array<int, string|\Illuminate\Database\Query\Expression>
     */
    protected function selectColumns(string $table): array
    {
        $columns = ['id', 'name'];

        foreach (['name_en', 'name_ar', 'address_en', 'address_ar'] as $column) {
            if (Schema::hasColumn($table, $column)) {
                $columns[] = $column;
            }
        }

        return $columns;
    }

    /**
     * @param  \Illuminate\Database\Query\Builder  $query
     */
    protected function applySearch($query, string $module, string $term): void
    {
        $like = '%' . $term . '%';

        if ($module === self::MODULE_LITIGATION) {
            $query->where('client_name', 'like', $like);

            return;
        }

        $table = $this->table($module);
        $query->where(function ($q) use ($like, $table) {
            $q->where('name', 'like', $like);
            if (Schema::hasColumn($table, 'name_en')) {
                $q->orWhere('name_en', 'like', $like);
            }
            if (Schema::hasColumn($table, 'name_ar')) {
                $q->orWhere('name_ar', 'like', $like);
            }
        });
    }

    /**
     * @param  object  $row
     * @return array{id: int, text: string, name: string, name_en: string|null, name_ar: string|null, address_en: string|null, address_ar: string|null}
     */
    protected function formatRow(string $module, object $row): array
    {
        $nameEn = trim((string) ($row->name_en ?? $row->name ?? ''));
        $nameAr = trim((string) ($row->name_ar ?? ''));
        $addressEn = trim((string) ($row->address_en ?? ''));
        $addressAr = trim((string) ($row->address_ar ?? ''));

        $text = $nameEn;
        if ($nameAr !== '' && $nameAr !== $nameEn) {
            $text .= ' — ' . $nameAr;
        }

        return [
            'id' => (int) $row->id,
            'text' => $text,
            'name' => $nameEn,
            'name_en' => $nameEn ?: null,
            'name_ar' => $nameAr ?: null,
            'address_en' => $addressEn ?: null,
            'address_ar' => $addressAr ?: null,
        ];
    }
}
