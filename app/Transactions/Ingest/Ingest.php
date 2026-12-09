<?php

namespace App\Transactions\Ingest;

use App\Banks\Account;
use App\Transactions\Ingest\Enums\Source;
use LogicException;

class Ingest
{
    private ?Account $account = null;
    private ?Source $source = null;
    private ?string $path = null;

    public function __construct(
        private IngestManager $manager,
        private TransactionImporter $importer,
    ) {
    }

    public static function make(): self
    {
        return app(self::class);
    }

    public function forAccount(Account $account): self
    {
        $this->account = $account;

        return $this;
    }

    public function source(Source $source, ?string $path = null): self
    {
        $this->source = $source;
        $this->path = $path;

        return $this;
    }

    public function handle(): array
    {
        if ($this->account === null || $this->source === null) {
            throw new LogicException('An account and a source are required to ingest transactions.');
        }

        return $this->importer->import(
            $this->account,
            $this->source,
            $this->manager->driver($this->source),
            $this->path,
        );
    }
}
