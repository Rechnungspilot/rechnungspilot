<?php

namespace App\Http\Integrations\Trading212\History\Transactions;

use App\Http\Integrations\Trading212\Request;

class IndexRequest extends Request
{
    protected string $method = 'GET';

    protected function resolveEndpoint(): string
    {
        return 'history/transactions';
    }
}
