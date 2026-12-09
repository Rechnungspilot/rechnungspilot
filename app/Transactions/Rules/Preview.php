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
        $expenses = $rule->direction === 'debit'
            ? $rule->openExpenses()->get()->groupBy('outstanding')
            : collect();

        return $matches->toBase()->map(function (Transaction $transaction) use ($expenses) {
            $candidates = $expenses->get($transaction->amount, collect());

            return [
                'transaction' => $transaction,
                'action' => $transaction->type === 'debit' && $transaction->amount > 0
                    && $transaction->payments->isEmpty() && $candidates->count() <= 1
                        ? ($candidates->isEmpty() ? 'Ausgabe anlegen' : 'Zahlung zuordnen')
                        : null,
                'status' => match (true) {
                    $transaction->payments->isNotEmpty() => 'Bereits zugeordnet',
                    $transaction->type !== 'debit' => 'Keine Ausgabenaktion für Gutschrift',
                    $transaction->amount <= 0 => 'Kein positiver Abbuchungsbetrag',
                    $candidates->count() > 1 => 'Mehrere passende Ausgaben',
                    $candidates->count() === 1 => 'Vorhandene Ausgabe zuordnen',
                    default => 'Neue Ausgabe anlegen',
                },
            ];
        });
    }
}
