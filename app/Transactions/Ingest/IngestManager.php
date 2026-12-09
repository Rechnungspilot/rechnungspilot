<?php

namespace App\Transactions\Ingest;

use App\Transactions\Ingest\Contracts\TransactionSource;
use App\Transactions\Ingest\Drivers\TradeRepublicCsv;
use Illuminate\Support\Manager;

class IngestManager extends Manager
{
    public function getDefaultDriver(): ?string
    {
        return null;
    }

    protected function createTradeRepublicDriver(): TransactionSource
    {
        return $this->container->make(TradeRepublicCsv::class);
    }
}
