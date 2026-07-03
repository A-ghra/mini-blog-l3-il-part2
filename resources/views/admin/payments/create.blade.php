@extends('layouts.dashboard')

@section('title', 'Nouveau paiement')

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Créer un paiement</div>
    <div class="card-body">
        <form action="{{ route('admin.payments.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Utilisateur <span class="text-danger">*</span></label>
                    <select name="user_id" class="form-select @error('user_id') is-invalid @enderror" required>
                        <option value="">Sélectionner…</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" @selected(old('user_id') == $user->id)>{{ $user->name }} ({{ $user->email }})</option>
                        @endforeach
                    </select>
                    @error('user_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Réservation (optionnel)</label>
                    <select name="reservation_id" class="form-select">
                        <option value="">— Aucune —</option>
                        @foreach ($reservations as $res)
                            <option value="{{ $res->id }}" @selected(old('reservation_id') == $res->id)>{{ $res->reference }} — {{ $res->client?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Montant <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount') }}" required>
                    @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        @foreach (['deposit', 'rental', 'refund', 'penalty'] as $type)
                            <option value="{{ $type }}" @selected(old('type') === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Statut <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        @foreach (\App\Enums\PaymentStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(old('status', 'pending') === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Méthode <span class="text-danger">*</span></label>
                    <select name="payment_method" class="form-select" required>
                        @foreach (['labpay', 'mobile_money', 'cash', 'card', 'other'] as $method)
                            <option value="{{ $method }}" @selected(old('payment_method') === $method)>{{ str_replace('_', ' ', ucfirst($method)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Référence LabPay (optionnel)</label>
                    <input type="text" name="labpay_reference" class="form-control" value="{{ old('labpay_reference') }}">
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">Créer le paiement</button>
            </div>
        </form>
    </div>
</div>
@endsection
