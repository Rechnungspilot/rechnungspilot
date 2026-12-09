<?php

namespace App\Console\Commands\Transactions\Trading212;

use App\Banks\Account;
use App\Transactions\Ingest\Enums\Source;
use App\Transactions\Ingest\Ingest;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Validator;
use LogicException;
use RuntimeException;

class IngestCommand extends Command
{
    protected $signature = 'transactions:trading212:ingest {account : ID des Zielkontos}';

    protected $description = 'Importiert die Transaktionshistorie von Trading 212.';

    public function handle(): int
    {
        $id = $this->argument('account');
        $account = Validator::make(['account' => $id], ['account' => 'required|integer|min:1'])->passes()
            ? Account::find($id)
            : null;

        if ($account === null) {
            $this->error('Das angegebene Zielkonto wurde nicht gefunden.');

            return self::FAILURE;
        }

        try {
            $result = Ingest::make()->forAccount($account)->source(Source::Trading212)->handle();
        } catch (ConnectionException) {
            $this->error('Trading 212 konnte nicht erreicht werden.');

            return self::FAILURE;
        } catch (\Illuminate\Database\QueryException $exception) {
            throw $exception;
        } catch (LogicException|RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Trading 212: %d neu, %d bereits bekannt, %d widersprüchlich.',
            $result['created'],
            $result['known'],
            $result['conflicts'],
        ));

        $rules = $result['rules'];
        $this->line(sprintf(
            'Buchungsregeln: %d Ausgaben angelegt, %d Zahlungen zugeordnet, %d offen, %d fehlgeschlagen.',
            $rules['expenses_created'],
            $rules['payments_assigned'],
            $rules['open'],
            $rules['failed'],
        ));

        return $result['conflicts'] > 0 || $rules['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
