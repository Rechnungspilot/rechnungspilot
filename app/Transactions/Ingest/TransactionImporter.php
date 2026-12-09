<?php

namespace App\Transactions\Ingest;

use App\Banks\Account;
use App\Transactions\Ingest\Contracts\TransactionSource;
use App\Transactions\Ingest\Enums\Source;
use App\Transactions\Rules\ApplyToImport;
use Illuminate\Support\Facades\DB;

class TransactionImporter
{
    public function __construct(private ApplyToImport $rules)
    {
    }

    public function import(Account $account, Source $source, TransactionSource $driver, ?string $path): array
    {
        $bookings = $driver->read($path);

        [$result, $newTransactions] = DB::transaction(function () use ($account, $source, $bookings) {
            // Serialize imports into this account, including concurrent upload retries.
            Account::whereKey($account->id)->lockForUpdate()->firstOrFail();

            $result = ['created' => 0, 'known' => 0, 'conflicts' => 0];
            $newTransactions = [];
            foreach ($bookings as $booking) {
                $identity = [
                    'source_provider' => $source->value,
                    'external_id' => $booking['external_id'],
                ];
                $transaction = $account->transactions()->firstOrCreate(
                    $identity,
                    $booking + ['company_id' => $account->company_id]
                );

                if ($transaction->wasRecentlyCreated) {
                    $result['created']++;
                    $newTransactions[] = $transaction;
                } elseif ((int) $transaction->amount !== $booking['amount']
                    || $transaction->date->format('Y-m-d') !== $booking['date']
                    || $transaction->type !== $booking['type']
                    || $transaction->currency !== $booking['currency']) {
                    $result['conflicts']++;
                } else {
                    $result['known']++;
                }
            }

            return [$result, $newTransactions];
        });

        $result['rules'] = $this->rules->handle($account->company_id, $newTransactions);

        return $result;
    }
}
