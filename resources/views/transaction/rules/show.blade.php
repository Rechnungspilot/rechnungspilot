@extends('layouts.layout')

@section('title', $rule->name . ' – Treffer')

@section('buttons')
    <a href="{{ route('transactions.rules.index') }}" class="btn btn-secondary btn-sm mr-2">Buchungsregeln</a>
    <a href="{{ route('transactions.rules.edit', $rule) }}" class="btn btn-primary btn-sm">Regel bearbeiten</a>
@endsection

@section('content')
    @if (!$rule->is_active)
        <p>Die Regel ist deaktiviert.</p>
    @elseif ($matches->isEmpty())
        <p>Keine passenden Buchungen gefunden.</p>
    @else
        <p>{{ $matches->count() }} {{ $matches->count() === 1 ? 'passende Buchung' : 'passende Buchungen' }}. Diese Vorschau speichert keine Änderungen.</p>

        <div class="table-responsive">
            <table class="table table-striped bg-white">
                <thead>
                    <tr>
                        <th scope="col">Datum</th>
                        <th scope="col">Konto</th>
                        <th scope="col">Verwendungszweck</th>
                        <th scope="col" class="text-right">Betrag</th>
                        <th scope="col">Vorschau</th>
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
                            <td class="align-middle">{{ $match['status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
