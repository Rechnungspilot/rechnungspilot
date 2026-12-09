<?php

namespace App\Http\Integrations\Trading212\History\Transactions\Enums;

enum Type: string
{
    case InterestOnFreeCash = 'INTEREST_ON_FREE_CASH';
    case Deposit = 'DEPOSIT';
    case Withdrawal = 'WITHDRAWAL';
    case Fee = 'FEE';

    public function label(): string
    {
        return match ($this) {
            self::InterestOnFreeCash => 'Guthabenzinsen (brutto)',
            self::Deposit => 'Einzahlung',
            self::Withdrawal => 'Auszahlung',
            self::Fee => 'Gebühr',
        };
    }
}
