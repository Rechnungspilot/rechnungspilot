<?php

namespace App\Http\Integrations\Trading212;

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use LogicException;

abstract class Request
{
    protected string $method;

    public static function make(): static
    {
        return new static;
    }

    abstract protected function resolveEndpoint(): string;

    public function send(array $options = []): Response
    {
        $key = config('services.trading212.key');
        $secret = config('services.trading212.secret');

        if (blank($key) || blank($secret)) {
            throw new LogicException('Trading 212 API credentials are missing.');
        }

        return Http::baseUrl('https://live.trading212.com/api/v0/equity/')
            ->acceptJson()
            ->withBasicAuth($key, $secret)
            ->withoutRedirecting()
            ->timeout(15)
            ->retry(
                2,
                function (int $attempt, RequestException $exception): int {
                    $seconds = $exception->response->header('Retry-After');

                    return ctype_digit((string) $seconds) ? min(65, (int) $seconds) * 1000 : 60000;
                },
                fn ($exception) => $exception instanceof RequestException && $exception->response->status() === 429,
                throw: false,
            )
            ->send($this->method, $this->resolveEndpoint(), $options);
    }
}
