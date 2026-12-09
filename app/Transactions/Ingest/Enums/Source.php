<?php

namespace App\Transactions\Ingest\Enums;

enum Source: string
{
    case TradeRepublic = 'trade_republic';

    public function label(): string
    {
        return match ($this) {
            self::TradeRepublic => 'Trade Republic (CSV)',
        };
    }
}
