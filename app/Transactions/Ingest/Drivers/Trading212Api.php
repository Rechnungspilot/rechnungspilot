<?php

namespace App\Transactions\Ingest\Drivers;

use App\Http\Integrations\Trading212\History\Transactions\Enums\Type;
use App\Http\Integrations\Trading212\History\Transactions\IndexRequest;
use App\Transactions\Ingest\Contracts\TransactionSource;
use DateTimeImmutable;
use RuntimeException;

class Trading212Api implements TransactionSource
{
    public function read(?string $path): array
    {
        $request = IndexRequest::make();
        $query = ['limit' => 50];
        $visited = [];
        $bookings = [];

        do {
            $response = $request->send(['query' => $query]);
            if (!$response->successful()) {
                throw new RuntimeException("Trading 212 antwortete mit HTTP {$response->status()}.");
            }

            $page = $response->json();
            if (!is_array($page) || !is_array($page['items'] ?? null) || !array_is_list($page['items'])
                || !array_key_exists('nextPagePath', $page)) {
                throw new RuntimeException('Trading 212 lieferte eine ungültige Transaktionsseite.');
            }

            foreach ($page['items'] as $item) {
                if (!is_array($item)) {
                    throw new RuntimeException('Trading 212 lieferte eine ungültige Transaktion.');
                }
                $bookings[] = $this->normalize($item);
            }

            $next = $page['nextPagePath'];
            if ($next === null) {
                return $bookings;
            }

            // Preserve the provider's raw query. Rebuilding the cursor can cause HTTP 400.
            $query = is_string($next) ? parse_url($next, PHP_URL_QUERY) : null;
            if (!is_string($query) || $query === '' || isset($visited[$query])
                || parse_url($next, PHP_URL_PATH) !== '/api/v0/equity/history/transactions') {
                throw new RuntimeException('Trading 212 lieferte eine ungültige Folgeseite.');
            }

            $visited[$query] = true;
        } while (true);
    }

    private function normalize(array $item): array
    {
        $reference = $item['reference'] ?? null;
        $type = $item['type'] ?? null;
        $dateTime = $item['dateTime'] ?? null;
        $amount = $item['amount'] ?? null;

        if (!is_string($reference) || trim($reference) === '' || strlen($reference) > 191
            || !is_string($type) || trim($type) === '' || strlen($type) > 100
            || !is_string($dateTime) || !preg_match('/^\d{4}-\d{2}-\d{2}T/', $dateTime)
            || !(is_int($amount) || is_float($amount)) || !is_finite($amount)) {
            throw new RuntimeException('Eine Trading-212-Buchung enthält ungültige Buchungsdaten.');
        }

        if (($item['currency'] ?? null) !== 'EUR') {
            throw new RuntimeException('Der Trading-212-Import unterstützt nur EUR-Buchungen.');
        }

        $date = date_parse($dateTime);
        $scaled = abs($amount) * 100;
        $cents = round($scaled);
        if ($date['error_count'] || $date['warning_count']
            || $cents > 4294967295 || abs($scaled - $cents) > 0.000001) {
            throw new RuntimeException('Das Datum oder der Betrag einer Trading-212-Buchung ist ungültig.');
        }

        return [
            'external_id' => $reference,
            'source_type' => $type,
            'currency' => 'EUR',
            'date' => (new DateTimeImmutable($dateTime))->format('Y-m-d'),
            'amount' => (int) $cents,
            'type' => $amount < 0 ? 'debit' : 'credit',
            'reference' => Type::tryFrom($type)?->label() ?? $type,
            'text' => $type,
            'name' => 'Trading 212',
        ];
    }
}
