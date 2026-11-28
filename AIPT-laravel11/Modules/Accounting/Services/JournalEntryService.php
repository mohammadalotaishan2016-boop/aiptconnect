<?php

namespace Modules\Accounting\Services;

use Illuminate\Support\Facades\DB;
use Modules\Accounting\Entities\JournalEntry;
use Modules\Accounting\Entities\JournalLine;
use RuntimeException;

class JournalEntryService
{
    /**
     * @param  array<int, array{gl_account_id: int, memo?: string, debit: float|string, credit: float|string}>  $lines
     */
    public function createAndPost(array $data, array $lines, ?int $userId = null): JournalEntry
    {
        $sumDebit = 0.0;
        $sumCredit = 0.0;
        foreach ($lines as $ln) {
            $d = round((float) ($ln['debit'] ?? 0), 2);
            $c = round((float) ($ln['credit'] ?? 0), 2);
            if ($d > 0 && $c > 0) {
                throw new RuntimeException('Each line must be either debit or credit, not both.');
            }
            $sumDebit += $d;
            $sumCredit += $c;
        }

        if (round($sumDebit, 2) !== round($sumCredit, 2)) {
            throw new RuntimeException('Journal is not balanced: debits '.$sumDebit.' vs credits '.$sumCredit);
        }

        if (count($lines) < 2) {
            throw new RuntimeException('At least two lines are required.');
        }

        return DB::transaction(function () use ($data, $lines, $userId) {
            $entry = JournalEntry::create([
                'fiscal_period_id' => $data['fiscal_period_id'] ?? null,
                'entry_date' => $data['entry_date'],
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'] ?? null,
                'status' => JournalEntry::STATUS_POSTED,
                'source_type' => $data['source_type'] ?? 'manual',
                'source_id' => $data['source_id'] ?? null,
                'issuer_branch_id' => $data['issuer_branch_id'] ?? null,
                'created_by' => $userId ?? auth()->id(),
            ]);

            foreach ($lines as $ln) {
                JournalLine::create([
                    'journal_entry_id' => $entry->id,
                    'gl_account_id' => $ln['gl_account_id'],
                    'memo' => $ln['memo'] ?? null,
                    'debit' => round((float) ($ln['debit'] ?? 0), 2),
                    'credit' => round((float) ($ln['credit'] ?? 0), 2),
                ]);
            }

            return $entry->load('lines.glAccount');
        });
    }
}
