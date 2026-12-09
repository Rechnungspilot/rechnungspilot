<?php

namespace App\Transactions\Rules;

use App\Transaction;
use Illuminate\Support\Collection;

class Preview
{
    public function __construct(private Matcher $matcher)
    {
    }

    public function forRule(Rule $rule): Collection
    {
        if (!$rule->is_active) {
            return collect();
        }

        $matches = collect();
        $transactions = Transaction::where('company_id', $rule->company_id)
            ->where('type', $rule->direction)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->cursor();

        foreach ($transactions as $transaction) {
            if ($this->matcher->matches($rule, $transaction)) {
                $matches->push($transaction);
            }
        }

        if ($matches->isEmpty()) {
            return $matches;
        }

        $matches = (new Transaction())->newCollection($matches->all())->load([
            'account',
            'payments.receipt' => fn ($query) => $query->where('company_id', $rule->company_id),
        ]);
        $receipts = $rule->openReceipts()->get();

        return $matches->toBase()->map(function (Transaction $transaction) use ($receipts) {
            $decision = Decision::forBooking($transaction, $receipts, $transaction->payments->isNotEmpty());

            return [
                'transaction' => $transaction,
                'receipt' => $decision->receipt,
                'action' => $decision->button(),
                'status' => $decision->label($transaction->type),
            ];
        });
    }
}
