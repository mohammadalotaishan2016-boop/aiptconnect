<?php

namespace Modules\Litigation\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The filters shared by the Litigation reports: cases (/reportresult), deadlines, procedures and opponent trademarks.
 * Each report gives the column behind each form field; a field whose column is not given is ignored.
 */
class ReportFilter
{
    /** form field => column key */
    private const ID_FIELDS = [
        'countries' => 'country',
        'methodes' => 'methode',
        'clients' => 'client',
        'users' => 'user',
        'procedures' => 'procedure',
        'cases' => 'case',
    ];

    /** column key => [from field, to field] */
    private const DATE_FIELDS = [
        'date' => ['starts_at', 'ends_at'],
        'created' => ['starts_create_at', 'ends_create_at'],
    ];

    /**
     * @param  array<string, string>  $columns  country, methode, client, user, procedure, case, date, created → column or SQL expression
     * @param  array<string, string>  $searchColumns  search type ('1', '2', '3') → column
     * @param  string|null  $defaultSearchType  the type used when the form sends none; null = no search without a type
     */
    public function __construct(
        private array $columns,
        private array $searchColumns,
        private ?string $defaultSearchType = null
    ) {}

    /** The filters of the cases and deadlines reports, on li_cases columns (with a table prefix such as 'li_cases.'). */
    public static function cases(string $prefix = ''): self
    {
        return new self([
            'country' => $prefix . 'country_id',
            'methode' => $prefix . 'methode_id',
            'client' => $prefix . 'client_id',
            'user' => $prefix . 'attorney_id',
            'date' => $prefix . 'filing_date',
            'created' => $prefix . 'created_at',
        ], [
            '1' => $prefix . 'title',
            '2' => $prefix . 'aiptref',
            '3' => $prefix . 'case_number',
        ]);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder
     */
    public function apply($query, Request $request)
    {
        foreach (self::ID_FIELDS as $field => $key) {
            if (isset($this->columns[$key]) && (int) $request->input($field) != 0) {
                $query->where($this->column($key), (int) $request->input($field));
            }
        }

        foreach (self::DATE_FIELDS as $key => [$from, $to]) {
            if (isset($this->columns[$key]) && !empty($request->input($from)) && !empty($request->input($to))) {
                // the form sends days: compare days, so the last day counts on datetime/timestamp columns too
                $query->whereDate($this->column($key), '>=', $request->input($from))
                      ->whereDate($this->column($key), '<=', $request->input($to));
            }
        }


        $type = (string) ($request->input('type') ?? $this->defaultSearchType);
        if (!empty($request->input('search')) && isset($this->searchColumns[$type])) {
            $query->where($this->searchColumns[$type], 'like', '%' . $request->input('search') . '%');
        }

        return $query;
    }

    /** a plain column, or a raw SQL expression such as COALESCE(c.client_id, ot.client_id) */
    private function column(string $key)
    {
        return str_contains($this->columns[$key], '(') ? DB::raw($this->columns[$key]) : $this->columns[$key];
    }
}
