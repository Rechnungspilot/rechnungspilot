@extends('layouts.layout')

@section('title', 'Buchungsregeln')

@section('buttons')
    <a href="{{ route('transactions.index') }}" class="btn btn-secondary btn-sm mr-2">Buchungen</a>
    <a href="{{ route('transactions.rules.create') }}" class="btn btn-primary btn-sm">Regel anlegen</a>
@endsection

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="status">{{ session('status') }}</div>
    @endif

    @error('rule')
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror

    @if ($rules->isEmpty())
        <p>Es sind noch keine Buchungsregeln angelegt.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped bg-white" style="table-layout: auto">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Gegenpartei-IBAN</th>
                        <th scope="col">Richtung</th>
                        <th scope="col">Lieferant</th>
                        <th scope="col">Artikel</th>
                        <th scope="col">Status</th>
                        <th scope="col">Zuletzt ausgeführt</th>
                        <th scope="col" class="text-right" style="width: 1%">Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rules as $rule)
                        <tr>
                            <th scope="row" class="align-middle">{{ $rule->name }}</th>
                            <td class="align-middle text-nowrap">{{ $rule->counterparty_iban }}</td>
                            <td class="align-middle">{{ $directions[$rule->direction] ?? $rule->direction }}</td>
                            <td class="align-middle">{{ $rule->contact->name }}</td>
                            <td class="align-middle">{{ $rule->item->name }}</td>
                            <td class="align-middle">{{ $rule->is_active ? 'Aktiv' : 'Inaktiv' }}</td>
                            <td class="align-middle">{{ $rule->last_executed_at?->format('d.m.Y H:i') ?? '–' }}</td>
                            <td class="align-middle text-right text-nowrap">
                                <a href="{{ route('transactions.rules.show', $rule) }}" class="btn btn-outline-secondary btn-sm">Treffer anzeigen</a>
                                <a href="{{ route('transactions.rules.edit', $rule) }}" class="btn btn-secondary btn-sm">Bearbeiten</a>
                                <form action="{{ route('transactions.rules.destroy', $rule) }}" method="POST" class="d-inline"
                                    onsubmit="return confirm('Buchungsregel wirklich löschen?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Löschen</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
