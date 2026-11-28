<?php

namespace Modules\POA\Services;

use Illuminate\Support\Facades\DB;

/**
 * Resolves countries table rows for Legalized GCC / Egypt profiles.
 */
class POACountryResolver
{
    /**
     * @param  array<int, string>  $needles  Name fragments (word-boundary matched)
     */
    public function findId(array $needles, string $iso): ?int
    {
        $iso = strtoupper(trim($iso));

        $byCode = DB::table('countries')
            ->whereNull('deleted_at')
            ->whereRaw('UPPER(code) = ?', [$iso])
            ->value('id');

        if ($byCode) {
            return (int) $byCode;
        }

        // Exact name first (English common names)
        foreach ($needles as $needle) {
            $exact = DB::table('countries')
                ->whereNull('deleted_at')
                ->where('country_name', $needle)
                ->value('id');

            if ($exact) {
                return (int) $exact;
            }
        }

        // Word-boundary LIKE to avoid "Oman" matching "Romania"
        foreach ($needles as $needle) {
            $rows = DB::table('countries')
                ->whereNull('deleted_at')
                ->where('country_name', 'like', '%'.$needle.'%')
                ->get(['id', 'country_name']);

            foreach ($rows as $row) {
                if (preg_match('/\b'.preg_quote($needle, '/').'\b/iu', (string) $row->country_name)) {
                    return (int) $row->id;
                }
            }
        }

        return null;
    }

    /**
     * @return array{id: int, code: string|null, country_name: string}|null
     */
    public function find(array $needles, string $iso): ?array
    {
        $id = $this->findId($needles, $iso);
        if (! $id) {
            return null;
        }

        $row = DB::table('countries')->where('id', $id)->first(['id', 'code', 'country_name']);

        return $row ? [
            'id' => (int) $row->id,
            'code' => $row->code,
            'country_name' => (string) $row->country_name,
        ] : null;
    }
}
