<?php

namespace App\Http\Controllers\Transactions\Rules\Transactions;

use App\Http\Controllers\Controller;
use App\Transaction;
use App\Transactions\Rules\Apply;
use App\Transactions\Rules\Rule;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function store(Request $request, Rule $rule, Transaction $transaction, Apply $apply)
    {
        $companyId = (int) $request->user()->company_id;
        abort_unless((int) $rule->company_id === $companyId && (int) $transaction->company_id === $companyId, 404);

        return redirect()->route('transactions.rules.show', $rule)
            ->with('status', $apply->handle($rule, $transaction));
    }
}
