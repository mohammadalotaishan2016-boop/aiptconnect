<?php

namespace Modules\TradeMarks\Services\EmailSync;

use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Entities\TrademarkEmailSyncState;
use Modules\TradeMarks\Entities\TrademarkSyncedEmail;

class TrademarkEmailSyncService
{
    public function __construct(
        protected MailInboxClientFactory $clientFactory,
        protected TrademarkAiptrefExtractor $aiptrefExtractor,
        protected TrademarkEmailContextAnalyzer $contextAnalyzer,
        protected TrademarkEmailApplicator $applicator
    ) {
    }

    /**
     * @return array{synced: int, processed: int, updated: int, errors: array<int, string>}
     */
    public function sync(bool $forceFull = false): array
    {
        if (!config('trademarks.email_sync.enabled', false)) {
            return ['synced' => 0, 'processed' => 0, 'updated' => 0, 'errors' => ['Email sync is disabled. Set TM_EMAIL_SYNC_ENABLED=true in .env']];
        }

        $client = $this->clientFactory->make();
        $configProblems = $client->configurationProblems();
        if (!empty($configProblems)) {
            return ['synced' => 0, 'processed' => 0, 'updated' => 0, 'errors' => $configProblems];
        }

        $mailbox = $client->mailbox();
        $state = TrademarkEmailSyncState::firstOrCreate(['mailbox' => $mailbox . ':' . $client->providerName()]);
        $cursor = $forceFull ? null : $state->delta_link;

        try {
            $result = $client->fetchMessages($cursor);
            $synced = 0;
            $processed = 0;
            $updated = 0;

            foreach ($result['messages'] as $message) {
                if (!$this->shouldImportMessage($message)) {
                    continue;
                }

                $email = $this->storeMessage($message);
                if ($email->wasRecentlyCreated) {
                    $synced++;
                }

                $this->processEmail($email);
                $processed++;

                if ($email->fresh()->processing_status === 'updated') {
                    $updated++;
                }
            }

            $state->update([
                'delta_link' => $result['cursor'] ?? $state->delta_link,
                'last_synced_at' => now(),
                'last_sync_count' => $synced,
                'last_error' => null,
            ]);

            return ['synced' => $synced, 'processed' => $processed, 'updated' => $updated, 'errors' => []];
        } catch (\Throwable $e) {
            Log::error('Trademark email sync failed', [
                'provider' => $client->providerName(),
                'error' => $e->getMessage(),
            ]);
            $state->update(['last_error' => $e->getMessage(), 'last_synced_at' => now()]);

            return ['synced' => 0, 'processed' => 0, 'updated' => 0, 'errors' => [$e->getMessage()]];
        }
    }

    /**
     * @param array<string, mixed> $message
     */
    protected function shouldImportMessage(array $message): bool
    {
        $monitor = strtolower((string) config('trademarks.email_sync.monitor_cc_email', ''));
        $mailbox = strtolower((string) config('trademarks.email_sync.mailbox', ''));

        // Dedicated CC inbox: every message delivered to this mailbox is relevant.
        if ($monitor === '' || ($mailbox !== '' && $monitor === $mailbox)) {
            return true;
        }

        $ccEmails = collect($message['cc_emails'] ?? [])
            ->pluck('email')
            ->map(fn ($e) => strtolower((string) $e))
            ->all();

        $toEmails = collect($message['to_emails'] ?? [])
            ->pluck('email')
            ->map(fn ($e) => strtolower((string) $e))
            ->all();

        return in_array($monitor, $ccEmails, true)
            || in_array($monitor, $toEmails, true)
            || ($mailbox !== '' && (in_array($mailbox, $toEmails, true) || in_array($mailbox, $ccEmails, true)));
    }

    /**
     * @param array<string, mixed> $message
     */
    protected function storeMessage(array $message): TrademarkSyncedEmail
    {
        $receivedAt = null;
        try {
            if (!empty($message['received_at'])) {
                $receivedAt = Carbon::parse($message['received_at']);
            }
        } catch (\Throwable) {
            $receivedAt = now();
        }

        return TrademarkSyncedEmail::updateOrCreate(
            ['graph_message_id' => (string) $message['graph_message_id']],
            [
                'internet_message_id' => $message['internet_message_id'] ?? null,
                'conversation_id' => $message['conversation_id'] ?? null,
                'subject' => $message['subject'] ?? null,
                'body_preview' => $message['body_preview'] ?? null,
                'body_text' => $message['body_text'] ?? null,
                'body_html' => $message['body_html'] ?? null,
                'from_email' => $message['from_email'] ?? null,
                'from_name' => $message['from_name'] ?? null,
                'to_emails' => $message['to_emails'] ?? [],
                'cc_emails' => $message['cc_emails'] ?? [],
                'received_at' => $receivedAt,
            ]
        );
    }

    public function processEmail(TrademarkSyncedEmail $email): void
    {
        if (in_array($email->processing_status, ['updated', 'dismissed'], true)) {
            return;
        }

        $subject = (string) ($email->subject ?? '');
        $body = (string) (($email->body_text ?? '') ?: ($email->body_preview ?? ''));
        $bodyHtml = (string) ($email->body_html ?? '');

        $ref = $this->aiptrefExtractor->extract($subject, $body, $bodyHtml ?: null);
        $analysis = $this->contextAnalyzer->analyze($subject, $body);

        $dbMatches = array_values(array_filter($ref['matches'] ?? [], fn ($m) => !empty($m['trademark_id'])));
        $detectedFilings = array_values(array_filter(array_map(
            fn ($m) => $m['filing_no'] ?? null,
            $ref['matches'] ?? []
        )));

        $email->aiptref = $ref['aiptref'];
        $email->filing_no = !empty($detectedFilings)
            ? implode(', ', array_slice($detectedFilings, 0, 10)) . (count($detectedFilings) > 10 ? '…' : '')
            : $ref['filing_no'];
        $email->matched_by = $ref['matched_by'];
        $email->extracted_matches = $ref['matches'];
        $email->trademark_id = $dbMatches[0]['trademark_id'] ?? $ref['trademark_id'];
        $email->suggested_methode_id = $analysis['methode_id'];
        $email->suggested_procedure_id = $analysis['procedure_id'];
        $email->analysis_summary = $analysis['summary']
            . (count($detectedFilings) > 1 ? '; detected ' . count($detectedFilings) . ' filing numbers in email' : '');

        if (empty($dbMatches)) {
            $email->processing_status = 'failed';
            $detected = array_values(array_filter($detectedFilings));
            if (!empty($detected)) {
                $email->error_message = 'Filing number(s) ' . implode(', ', array_slice($detected, 0, 8))
                    . (count($detected) > 8 ? '…' : '')
                    . ' detected but no matching trademark exists in the system.';
            } elseif ($ref['aiptref']) {
                $email->error_message = 'AIPTref "' . $ref['aiptref'] . '" found but no matching trademark exists.';
            } else {
                $email->error_message = 'No AIPTref or Filing No. detected in email subject, body, or tables.';
            }
            $email->save();
            return;
        }

        if (!$analysis['methode_id'] && !$analysis['procedure_id']) {
            $email->processing_status = 'needs_review';
            $email->error_message = count($dbMatches) . ' trademark(s) matched but no status/procedure could be inferred from email context.';
            $email->save();
            return;
        }

        $email->processing_status = 'matched';
        $email->error_message = null;
        $email->save();

        $autoApply = (bool) config('trademarks.email_sync.auto_apply', true);
        $minConfidence = (string) config('trademarks.email_sync.auto_apply_min_confidence', 'medium');
        $confidenceOk = $this->confidenceMeetsMinimum($analysis['confidence'], $minConfidence);

        if ($autoApply && $confidenceOk) {
            $result = $this->applicator->apply($email->fresh(), null, true);
            if (!$result['success']) {
                $email->update([
                    'processing_status' => 'needs_review',
                    'error_message' => $result['message'],
                ]);
            }
        }
    }

    protected function confidenceMeetsMinimum(string $actual, string $minimum): bool
    {
        $rank = ['low' => 1, 'medium' => 2, 'high' => 3];
        return ($rank[$actual] ?? 0) >= ($rank[$minimum] ?? 2);
    }
}
