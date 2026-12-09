<?php

namespace App\Transactions\Rules;

use App\Transaction;
use App\Transactions\Rules\Enums\Outcome;
use Illuminate\Validation\ValidationException;
use Throwable;

class ApplyToImport
{
    public function __construct(private Matcher $matcher, private Apply $apply)
    {
    }

    /** @param list<Transaction> $transactions */
    public function handle(int $companyId, array $transactions): array
    {
        $result = ['expenses_created' => 0, 'payments_assigned' => 0, 'open' => 0, 'failed' => 0];
        if ($transactions === []) {
            return $result;
        }

        $rules = Rule::where('company_id', $companyId)
            ->where('is_active', true)
            ->get()
            ->groupBy('direction')
            ->map(fn ($rules) => $rules->keyBy('counterparty_iban'));

        foreach ($transactions as $transaction) {
            $iban = $this->matcher->counterpartyIban($transaction);
            $rule = $rules->get($transaction->type)?->get($iban);
            if ($rule === null) {
                continue;
            }

            try {
                $outcome = $this->apply->handle($rule, $transaction);
            } catch (ValidationException) {
                $result['open']++;
                continue;
            } catch (Throwable $exception) {
                report($exception);
                $result['failed']++;
                continue;
            }

            match ($outcome) {
                Outcome::CreateExpense => $result['expenses_created']++,
                Outcome::AssignPayment => $result['payments_assigned']++,
                Outcome::Assigned => null,
                default => $result['open']++,
            };
        }

        return $result;
    }
}
