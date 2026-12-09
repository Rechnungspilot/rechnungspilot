<?php

namespace App\Transactions\Rules;

use App\Receipts\Expense;
use App\Receipts\Statuses\Payment;
use App\Transaction;
use App\Transactions\Enums\Classification;
use App\Transactions\Rules\Enums\Outcome;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Apply
{
    public function __construct(private Matcher $matcher)
    {
    }

    public function handle(Rule $rule, Transaction $transaction): string
    {
        return DB::transaction(function () use ($rule, $transaction) {
            $rule = Rule::whereKey($rule->id)->lockForUpdate()->firstOrFail();
            $transaction = Transaction::whereKey($transaction->id)
                ->where('company_id', $rule->company_id)
                ->lockForUpdate()->firstOrFail();

            if (!$this->matcher->matches($rule, $transaction)) {
                throw ValidationException::withMessages([
                    'transaction' => 'Diese Buchung passt nicht zu einer aktiven Buchungsregel.',
                ]);
            }

            $assigned = $transaction->payments()->exists();
            $receipts = $assigned ? collect() : $this->lockOpenReceipts($rule, $transaction);
            $decision = Decision::forBooking($transaction, $receipts, $assigned);

            if ($decision->outcome === Outcome::Assigned) {
                return 'Diese Buchung ist bereits einem Beleg zugeordnet.';
            }

            $amount = $transaction->amount / 100;
            $receipt = match ($decision->outcome) {
                Outcome::AssignPayment => $decision->receipt,
                Outcome::CreateExpense => $this->createExpense($rule, $transaction, $amount),
                default => throw ValidationException::withMessages([
                    'transaction' => $decision->label($transaction->type).'.',
                ]),
            };

            (new Payment())->associate($receipt, [
                'transaction_id' => $transaction->id,
                'account_id' => $transaction->account_id,
                'date' => $transaction->date,
                'amount' => $amount,
                'completed' => true,
            ]);

            $transaction->classification = Classification::Business;
            $transaction->save();
            $rule->last_executed_at = now();
            $rule->save();

            return $decision->outcome === Outcome::CreateExpense
                ? 'Bezahlte Ausgabe angelegt.'
                : 'Zahlung dem vorhandenen Beleg zugeordnet.';
        });
    }

    private function lockOpenReceipts(Rule $rule, Transaction $transaction): Collection
    {
        $query = $rule->openReceipts();
        if ($transaction->type === 'debit') {
            $query->where('outstanding', $transaction->amount)->limit(2);
        }

        return $query->orderBy('id')->lockForUpdate()->get();
    }

    private function createExpense(Rule $rule, Transaction $transaction, float $amount): Expense
    {
        $contact = $rule->contact()->where('company_id', $rule->company_id)->firstOrFail();
        $item = $rule->item()->where('company_id', $rule->company_id)->firstOrFail();

        $expense = new Expense([
            'company_id' => $rule->company_id,
            'contact_id' => $contact->id,
            'address' => $contact->billing_address,
            'name' => $rule->name,
            'date' => $transaction->date,
            'date_due' => $transaction->date,
        ]);
        $expense->created_by_transaction_rule_id = $rule->id;
        $expense->save();
        $expense->addItem($item, ['quantity' => 1, 'unit_price' => $amount, 'tax' => 0]);
        $expense->load('items');
        $expense->cache();

        return $expense;
    }
}
