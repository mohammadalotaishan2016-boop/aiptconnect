<?php

namespace Modules\TradeMarks\Services\EmailSync;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Entities\TrademarkEmailActionRule;
use Modules\TradeMarks\Entities\TrademarkEmailSyncState;
use Modules\TradeMarks\Entities\TrademarkSyncedEmail;

class TrademarkEmailSyncManagementService
{
    public function __construct(
        private MailInboxClientFactory $clientFactory,
        private TrademarkEmailSyncService $syncService,
        private TrademarkEmailApplicator $applicator
    ) {
    }

    /**
     * @return array{emails: LengthAwarePaginator, stats: Collection, syncState: ?TrademarkEmailSyncState, isConfigured: bool, configProblems: array, emailProvider: string}
     */
    public function getIndexData(array $filters): array
    {
        $query = TrademarkSyncedEmail::query()->orderByDesc('received_at');

        foreach (['status' => 'processing_status', 'aiptref' => 'aiptref', 'filing_no' => 'filing_no'] as $filter => $column) {
            if (isset($filters[$filter]) && $filters[$filter] !== '') {
                $value = $filters[$filter];
                $query->where(
                    $column,
                    in_array($filter, ['aiptref', 'filing_no'], true) ? 'like' : '=',
                    in_array($filter, ['aiptref', 'filing_no'], true) ? '%' . $value . '%' : $value
                );
            }
        }

        if (isset($filters['q']) && $filters['q'] !== '') {
            $search = $filters['q'];
            $query->where(function ($builder) use ($search) {
                $builder->where('subject', 'like', "%{$search}%")
                    ->orWhere('from_email', 'like', "%{$search}%")
                    ->orWhere('body_preview', 'like', "%{$search}%");
            });
        }

        $config = config('trademarks.email_sync', []);
        $inboxClient = $this->clientFactory->make();

        return [
            'emails' => $query->paginate(20)->withQueryString(),
            'stats' => TrademarkSyncedEmail::query()
                ->selectRaw('processing_status, COUNT(*) as total')
                ->groupBy('processing_status')
                ->pluck('total', 'processing_status'),
            'syncState' => TrademarkEmailSyncState::query()
                ->where('mailbox', 'like', ($config['mailbox'] ?? '') . '%')
                ->first(),
            'isConfigured' => $inboxClient->isConfigured(),
            'configProblems' => $inboxClient->configurationProblems(),
            'emailProvider' => $config['provider'] ?? 'imap',
        ];
    }

    /**
     * @return array{email: TrademarkSyncedEmail, methodeName: ?string, procedureName: ?string}
     */
    public function getEmailDetails(int $id): array
    {
        $email = TrademarkSyncedEmail::with('trademark')->findOrFail($id);

        return [
            'email' => $email,
            'methodeName' => $email->suggested_methode_id
                ? DB::table('methodes')->where('id', $email->suggested_methode_id)->value('_methode_name')
                : null,
            'procedureName' => $email->suggested_procedure_id
                ? DB::table('procedures')->where('id', $email->suggested_procedure_id)->value('procedure_name')
                : null,
        ];
    }

    /**
     * @return array{cfg: array, syncState: ?TrademarkEmailSyncState, isConfigured: bool, configProblems: array}
     */
    public function getSettingsData(): array
    {
        $config = config('trademarks.email_sync', []);
        $inboxClient = $this->clientFactory->make();

        return [
            'cfg' => $config,
            'syncState' => TrademarkEmailSyncState::query()
                ->where('mailbox', 'like', ($config['mailbox'] ?? '') . '%')
                ->first(),
            'isConfigured' => $inboxClient->isConfigured(),
            'configProblems' => $inboxClient->configurationProblems(),
        ];
    }

    public function dismissEmail(int $id, int $userId): void
    {
        TrademarkSyncedEmail::findOrFail($id)->update([
            'processing_status' => 'dismissed',
            'processed_by' => $userId,
            'processed_at' => now(),
            'processing_notes' => 'Dismissed by user.',
        ]);
    }

    /**
     * @return array{success: bool, message: string}
     */
    public function applyEmail(int $id, int $userId): array
    {
        $email = TrademarkSyncedEmail::findOrFail($id);

        return $this->applicator->apply($email, $userId, false);
    }

    public function reprocessEmail(int $id): void
    {
        $email = TrademarkSyncedEmail::findOrFail($id);
        $email->update($this->reprocessingAttributes());
        $this->syncService->processEmail($email->fresh());
    }

    public function reprocessingAttributes(): array
    {
        return [
            'processing_status' => 'pending',
            'error_message' => null,
            'processed_at' => null,
            'processed_by' => null,
            'extracted_matches' => null,
            'filing_no' => null,
            'aiptref' => null,
            'matched_by' => null,
            'trademark_id' => null,
        ];
    }

    /**
     * @return array{rules: LengthAwarePaginator, methodes: Collection, procedures: Collection}
     */
    public function getRulesIndexData(): array
    {
        return [
            'rules' => TrademarkEmailActionRule::query()
                ->orderByDesc('priority')
                ->orderBy('keyword')
                ->paginate(25),
            'methodes' => DB::table('methodes')->orderBy('_methode_name')->get(['id', '_methode_name']),
            'procedures' => DB::table('procedures')
                ->whereNull('deleted_at')
                ->where('methode_id', '!=', 2646)
                ->orderBy('procedure_name')
                ->get(['id', 'procedure_name']),
        ];
    }

    public function createRule(array $validated, int $userId): TrademarkEmailActionRule
    {
        return TrademarkEmailActionRule::create($this->ruleAttributes($validated, $userId));
    }

    public function ruleAttributes(array $validated, int $userId): array
    {
        return [
            'keyword' => $validated['keyword'],
            'match_type' => $validated['match_type'],
            'methode_id' => $validated['methode_id'] ?? null,
            'procedure_id' => $validated['procedure_id'] ?? null,
            'priority' => $validated['priority'] ?? 100,
            'is_active' => true,
            'notes' => $validated['notes'] ?? null,
            'created_by' => $userId,
        ];
    }

    public function deleteRule(int $id): void
    {
        TrademarkEmailActionRule::where('id', $id)->delete();
    }
}
