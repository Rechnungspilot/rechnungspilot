<?php

namespace App\Transactions\Rules;

use App\Receipts\Receipt;
use App\Transaction;
use App\Transactions\Rules\Enums\Outcome;
use Illuminate\Support\Collection;

final readonly class Decision
{
    private function __construct(public Outcome $outcome, public ?Receipt $receipt = null)
    {
    }

    /** @param Collection<int, Receipt> $openReceipts */
    public static function forBooking(Transaction $transaction, Collection $openReceipts, bool $assigned): self
    {
        if ($assigned) {
            return new self(Outcome::Assigned);
        }

        if ($transaction->amount <= 0) {
            return new self(Outcome::InvalidAmount);
        }

        $candidates = self::matchingReceipts($transaction, $openReceipts);

        return match ($candidates->count()) {
            0 => new self($transaction->type === 'credit' ? Outcome::MissingInvoice : Outcome::CreateExpense),
            1 => new self(Outcome::AssignPayment, $candidates->first()),
            default => new self(Outcome::Ambiguous),
        };
    }

    public function label(string $direction): string
    {
        return match ($this->outcome) {
            Outcome::Assigned => 'Bereits zugeordnet',
            Outcome::InvalidAmount => 'Kein positiver Buchungsbetrag',
            Outcome::Ambiguous => $direction === 'credit' ? 'Mehrere passende Rechnungen' : 'Mehrere passende Ausgaben',
            Outcome::AssignPayment => $direction === 'credit' ? 'Vorhandene Rechnung zuordnen' : 'Vorhandene Ausgabe zuordnen',
            Outcome::CreateExpense => 'Neue Ausgabe anlegen',
            Outcome::MissingInvoice => 'Keine passende offene Rechnung',
        };
    }

    public function button(): ?string
    {
        return match ($this->outcome) {
            Outcome::AssignPayment => 'Zahlung zuordnen',
            Outcome::CreateExpense => 'Ausgabe anlegen',
            default => null,
        };
    }

    /** @param Collection<int, Receipt> $receipts */
    private static function matchingReceipts(Transaction $transaction, Collection $receipts): Collection
    {
        if ($transaction->type === 'credit') {
            $receipts = $receipts->filter(fn (Receipt $receipt) => $receipt->date <= $transaction->date);
            $description = $transaction->reference.' '.$transaction->text;
            $referenced = $receipts->filter(fn (Receipt $receipt) => self::isReferenced($receipt, $description));

            if ($referenced->count() > 1) {
                return $referenced;
            }

            if ($referenced->isNotEmpty()) {
                $receipts = $referenced;
            }
        }

        return $receipts->filter(fn (Receipt $receipt) => (int) $receipt->outstanding === (int) $transaction->amount);
    }

    private static function isReferenced(Receipt $receipt, string $description): bool
    {
        $number = trim((string) $receipt->name);

        return $number !== ''
            && preg_match('/(?<![[:alnum:]])'.preg_quote($number, '/').'(?![[:alnum:]])/i', $description) === 1;
    }
}
