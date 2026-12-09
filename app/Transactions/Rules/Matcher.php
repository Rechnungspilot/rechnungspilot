<?php

namespace App\Transactions\Rules;

use App\Transaction;
use App\Transactions\Ingest\Enums\Source;

class Matcher
{
    private const IBAN_PATTERN = '/\b[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}\b/';

    public function matches(Rule $rule, Transaction $transaction): bool
    {
        return $rule->is_active
            && (int) $rule->company_id === (int) $transaction->company_id
            && $rule->direction === $transaction->type
            && $rule->counterparty_iban === $this->counterpartyIban($transaction);
    }

    private function counterpartyIban(Transaction $transaction): ?string
    {
        if ($transaction->source_provider === Source::TradeRepublic->value
            && $transaction->source_type === 'TRANSFER_DIRECT_DEBIT_INBOUND') {
            foreach ([$transaction->text, $transaction->reference] as $description) {
                if (preg_match('/^SEPA DIRECT DEBIT TRANSFER TO .+? \(([A-Z]{2}[0-9]{2}[A-Z0-9]{11,30})\)/i', trim((string) $description), $match)) {
                    return strtoupper($match[1]);
                }
            }
        }

        $iban = strtoupper(preg_replace('/\s+/u', '', (string) $transaction->iban) ?? '');
        if ($iban !== '') {
            return $iban;
        }

        preg_match_all(self::IBAN_PATTERN, strtoupper($transaction->text.' '.$transaction->reference), $matches);
        $ibans = array_values(array_unique($matches[0]));

        return count($ibans) === 1 ? $ibans[0] : null;
    }
}
