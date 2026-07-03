@extends('layouts.dashboard')

@section('title', 'Paiement '.$payment->reference)

@section('content')
@php $currency = \App\Models\Setting::get('app_currency', 'USD'); @endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-secondary mb-2"><i class="bi bi-arrow-left"></i> Retour</a>
        <h1 class="h3 mb-0">Paiement {{ $payment->reference }}</h1>
    </div>
    <div class="d-flex gap-2">
        @can('update', $payment)
            <a href="{{ route('admin.payments.edit', $payment) }}" class="btn btn-outline-primary">Modifier</a>
        @endcan
        @if ($payment->receipt_path)
            <a href="{{ route('pdf.receipt', $payment) }}" class="btn btn-outline-primary"><i class="bi bi-file-pdf me-1"></i>Reçu PDF</a>
        @endif
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Informations</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><div class="text-muted small">Utilisateur</div><div class="fw-semibold">{{ $payment->user?->name }}</div></div>
                    <div class="col-md-6"><div class="text-muted small">Email</div><div>{{ $payment->user?->email }}</div></div>
                    <div class="col-md-6"><div class="text-muted small">Montant</div><div class="h5 text-primary mb-0">{{ number_format($payment->amount, 2, ',', ' ') }} {{ $currency }}</div></div>
                    <div class="col-md-6"><div class="text-muted small">Type</div><div>{{ ucfirst($payment->type) }}</div></div>
                    <div class="col-md-6"><div class="text-muted small">Statut</div><div>{{ $payment->status->label() }}</div></div>
                    <div class="col-md-6"><div class="text-muted small">Méthode</div><div>{{ $payment->payment_method ?? '—' }}</div></div>
                    <div class="col-md-6"><div class="text-muted small">LabPay ref.</div><div><code>{{ $payment->labpay_reference ?? '—' }}</code></div></div>
                    <div class="col-md-6"><div class="text-muted small">Payé le</div><div>{{ $payment->paid_at?->format('d/m/Y H:i') ?? '—' }}</div></div>
                    @if ($payment->reservation)
                        <div class="col-md-6"><div class="text-muted small">Réservation</div><div>{{ $payment->reservation->reference }}</div></div>
                        <div class="col-md-6"><div class="text-muted small">Véhicule</div><div>{{ $payment->reservation->vehicle?->title ?? '—' }}</div></div>
                    @endif
                </div>
            </div>
        </div>

        @if ($payment->transactions->isNotEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Transactions liées</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Réf.</th><th>Montant</th><th>Statut</th><th>Date</th></tr></thead>
                    <tbody>
                        @foreach ($payment->transactions as $txn)
                        <tr>
                            <td>{{ $txn->reference }}</td>
                            <td>{{ number_format($txn->amount, 2) }} {{ $currency }}</td>
                            <td><span class="badge bg-{{ $txn->status->badgeClass() }}">{{ $txn->status->label() }}</span></td>
                            <td>{{ $txn->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Modifier le statut</div>
            <div class="card-body">
                <form action="{{ route('admin.payments.status', $payment) }}" method="POST">
                    @csrf @method('PATCH')
                    <div class="mb-3">
                        <label class="form-label">Nouveau statut</label>
                        <select name="status" class="form-select" required>
                            @foreach (\App\Enums\PaymentStatus::cases() as $status)
                                <option value="{{ $status->value }}" @selected($payment->status === $status)>{{ $status->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" onclick="return confirm('Confirmer le changement de statut ?')">Enregistrer</button>
                </form>
            </div>
        </div>

        @if (! in_array($payment->status->value, ['completed', 'refunded']))
        <div class="card border-0 shadow-sm border-danger">
            <div class="card-header bg-white fw-semibold text-danger">Annuler le paiement</div>
            <div class="card-body">
                <form action="{{ route('admin.payments.cancel', $payment) }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Motif (optionnel)</label>
                        <textarea name="reason" class="form-control" rows="2"></textarea>
                    </div>
                    <button type="submit" class="btn btn-outline-danger w-100" onclick="return confirm('Annuler ce paiement ?')">Annuler le paiement</button>
                </form>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
