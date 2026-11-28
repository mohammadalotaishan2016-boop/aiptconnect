<?php

namespace Modules\Accounting\Services;

use Illuminate\Support\Facades\DB;
use Modules\Accounting\Entities\AssociateBill;
use Modules\Accounting\Entities\AssociateBillLine;
use Modules\Accounting\Entities\AssociatePayment;
use Modules\Accounting\Entities\AssociatePaymentAllocation;
use RuntimeException;

class AssociateApPaymentService
{
    /**
     * @param  array<int, array{associate_bill_line_id: int, amount: float|string}>  $allocations
     */
    public function createPaymentWithAllocations(array $paymentData, array $allocations, ?int $userId = null): AssociatePayment
    {
        $allocations = array_values(array_filter($allocations, fn ($a) => isset($a['associate_bill_line_id'], $a['amount'])
            && (float) $a['amount'] > 0));

        if ($allocations === []) {
            throw new RuntimeException('Add at least one allocation to a bill line.');
        }

        /** @var array<int, float> $merged */
        $merged = [];
        foreach ($allocations as $a) {
            $lid = (int) $a['associate_bill_line_id'];
            $merged[$lid] = ($merged[$lid] ?? 0) + (float) $a['amount'];
        }
        $allocations = collect($merged)->map(fn ($amt, $lid) => [
            'associate_bill_line_id' => (int) $lid,
            'amount' => round($amt, 2),
        ])->values()->all();

        $allocSum = round(array_sum(array_map(fn ($a) => (float) $a['amount'], $allocations)), 2);
        $payAmt = round((float) ($paymentData['amount'] ?? 0), 2);
        if (abs($allocSum - $payAmt) > 0.02) {
            throw new RuntimeException('Payment amount must equal the sum of allocations (payment '.$payAmt.' vs allocations '.$allocSum.').');
        }

        return DB::transaction(function () use ($paymentData, $allocations, $userId) {
            $lineIds = array_unique(array_map(fn ($a) => (int) $a['associate_bill_line_id'], $allocations));
            /** @var array<int, float> $remaining */
            $remaining = [];

            foreach ($lineIds as $lid) {
                $line = AssociateBillLine::lockForUpdate()->findOrFail($lid);
                $bill = $line->associateBill;
                if ($bill->status === AssociateBill::STATUS_CANCELLED) {
                    throw new RuntimeException('Cannot pay lines on a cancelled bill #'.$bill->id);
                }
                if ($bill->status === AssociateBill::STATUS_DRAFT) {
                    throw new RuntimeException('Approve or receive the bill #'.$bill->id.' before paying.');
                }
                $paid = (float) $line->allocations()->sum('amount');
                $remaining[$lid] = round((float) $line->line_total - $paid, 2);
            }

            foreach ($allocations as $a) {
                $lid = (int) $a['associate_bill_line_id'];
                $amt = round((float) $a['amount'], 2);
                if (! isset($remaining[$lid])) {
                    throw new RuntimeException('Invalid bill line id: '.$lid);
                }
                if ($amt > $remaining[$lid] + 0.001) {
                    throw new RuntimeException('Allocation of '.$amt.' exceeds remaining '.$remaining[$lid].' on line '.$lid);
                }
                $remaining[$lid] = round($remaining[$lid] - $amt, 2);
            }

            $payment = AssociatePayment::create(array_merge($paymentData, [
                'created_by' => $userId ?? auth()->id(),
            ]));

            foreach ($allocations as $a) {
                AssociatePaymentAllocation::create([
                    'associate_payment_id' => $payment->id,
                    'associate_bill_line_id' => (int) $a['associate_bill_line_id'],
                    'amount' => round((float) $a['amount'], 2),
                ]);
            }

            $this->syncAffectedBills($allocations);

            return $payment->load('allocations.billLine.associateBill');
        });
    }

    /**
     * @param  array<int, array{associate_bill_line_id: int, amount: mixed}>  $allocations
     */
    private function syncAffectedBills(array $allocations): void
    {
        $billIds = AssociateBillLine::whereIn('id', array_map(fn ($a) => $a['associate_bill_line_id'], $allocations))
            ->pluck('associate_bill_id')
            ->unique()
            ->all();

        foreach ($billIds as $bid) {
            $this->syncBillStatus(AssociateBill::with('lines')->findOrFail($bid));
        }
    }

    public function syncBillStatus(AssociateBill $bill): void
    {
        if (in_array($bill->status, [AssociateBill::STATUS_CANCELLED, AssociateBill::STATUS_DRAFT], true)) {
            return;
        }

        $allPaid = true;
        $anyPaid = false;

        foreach ($bill->lines as $line) {
            $rem = $line->remaining_amount;
            if ($rem > 0.01) {
                $allPaid = false;
            }
            if ($line->paid_amount > 0.01) {
                $anyPaid = true;
            }
        }

        if ($allPaid && $bill->lines->isNotEmpty()) {
            $bill->status = AssociateBill::STATUS_PAID;
        } elseif ($anyPaid) {
            $bill->status = AssociateBill::STATUS_PARTIALLY_PAID;
        }

        $bill->saveQuietly();
    }
}
