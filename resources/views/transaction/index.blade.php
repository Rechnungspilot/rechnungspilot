@extends('layouts.layout')

@section('title', 'Buchungen')

@section('content')

    <a href="{{ url('/kategorien/buchungen') }}" class="btn btn-secondary btn-sm">Kategorien</a>
    <a href="{{ route('banks.accounts.index') }}" class="btn btn-secondary btn-sm">Konten</a>
    <a href="{{ route('transactions.rules.index') }}" class="btn btn-secondary btn-sm">Buchungsregeln</a>
    <br /><br />
    <transaction-table
        :accounts="{{ json_encode($accounts) }}"
        :tags="{{ json_encode($tags) }}"
        :import-sources='@json(\App\Http\Controllers\Transactions\ImportController::options())'
        import-url="{{ route('transactions.import') }}"
    ></transaction-table>

@endsection
