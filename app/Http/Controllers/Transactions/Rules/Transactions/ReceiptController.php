<?php

namespace App\Http\Controllers\Transactions\Rules\Transactions;

use App\Http\Controllers\Controller;
use App\Transaction;
use App\Transactions\Rules\Apply;
use App\Transactions\Rules\Enums\Outcome;
use App\Transactions\Rules\Rule;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReceiptController extends Controller
{
    public function store(Request $request, Rule $rule, Transaction $transaction, Apply $apply)
    {
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $rule->company_id === $companyId && (int) $transaction->company_id === $companyId, 404);

        $status = match ($apply->handle($rule, $transaction)) {
            Outcome::Assigned => 'Diese Buchung ist bereits einem Beleg zugeordnet.',
            Outcome::AssignPayment => 'Zahlung dem vorhandenen Beleg zugeordnet.',
            Outcome::CreateExpense => 'Bezahlte Ausgabe angelegt.',
            Outcome::InvalidAmount => throw ValidationException::withMessages([
                'transaction' => 'Der Buchungsbetrag muss größer als null sein.',
            ]),
            Outcome::Ambiguous => throw ValidationException::withMessages([
                'transaction' => 'Es gibt mehrere passende Belege. Die Zahlung wurde nicht zugeordnet.',
            ]),
            Outcome::MissingInvoice => throw ValidationException::withMessages([
                'transaction' => 'Für diese Gutschrift gibt es keine passende offene Rechnung.',
            ]),
        };

        return redirect()->route('transactions.rules.show', $rule)->with('status', $status);
    }
}
