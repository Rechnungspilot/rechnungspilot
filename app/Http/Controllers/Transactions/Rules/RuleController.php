<?php

namespace App\Http\Controllers\Transactions\Rules;

use App\Contacts\Contact;
use App\Http\Controllers\Controller;
use App\Item;
use App\Transactions\Rules\Preview;
use App\Transactions\Rules\Rule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule as ValidationRule;
use Illuminate\Validation\ValidationException;

class RuleController extends Controller
{
    public function index(Request $request)
    {
        $rules = Rule::where('company_id', $request->user()->company_id)
            ->with(['contact', 'item'])
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return view('transaction.rules.index', ['rules' => $rules, 'directions' => Rule::DIRECTIONS]);
    }

    public function create(Request $request)
    {
        return $this->form($request, new Rule(['direction' => 'debit', 'is_active' => true]));
    }

    public function store(Request $request)
    {
        $rule = new Rule();
        $rule->company_id = $request->user()->company_id;
        $this->save($request, $rule);

        return redirect()->route('transactions.rules.index')->with('status', 'Buchungsregel angelegt.');
    }

    public function show(Request $request, Rule $rule, Preview $preview)
    {
        abort_unless((int) $rule->company_id === (int) $request->user()->company_id, 404);

        $filter = $request->query('filter');
        if (!in_array($filter, ['open', 'assigned', 'all'], true)) {
            $filter = 'open';
        }

        $matches = $preview->forRule($rule);
        $receipts = $matches
            ->flatMap(fn ($match) => $match['transaction']->payments->pluck('receipt'))
            ->filter()
            ->merge($rule->createdExpenses()->get())
            ->unique('id')
            ->sortByDesc(fn ($receipt) => [$receipt->date->toDateString(), $receipt->id]);

        $matches = match ($filter) {
            'open' => $matches->filter(fn ($match) => $match['transaction']->payments->isEmpty()),
            'assigned' => $matches->filter(fn ($match) => $match['transaction']->payments->isNotEmpty()),
            default => $matches,
        };

        return view('transaction.rules.show', [
            'rule' => $rule,
            'matches' => $matches,
            'filter' => $filter,
            'receipts' => $receipts,
        ]);
    }

    public function edit(Request $request, Rule $rule)
    {
        abort_unless((int) $rule->company_id === (int) $request->user()->company_id, 404);

        return $this->form($request, $rule);
    }

    public function update(Request $request, Rule $rule)
    {
        abort_unless((int) $rule->company_id === (int) $request->user()->company_id, 404);
        $this->save($request, $rule);

        return redirect()->route('transactions.rules.index')->with('status', 'Buchungsregel gespeichert.');
    }

    public function destroy(Request $request, Rule $rule)
    {
        abort_unless((int) $rule->company_id === (int) $request->user()->company_id, 404);
        if ($rule->createdExpenses()->exists()) {
            return back()->withErrors(['rule' => 'Diese Regel hat bereits Ausgaben erstellt. Sie kann deaktiviert werden.']);
        }

        $rule->delete();

        return redirect()->route('transactions.rules.index')->with('status', 'Buchungsregel gelöscht.');
    }

    private function form(Request $request, Rule $rule)
    {
        $companyId = $request->user()->company_id;

        return view('transaction.rules.form', [
            'rule' => $rule,
            'directions' => Rule::DIRECTIONS,
            'contacts' => Contact::where('company_id', $companyId)->orderBy('company')->orderBy('lastname')->get(),
            'items' => Item::where('company_id', $companyId)->orderBy('name')->get(),
        ]);
    }

    private function save(Request $request, Rule $rule): void
    {
        $companyId = $rule->company_id;
        $iban = $request->input('counterparty_iban');

        if (is_string($iban)) {
            $request->merge(['counterparty_iban' => strtoupper(preg_replace('/\s+/u', '', $iban) ?? $iban)]);
        }

        $direction = $request->input('direction');
        $unique = ValidationRule::unique('transaction_rules', 'counterparty_iban')
            ->where('company_id', $companyId)
            ->where('direction', is_string($direction) ? $direction : '');
        if ($rule->exists) {
            $unique->ignore($rule);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'counterparty_iban' => ['required', 'string', 'regex:/^[A-Z]{2}[0-9]{2}[A-Z0-9]{11,30}$/D', $unique],
            'direction' => ['required', ValidationRule::in(array_keys(Rule::DIRECTIONS))],
            'contact_id' => ['required', 'integer', ValidationRule::exists('contacts', 'id')->where('company_id', $companyId)],
            'item_id' => ['required', 'integer', ValidationRule::exists('items', 'id')->where('company_id', $companyId)],
            'is_active' => ['required', 'boolean'],
        ], [
            'counterparty_iban.regex' => 'Bitte gib eine IBAN mit Ländercode und Prüfziffern ein.',
            'counterparty_iban.unique' => 'Für diese IBAN und Richtung gibt es bereits eine Buchungsregel.',
        ]);

        try {
            $rule->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'counterparty_iban' => 'Für diese IBAN und Richtung gibt es bereits eine Buchungsregel.',
            ]);
        }
    }
}
