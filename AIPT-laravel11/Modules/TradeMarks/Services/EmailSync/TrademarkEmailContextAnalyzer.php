<?php

namespace Modules\TradeMarks\Services\EmailSync;

use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Entities\TrademarkEmailActionRule;

class TrademarkEmailContextAnalyzer
{
    /**
     * @return array{
     *   methode_id: int|null,
     *   procedure_id: int|null,
     *   summary: string,
     *   confidence: string
     * }
     */
    public function analyze(string $subject, string $body): array
    {
        $text = $this->normalizeText($subject . "\n" . $body);
        $methodeId = null;
        $procedureId = null;
        $reasons = [];

        $phraseMatch = $this->matchContextPhrases($text);
        if ($phraseMatch['methode_id']) {
            $methodeId = $phraseMatch['methode_id'];
            $reasons[] = 'phrase→status:' . $phraseMatch['methode_label'];
        }
        if ($phraseMatch['procedure_id']) {
            $procedureId = $phraseMatch['procedure_id'];
            $reasons[] = 'phrase→procedure:' . $phraseMatch['procedure_label'];
        }

        $ruleMatches = $this->matchRules($text);
        if (!$methodeId && $ruleMatches['methode_id']) {
            $methodeId = $ruleMatches['methode_id'];
            $reasons[] = 'rule→status:' . $ruleMatches['methode_label'];
        }
        if (!$procedureId && $ruleMatches['procedure_id']) {
            $procedureId = $ruleMatches['procedure_id'];
            $reasons[] = 'rule→procedure:' . $ruleMatches['procedure_label'];
        }

        if (!$procedureId) {
            $procedureMatch = $this->matchByName($text, $this->trademarkProcedures());
            if ($procedureMatch) {
                $procedureId = $procedureMatch['id'];
                $reasons[] = 'text→procedure:' . $procedureMatch['name'];
            }
        }

        if (!$methodeId) {
            $methodeMatch = $this->matchByName($text, $this->trademarkMethodes(), true);
            if ($methodeMatch) {
                $methodeId = $methodeMatch['id'];
                $reasons[] = 'text→status:' . $methodeMatch['name'];
            }
        }

        if ($procedureId && !$methodeId) {
            $linkedMethode = DB::table('procedures')
                ->where('id', $procedureId)
                ->whereNull('deleted_at')
                ->value('methode_id');
            if ($linkedMethode) {
                $methodeId = (int) $linkedMethode;
                $reasons[] = 'procedure-linked-status';
            }
        }

        $confidence = 'low';
        if ($methodeId && $procedureId) {
            $confidence = 'high';
        } elseif ($methodeId || $procedureId) {
            $confidence = !empty($phraseMatch['methode_id']) || !empty($phraseMatch['procedure_id']) ? 'high' : 'medium';
        }

        return [
            'methode_id' => $methodeId,
            'procedure_id' => $procedureId,
            'summary' => empty($reasons) ? 'No status/procedure keywords detected.' : implode('; ', $reasons),
            'confidence' => $confidence,
        ];
    }

    /**
     * @return array{methode_id: int|null, procedure_id: int|null, methode_label: string, procedure_label: string}
     */
    protected function matchContextPhrases(string $text): array
    {
        $methodeId = null;
        $procedureId = null;
        $methodeLabel = '';
        $procedureLabel = '';

        foreach ((array) config('trademarks.email_sync.context_phrases', []) as $phrase) {
            $pattern = (string) ($phrase['pattern'] ?? '');
            if ($pattern === '' || @preg_match($pattern, $text) !== 1) {
                continue;
            }

            $label = (string) ($phrase['label'] ?? 'context phrase');

            if (!$methodeId && !empty($phrase['methode'])) {
                $id = $this->resolveMethodeId((string) $phrase['methode']);
                if ($id) {
                    $methodeId = $id;
                    $methodeLabel = $label;
                }
            }

            if (!$procedureId && !empty($phrase['procedure'])) {
                $id = $this->resolveProcedureId((string) $phrase['procedure']);
                if ($id) {
                    $procedureId = $id;
                    $procedureLabel = $label;
                }
            }

            if ($methodeId && $procedureId) {
                break;
            }
        }

        return [
            'methode_id' => $methodeId,
            'procedure_id' => $procedureId,
            'methode_label' => $methodeLabel,
            'procedure_label' => $procedureLabel,
        ];
    }

    /**
     * @return array{methode_id: int|null, procedure_id: int|null, methode_label: string, procedure_label: string}
     */
    protected function matchRules(string $text): array
    {
        $methodeId = null;
        $procedureId = null;
        $methodeLabel = '';
        $procedureLabel = '';

        $rules = TrademarkEmailActionRule::query()
            ->where('is_active', true)
            ->orderByDesc('priority')
            ->get();

        foreach ($rules as $rule) {
            if (!$this->ruleMatches($text, $rule->keyword, $rule->match_type)) {
                continue;
            }

            if (!$methodeId && $rule->methode_id) {
                $methodeId = (int) $rule->methode_id;
                $methodeLabel = $rule->keyword;
            }
            if (!$procedureId && $rule->procedure_id) {
                $procedureId = (int) $rule->procedure_id;
                $procedureLabel = $rule->keyword;
            }

            if ($methodeId && $procedureId) {
                break;
            }
        }

        return [
            'methode_id' => $methodeId,
            'procedure_id' => $procedureId,
            'methode_label' => $methodeLabel,
            'procedure_label' => $procedureLabel,
        ];
    }

    protected function normalizeText(string $text): string
    {
        // Outlook/Gmail often wrap emphasized words in *asterisks* or _underscores_,
        // which breaks \b word-boundary phrase rules (e.g. *published*).
        $text = preg_replace('/\*([^*]+)\*/u', '$1', $text) ?? $text;
        $text = preg_replace('/_([^_]+)_/u', '$1', $text) ?? $text;

        return mb_strtolower(trim($text));
    }

    protected function ruleMatches(string $text, string $keyword, string $matchType): bool
    {
        if ($keyword === '') {
            return false;
        }

        if ($matchType === 'regex') {
            return @preg_match($keyword, $text) === 1;
        }

        return str_contains($text, mb_strtolower($keyword));
    }

    /**
     * @param array<int, array{id: int, name: string}> $items
     * @return array{id: int, name: string}|null
     */
    protected function matchByName(string $text, array $items, bool $applyStatusGuards = false): ?array
    {
        $best = null;
        $bestScore = 0;

        foreach ($items as $item) {
            $name = mb_strtolower(trim($item['name']));
            if ($name === '' || mb_strlen($name) < 4) {
                continue;
            }

            if ($applyStatusGuards && !$this->statusNameAllowedInText($text, $item['name'])) {
                continue;
            }

            if (!$this->nameAppearsInText($text, $name)) {
                continue;
            }

            $score = mb_strlen($name);
            if (str_contains($name, ' ')) {
                $score += 10;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $item;
            }
        }

        return $best;
    }

    protected function nameAppearsInText(string $text, string $name): bool
    {
        if (str_contains($name, ' ')) {
            return str_contains($text, $name);
        }

        return @preg_match('/\b' . preg_quote($name, '/') . '\b/u', $text) === 1;
    }

    protected function statusNameAllowedInText(string $text, string $statusName): bool
    {
        $guards = (array) config('trademarks.email_sync.status_guards.' . $statusName, []);

        foreach ($guards['reject_if'] ?? [] as $pattern) {
            if (@preg_match($pattern, $text) === 1) {
                return false;
            }
        }

        $acceptPatterns = $guards['accept_if'] ?? [];
        if (!empty($acceptPatterns)) {
            foreach ($acceptPatterns as $pattern) {
                if (@preg_match($pattern, $text) === 1) {
                    return true;
                }
            }

            return false;
        }

        return $this->nameAppearsInText($text, mb_strtolower($statusName));
    }

    protected function resolveMethodeId(string $name): ?int
    {
        $id = DB::table('methodes')
            ->whereRaw('LOWER(_methode_name) = ?', [mb_strtolower(trim($name))])
            ->value('id');

        return $id ? (int) $id : null;
    }

    protected function resolveProcedureId(string $name): ?int
    {
        $id = DB::table('procedures')
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(procedure_name) = ?', [mb_strtolower(trim($name))])
            ->value('id');

        return $id ? (int) $id : null;
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    protected function trademarkProcedures(): array
    {
        return DB::table('procedures')
            ->whereNull('deleted_at')
            ->where('methode_id', '!=', 2646)
            ->orderByDesc(DB::raw('LENGTH(procedure_name)'))
            ->get(['id', 'procedure_name'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'name' => (string) $row->procedure_name])
            ->all();
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    protected function trademarkMethodes(): array
    {
        return DB::table('methodes')
            ->orderByDesc(DB::raw('LENGTH(_methode_name)'))
            ->get(['id', '_methode_name'])
            ->map(fn ($row) => ['id' => (int) $row->id, 'name' => (string) $row->_methode_name])
            ->all();
    }
}
