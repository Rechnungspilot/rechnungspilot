@extends('layouts.layout')

@section('title', $rule->exists ? 'Buchungsregel bearbeiten' : 'Buchungsregel anlegen')

@section('buttons')
    <a href="{{ route('transactions.rules.index') }}" class="btn btn-secondary btn-sm">Buchungsregeln</a>
@endsection

@section('content')
    <form method="POST" class="card"
        action="{{ $rule->exists ? route('transactions.rules.update', $rule) : route('transactions.rules.store') }}">
        @csrf
        @if ($rule->exists)
            @method('PUT')
        @endif

        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="form-group">
                <label for="rule-name">Name</label>
                <input id="rule-name" name="name" class="form-control" value="{{ old('name', $rule->name) }}" maxlength="255" required>
            </div>

            <div class="form-row">
                <div class="form-group col-md-8">
                    <label for="rule-iban">Gegenpartei-IBAN</label>
                    <input id="rule-iban" name="counterparty_iban" class="form-control"
                        value="{{ old('counterparty_iban', $rule->counterparty_iban) }}" required>
                </div>
                <div class="form-group col-md-4">
                    <label for="rule-direction">Richtung</label>
                    <select id="rule-direction" name="direction" class="form-control" required>
                        @foreach ($directions as $value => $label)
                            <option value="{{ $value }}" @selected(old('direction', $rule->direction) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="rule-contact">Lieferant</label>
                    <select id="rule-contact" name="contact_id" class="form-control" required>
                        <option value="">Kontakt auswählen</option>
                        @foreach ($contacts as $contact)
                            <option value="{{ $contact->id }}" @selected((int) old('contact_id', $rule->contact_id) === $contact->id)>{{ $contact->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group col-md-6">
                    <label for="rule-item">Artikel</label>
                    <select id="rule-item" name="item_id" class="form-control" required>
                        <option value="">Artikel auswählen</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}" @selected((int) old('item_id', $rule->item_id) === $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <input type="hidden" name="is_active" value="0">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="rule-active" name="is_active" value="1"
                    @checked(old('is_active', $rule->is_active))>
                <label for="rule-active" class="form-check-label">Regel aktiv</label>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Speichern</button>
        </div>
    </form>
@endsection
