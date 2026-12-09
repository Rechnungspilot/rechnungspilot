<?php

namespace App\Transactions\Rules;

use App\Receipts\Expense;
use App\Receipts\Statuses\Payment;
use App\Transaction;
use App\Transactions\Enums\Classification;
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

            if (!$this->matcher->matches($rule, $transaction) || $transaction->type !== 'debit' || $transaction->amount <= 0) {
                throw ValidationException::withMessages([
                    'transaction' => 'Diese Buchung passt nicht zu einer aktiven Ausgabenregel.',
                ]);
            }

            if ($transaction->payments()->exists()) {
                return 'Diese Buchung ist bereits einem Beleg zugeordnet.';
            }

            $expenses = $rule->openExpenses()->where('outstanding', $transaction->amount)
                ->orderBy('id')->limit(2)->lockForUpdate()->get();
            if ($expenses->count() > 1) {
                throw ValidationException::withMessages([
                    'transaction' => 'Es gibt mehrere passende Ausgaben. Die Zahlung wurde nicht zugeordnet.',
                ]);
            }

            $amount = $transaction->amount / 100;
            $created = $expenses->isEmpty();
            $expense = $expenses->first() ?? $this->createExpense($rule, $transaction, $amount);

            (new Payment())->associate($expense, [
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

            return $created ? 'Bezahlte Ausgabe angelegt.' : 'Zahlung der vorhandenen Ausgabe zugeordnet.';
        });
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
