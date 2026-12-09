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

    @if ($rules->isEmpty())
        <p>Es sind noch keine Buchungsregeln angelegt.</p>
    @else
        <div class="table-responsive">
            <table class="table table-striped bg-white">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Gegenpartei-IBAN</th>
                        <th scope="col">Richtung</th>
                        <th scope="col">Lieferant</th>
                        <th scope="col">Artikel</th>
                        <th scope="col">Status</th>
                        <th scope="col">Zuletzt ausgeführt</th>
                        <th scope="col" class="text-right">Aktion</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rules as $rule)
                        <tr>
                            <th scope="row">{{ $rule->name }}</th>
                            <td>{{ $rule->counterparty_iban }}</td>
                            <td>{{ $directions[$rule->direction] ?? $rule->direction }}</td>
                            <td>{{ $rule->contact->name }}</td>
                            <td>{{ $rule->item->name }}</td>
                            <td>{{ $rule->is_active ? 'Aktiv' : 'Inaktiv' }}</td>
                            <td>{{ $rule->last_executed_at?->format('d.m.Y H:i') ?? '–' }}</td>
                            <td class="text-right text-nowrap">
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
