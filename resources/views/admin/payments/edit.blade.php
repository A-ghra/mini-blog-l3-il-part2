@extends('layouts.dashboard')

@section('title', 'Modifier paiement')

@section('content')
@php $currency = \App\Models\Setting::get('app_currency', 'USD'); @endphp

<div class="mb-4">
    <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Modifier {{ $payment->reference }}</div>
    <div class="card-body">
        <form action="{{ route('admin.payments.update', $payment) }}" method="POST">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Utilisateur</label>
                    <select name="user_id" class="form-select" required>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(old('user_id', $payment->user_id) == $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Réservation</label>
                    <select name="reservation_id" class="form-select">
                        <option value="">— Aucune —</option>
                        @foreach ($reservations as $res)
                            <option value="{{ $res->id }}" @selected(old('reservation_id', $payment->reservation_id) == $res->id)>{{ $res->reference }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Montant ({{ $currency }})</label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control" value="{{ old('amount', $payment->amount) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Type</label>
                    <select name="type" class="form-select" required>
                        @foreach (['deposit', 'rental', 'refund', 'penalty'] as $type)
                            <option value="{{ $type }}" @selected(old('type', $payment->type) === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Statut</label>
                    <select name="status" class="form-select" required>
                        @foreach (\App\Enums\PaymentStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $payment->status->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Méthode</label>
                    <select name="payment_method" class="form-select" required>
                        @foreach (['labpay', 'mobile_money', 'cash', 'card', 'other'] as $method)
                            <option value="{{ $method }}" @selected(old('payment_method', $payment->payment_method) === $method)>{{ str_replace('_', ' ', ucfirst($method)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Référence LabPay</label>
                    <input type="text" name="labpay_reference" class="form-control" value="{{ old('labpay_reference', $payment->labpay_reference) }}">
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>

        <form action="{{ route('admin.payments.destroy', $payment) }}" method="POST" class="mt-3" onsubmit="return confirm('Supprimer définitivement ce paiement ?')">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">Supprimer</button>
        </form>
    </div>
</div>
@endsection
