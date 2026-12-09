<?php

namespace App\Http\Controllers\Transactions;

use App\Banks\Account;
use App\Http\Controllers\Controller;
use App\Transactions\Ingest\Enums\Source;
use App\Transactions\Ingest\Ingest;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ImportController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'account_id' => 'required|integer',
            'provider' => ['required', Rule::enum(Source::class)],
            'statement' => 'required|file|max:10240|extensions:csv',
        ]);

        $account = Account::where('company_id', $request->user()->company_id)->findOrFail($data['account_id']);

        try {
            $result = Ingest::make()
                ->forAccount($account)
                ->source(Source::from($data['provider']), $data['statement']->getPathname())
                ->handle();
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['statement' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json($result);
        }

        return redirect()->route('transactions.index', ['account_id' => $account->id])
            ->with('transaction_import_result', $result);
    }

    public static function options(): array
    {
        $options = [];
        foreach (Source::cases() as $source) {
            $options[$source->value] = $source->label();
        }

        return $options;
    }
}
