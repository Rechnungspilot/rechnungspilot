<?php

namespace App\Transactions\Rules;

use App\Receipts\Expense;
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

        $matches = (new Transaction())->newCollection($matches->all())->load(['account', 'payments']);
        $expenses = $rule->direction === 'debit'
            ? Expense::where('company_id', $rule->company_id)
                ->where('contact_id', $rule->contact_id)
                ->where('outstanding', '>', 0)
                ->whereHas('items', fn ($query) => $query->where('item_id', $rule->item_id))
                ->get()
                ->groupBy('outstanding')
            : collect();

        return $matches->toBase()->map(function (Transaction $transaction) use ($expenses) {
            $candidates = $expenses->get($transaction->amount, collect());

            return [
                'transaction' => $transaction,
                'status' => match (true) {
                    $transaction->payments->isNotEmpty() => 'Bereits zugeordnet',
                    $transaction->type !== 'debit' => 'Keine Ausgabenaktion für Gutschrift',
                    $candidates->count() > 1 => 'Mehrere passende Ausgaben',
                    $candidates->count() === 1 => 'Vorhandene Ausgabe zuordnen',
                    default => 'Neue Ausgabe anlegen',
                },
            ];
        });
    }
}
