@extends('layouts.layout')

@section('title', $rule->name . ' – Treffer')

@section('buttons')
    <a href="{{ route('transactions.rules.index') }}" class="btn btn-secondary btn-sm mr-1">Buchungsregeln</a>
    <a href="{{ route('transactions.rules.edit', $rule) }}" class="btn btn-primary btn-sm">Regel bearbeiten</a>
@endsection

@section('content')
    @error('transaction')
        <div class="alert alert-warning" role="alert">{{ $message }}</div>
    @enderror

    @if ($rule->is_active)
        <nav class="btn-group btn-group-sm mb-3" aria-label="Treffer filtern">
            @foreach (['open' => 'Offen', 'assigned' => 'Zugeordnet', 'all' => 'Alle'] as $value => $label)
                <a href="{{ route('transactions.rules.show', ['rule' => $rule, 'filter' => $value]) }}"
                    class="btn {{ $filter === $value ? 'btn-secondary' : 'btn-outline-secondary' }}"
                    @if ($filter === $value) aria-current="true" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    @endif

    @if (!$rule->is_active)
        <p>Die Regel ist deaktiviert.</p>
    @elseif ($matches->isEmpty())
        <p>{{ match ($filter) {
            'open' => 'Keine offenen Treffer.',
            'assigned' => 'Keine zugeordneten Treffer.',
            default => 'Keine passenden Buchungen gefunden.',
        } }}</p>
    @else
        <p>{{ $matches->count() }} {{ $matches->count() === 1 ? 'passende Buchung' : 'passende Buchungen' }}. Über die Aktion in der Zeile verarbeitest du genau diese Buchung.</p>

        <div class="table-responsive">
            <table class="table table-striped bg-white">
                <thead>
                    <tr>
                        <th scope="col">Datum</th>
                        <th scope="col">Konto</th>
                        <th scope="col">Verwendungszweck</th>
                        <th scope="col" class="text-right">Betrag</th>
                        <th scope="col">Vorschau</th>
                        <th scope="col" class="text-right">Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($matches as $match)
                        @php($transaction = $match['transaction'])
                        <tr>
                            <td class="align-middle">{{ $transaction->date->format('d.m.Y') }}</td>
                            <td class="align-middle">{{ $transaction->account?->name ?? '–' }}</td>
                            <td class="align-middle">{{ $transaction->reference ?: $transaction->text }}</td>
                            <td class="align-middle text-right text-nowrap">
                                {{ number_format(($transaction->type === 'debit' ? -1 : 1) * $transaction->amount / 100, 2, ',', '.') }}
                                {{ $transaction->currency ?? 'EUR' }}
                            </td>
                            <td class="align-middle">
                                {{ $match['status'] }}
                                @if ($candidate = $match['receipt'])
                                    <a href="{{ $candidate->path }}" class="d-block">{{ $candidate->name ?: 'Beleg öffnen' }}</a>
                                @endif
                            </td>
                            <td class="align-middle text-right">
                                @if ($match['action'])
                                    <form method="POST" action="{{ route('transactions.rules.transactions.receipts.store', [$rule, $transaction]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary btn-sm">{{ $match['action'] }}</button>
                                    </form>
                                @else
                                    @foreach ($transaction->payments->pluck('receipt')->filter()->unique('id') as $receipt)
                                        <a href="{{ $receipt->path }}" class="d-block">{{ $receipt->name ?: 'Beleg öffnen' }}</a>
                                    @endforeach
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <h2 class="h5 mt-4">Erstellte Ausgaben</h2>
    @if ($createdExpenses->isEmpty())
        <p>Diese Regel hat noch keine Ausgaben erstellt.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped bg-white">
                <thead>
                    <tr>
                        <th scope="col">Datum</th>
                        <th scope="col">Ausgabe</th>
                        <th scope="col" class="text-right">Betrag</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($createdExpenses as $expense)
                        <tr>
                            <td>{{ $expense->date->format('d.m.Y') }}</td>
                            <td><a href="{{ $expense->path }}">{{ $expense->name }}</a></td>
                            <td class="text-right">{{ number_format($expense->gross / 100, 2, ',', '.') }} EUR</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
