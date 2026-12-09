<?php

namespace App\Transactions\Ingest\Drivers;

use App\Transactions\Ingest\Contracts\TransactionSource;
use InvalidArgumentException;
use SplFileObject;

class TradeRepublicCsv implements TransactionSource
{
    public function read(?string $path): iterable
    {
        if ($path === null) {
            throw new InvalidArgumentException('Für den Trade-Republic-Import wird eine CSV-Datei benötigt.');
        }

        $file = new SplFileObject($path);
        $header = $file->fgetcsv(',', '"', '');
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0] ?? '');
        $required = ['transaction_id', 'date', 'amount', 'currency', 'type', 'description', 'name',
            'counterparty_name', 'counterparty_iban', 'payment_reference'];

        if (array_diff($required, $header) || count(array_unique($header)) !== count($header)) {
            throw new InvalidArgumentException('Die Datei hat keinen gültigen Trade-Republic-CSV-Kopf.');
        }

        $line = 1;
        while (!$file->eof()) {
            $values = $file->fgetcsv(',', '"', '');
            $line++;
            if ($values === false || $values === [null]) {
                continue;
            }

            if (count($values) !== count($header)) {
                throw new InvalidArgumentException("CSV-Zeile {$line} hat eine falsche Spaltenanzahl.");
            }

            $row = array_combine($header, $values);
            if (($row['category'] ?? null) === 'DELIVERY' && $row['type'] === 'FREE_RECEIPT'
                && $row['amount'] === '' && $row['currency'] === '') {
                continue;
            }

            $id = trim($row['transaction_id']);
            $date = explode('-', $row['date']);
            if ($id === '' || strlen($id) > 191 || $row['currency'] !== 'EUR'
                || $row['type'] === '' || strlen($row['type']) > 100
                || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $row['date'])
                || !checkdate((int) $date[1], (int) $date[2], (int) $date[0])
                || !preg_match('/^(-?)(\d{1,8})(?:\.(\d{1,2})0*)?$/D', $row['amount'], $amount)) {
                throw new InvalidArgumentException("CSV-Zeile {$line} enthält ungültige Buchungsdaten.");
            }

            $cents = (int) $amount[2] * 100 + (int) str_pad($amount[3] ?? '', 2, '0');
            if ($cents > 4294967295) {
                throw new InvalidArgumentException("Der Betrag in CSV-Zeile {$line} ist zu groß.");
            }

            yield [
                'external_id' => $id,
                'source_type' => $row['type'],
                'currency' => $row['currency'],
                'date' => $row['date'],
                'amount' => $cents,
                'type' => $amount[1] === '-' ? 'debit' : 'credit',
                'reference' => $row['payment_reference'] ?: $row['description'],
                'text' => $row['description'],
                'name' => $row['counterparty_name'] ?: $row['name'],
                'iban' => $row['counterparty_iban'],
            ];
        }
    }
}
