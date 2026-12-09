<?php

namespace App\Transactions\Ingest\Enums;

enum Source: string
{
    case TradeRepublic = 'trade_republic';
    case Trading212 = 'trading212';

    public function label(): string
    {
        return match ($this) {
            self::TradeRepublic => 'Trade Republic (CSV)',
            self::Trading212 => 'Trading 212',
        };
    }
}
