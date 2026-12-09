<?php

namespace App\Transactions\Ingest\Contracts;

interface TransactionSource
{
    /**
     * Yield normalized transaction attributes, including the external ID,
     * currency, unsigned amount in cents and credit/debit direction.
     */
    public function read(?string $path): iterable;
}
