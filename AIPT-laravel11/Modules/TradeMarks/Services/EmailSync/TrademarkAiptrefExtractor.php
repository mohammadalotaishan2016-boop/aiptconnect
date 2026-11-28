<?php

namespace Modules\TradeMarks\Services\EmailSync;

use App\Models\TradeMarkTicket;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TrademarkAiptrefExtractor
{
    public function __construct(
        protected TrademarkEmailBodyParser $bodyParser
    ) {
    }

    /**
     * @return array{
     *   aiptref: string|null,
     *   filing_no: string|null,
     *   trademark_id: int|null,
     *   matched_by: string|null,
     *   candidates: array<int, string>,
     *   matches: array<int, array<string, mixed>>
     * }
     */
    public function extract(string $subject, string $body, ?string $bodyHtml = null): array
    {
        $plainText = trim($subject . "\n" . $body);
        if ($plainText === '' && empty($bodyHtml)) {
            return $this->emptyResult();
        }

        $normalizedText = $this->normalizeText($plainText);
        $tableRows = $this->bodyParser->extractRows($bodyHtml, $plainText);
        $matches = [];

        // 1) Resolve structured table / grid rows (highest confidence)
        foreach ($tableRows as $row) {
            foreach ($this->resolveFilingRow($row) as $resolved) {
                if (!$this->matchExists($matches, $resolved)) {
                    $matches[] = $resolved;
                }
            }
        }

        // 2) AIPTref (single-ticket priority)
        $aiptrefMatch = $this->matchField(
            $normalizedText,
            'aiptref',
            (array) config('trademarks.email_sync.aiptref_patterns', []),
            $this->knownValues('aiptref')
        );

        if ($aiptrefMatch['trademark_id']) {
            $match = $this->formatMatch($aiptrefMatch, 'aiptref');
            if (!$this->matchExists($matches, $match)) {
                array_unshift($matches, $match);
            }
        }

        // 3) Known filing numbers mentioned in text (DB scan)
        foreach ($this->knownValues('filing_no') as $knownFiling) {
            if (!$this->bodyParser->looksLikeFilingNumber($knownFiling)) {
                continue;
            }
            if (!$this->containsToken($normalizedText, $knownFiling)) {
                continue;
            }
            foreach ($this->resolveByFilingNo($knownFiling, null, null, 'known_db') as $resolved) {
                if (!$this->matchExists($matches, $resolved)) {
                    $matches[] = $resolved;
                }
            }
        }

        // 4) Strict label patterns (FILING NO: 12345) — never "filing procedure"
        if (empty($matches)) {
            foreach ($this->strictFilingCandidates($normalizedText) as $candidate) {
                foreach ($this->resolveByFilingNo($candidate, null, null, 'label') as $resolved) {
                    if (!$this->matchExists($matches, $resolved)) {
                        $matches[] = $resolved;
                    }
                }
            }
        }

        $dbMatches = array_values(array_filter($matches, fn ($m) => !empty($m['trademark_id'])));
        $primary = $dbMatches[0] ?? $matches[0] ?? null;

        $allCandidates = array_values(array_unique(array_merge(
            $aiptrefMatch['candidates'],
            array_map(fn ($r) => (string) $r['filing_no'], $tableRows),
            array_map(fn ($m) => (string) ($m['filing_no'] ?? $m['aiptref'] ?? ''), $matches)
        )));

        return [
            'aiptref' => $primary['aiptref'] ?? $aiptrefMatch['value'],
            'filing_no' => $primary['filing_no'] ?? null,
            'trademark_id' => $primary['trademark_id'] ?? null,
            'matched_by' => $primary['matched_by'] ?? null,
            'candidates' => array_values(array_filter($allCandidates)),
            'matches' => $matches,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<int, array<string, mixed>>
     */
    protected function resolveFilingRow(array $row): array
    {
        $filingNo = trim((string) ($row['filing_no'] ?? ''));
        if ($filingNo === '') {
            return [];
        }

        return $this->resolveByFilingNo(
            $filingNo,
            $row['class'] ?? null,
            $row['country'] ?? null,
            (string) ($row['source'] ?? 'table')
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function resolveByFilingNo(string $filingNo, ?string $class, ?string $country, string $source): array
    {
        if (!$this->bodyParser->looksLikeFilingNumber($filingNo)) {
            return [];
        }

        $hasClassFilter = $class !== null && $class !== '';
        $hasCountryFilter = $country !== null && trim((string) $country) !== '';

        $tickets = $this->filingNoQuery($filingNo, $class, $country)->get(['id', 'aiptref', 'filing_no', 'class']);

        $usedFallback = false;
        if ($tickets->isEmpty() && ($hasClassFilter || $hasCountryFilter)) {
            $tickets = $this->filingNoQuery($filingNo, null, null)->get(['id', 'aiptref', 'filing_no', 'class']);
            $usedFallback = true;
        }

        if ($tickets->isEmpty()) {
            return [[
                'filing_no' => $filingNo,
                'aiptref' => null,
                'trademark_id' => null,
                'matched_by' => 'filing_no',
                'class' => $class,
                'country' => $country,
                'source' => $source,
            ]];
        }

        return $tickets->map(function ($ticket) use ($filingNo, $class, $country, $source, $usedFallback) {
            return [
                'filing_no' => $filingNo,
                'aiptref' => $ticket->aiptref,
                'trademark_id' => (int) $ticket->id,
                'matched_by' => 'filing_no',
                'class' => $class,
                'db_class' => $ticket->class,
                'class_mismatch' => $class !== null && $class !== '' && !$this->ticketClassMatches($ticket->class, $class),
                'matched_with_fallback' => $usedFallback,
                'country' => $country,
                'source' => $source,
            ];
        })->all();
    }

  /**
     * @return \Illuminate\Database\Eloquent\Builder<TradeMarkTicket>
     */
    protected function filingNoQuery(string $filingNo, ?string $class, ?string $country)
    {
        $query = TradeMarkTicket::query()
            ->whereNull('deleted_at')
            ->where('filing_no', $filingNo);

        if ($class !== null && $class !== '') {
            $query->where(function ($q) use ($class) {
                $q->where('class', $class)
                    ->orWhere('class', 'like', '%,' . $class . ',%')
                    ->orWhere('class', 'like', $class . ',%')
                    ->orWhere('class', 'like', '%,' . $class);
            });
        }

        if ($country !== null && trim($country) !== '') {
            $countryName = trim($country);
            $countryId = DB::table('countries')
                ->whereRaw('UPPER(country_name) = ?', [mb_strtoupper($countryName)])
                ->orWhereRaw('UPPER(country_name) LIKE ?', ['%' . mb_strtoupper($countryName) . '%'])
                ->value('id');
            if ($countryId) {
                $query->where('country_id', $countryId);
            }
        }

        return $query;
    }

    protected function ticketClassMatches(?string $dbClass, string $emailClass): bool
    {
        if ($dbClass === null || $dbClass === '') {
            return false;
        }

        if ($dbClass === $emailClass) {
            return true;
        }

        $parts = array_map('trim', explode(',', $dbClass));

        return in_array($emailClass, $parts, true);
    }

    /**
     * @param array{value: string|null, trademark_id: int|null, candidates: array<int, string>} $fieldMatch
     * @return array<string, mixed>
     */
    protected function formatMatch(array $fieldMatch, string $matchedBy): array
    {
        $ticket = null;
        if ($fieldMatch['trademark_id']) {
            $ticket = TradeMarkTicket::find($fieldMatch['trademark_id'], ['id', 'aiptref', 'filing_no', 'class']);
        }

        return [
            'aiptref' => $matchedBy === 'aiptref' ? $fieldMatch['value'] : $ticket?->aiptref,
            'filing_no' => $ticket?->filing_no,
            'trademark_id' => $fieldMatch['trademark_id'],
            'matched_by' => $matchedBy,
            'class' => $ticket?->class,
            'country' => null,
            'source' => $matchedBy,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $matches
     */
    protected function matchExists(array $matches, array $candidate): bool
    {
        foreach ($matches as $m) {
            if ((int) ($m['trademark_id'] ?? 0) > 0 && (int) ($m['trademark_id'] ?? 0) === (int) ($candidate['trademark_id'] ?? 0)) {
                return true;
            }
            if (empty($m['trademark_id']) && empty($candidate['trademark_id'])
                && ($m['filing_no'] ?? '') !== '' && ($m['filing_no'] ?? '') === ($candidate['filing_no'] ?? '')) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function strictFilingCandidates(string $normalizedText): array
    {
        $patterns = [
            '/\bFILING\s*(?:NO|NUMBER|#|REF)\s*[:\.\-]?\s*([0-9][\w\-\/]{3,20})\b/u',
            '/\bAPPLICATION\s*(?:NO|NUMBER|#|REF)\s*[:\.\-]?\s*([0-9][\w\-\/]{3,20})\b/u',
            '/\bAPP\s*(?:NO|NUMBER|#)\s*[:\.\-]?\s*([0-9][\w\-\/]{3,20})\b/u',
        ];

        $found = [];
        foreach ($patterns as $pattern) {
            if (@preg_match_all($pattern, $normalizedText, $matches)) {
                foreach (($matches[1] ?? []) as $match) {
                    $candidate = trim((string) $match);
                    if ($this->bodyParser->looksLikeFilingNumber($candidate)) {
                        $found[] = $candidate;
                    }
                }
            }
        }

        return array_values(array_unique($found));
    }

    /**
     * @param array<int, string> $patterns
     * @param array<int, string> $knownValues
     * @return array{value: string|null, trademark_id: int|null, candidates: array<int, string>}
     */
    protected function matchField(string $normalizedText, string $column, array $patterns, array $knownValues): array
    {
        $candidates = [];

        foreach ($patterns as $pattern) {
            if (!is_string($pattern) || $pattern === '') {
                continue;
            }
            if (@preg_match_all($pattern, $normalizedText, $matches)) {
                foreach (($matches[1] ?? $matches[0] ?? []) as $match) {
                    $candidate = trim((string) $match);
                    if ($candidate !== '') {
                        $candidates[] = $candidate;
                    }
                }
            }
        }

        foreach ($knownValues as $known) {
            if ($this->containsToken($normalizedText, $known)) {
                $candidates[] = $known;
            }
        }

        $candidates = array_values(array_unique($candidates));
        if (empty($candidates)) {
            return ['value' => null, 'trademark_id' => null, 'candidates' => []];
        }

        $ticket = TradeMarkTicket::query()
            ->whereNull('deleted_at')
            ->whereIn($column, $candidates)
            ->orderByRaw('LENGTH(' . $column . ') DESC')
            ->first(['id', 'aiptref', 'filing_no']);

        if ($ticket) {
            return [
                'value' => (string) $ticket->{$column},
                'trademark_id' => (int) $ticket->id,
                'candidates' => $candidates,
            ];
        }

        return [
            'value' => $candidates[0],
            'trademark_id' => null,
            'candidates' => $candidates,
        ];
    }

    protected function containsToken(string $haystack, string $token): bool
    {
        $token = mb_strtoupper(trim($token));
        if ($token === '' || mb_strlen($token) < 3) {
            return false;
        }

        if (preg_match('/^\d+$/', $token)) {
            return (bool) preg_match('/(?<!\d)' . preg_quote($token, '/') . '(?!\d)/', $haystack);
        }

        return str_contains($haystack, $token);
    }

    protected function emptyResult(): array
    {
        return [
            'aiptref' => null,
            'filing_no' => null,
            'trademark_id' => null,
            'matched_by' => null,
            'candidates' => [],
            'matches' => [],
        ];
    }

    protected function normalizeText(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $text) ?? $text));
    }

    /**
     * @return array<int, string>
     */
    protected function knownValues(string $column): array
    {
        $cacheKey = 'trademarks_known_' . $column . '_v2';

        return Cache::remember($cacheKey, 300, function () use ($column) {
            return DB::table('trade_mark_tickets')
                ->whereNull('deleted_at')
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->orderByDesc(DB::raw('LENGTH(' . $column . ')'))
                ->limit(15000)
                ->pluck($column)
                ->map(fn ($value) => (string) $value)
                ->all();
        });
    }
}
