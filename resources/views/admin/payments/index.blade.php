@extends('layouts.dashboard')

@section('title', 'Paiements')

@section('content')
@php $currency = \App\Models\Setting::get('app_currency', 'USD'); @endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Paiements</h1>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.payments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Ajouter</a>
        <a href="{{ route('pdf.report') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-pdf me-1"></i>Rapport PDF</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Total</div><div class="h4 mb-0">{{ $stats['total'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Complétés</div><div class="h4 text-success mb-0">{{ $stats['completed'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">En attente</div><div class="h4 text-warning mb-0">{{ $stats['pending'] }}</div></div></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body text-center"><div class="text-muted small">Revenus</div><div class="h4 text-primary mb-0">{{ number_format($stats['revenue'], 0, ',', ' ') }} {{ $currency }}</div></div></div></div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Recherche</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Référence, utilisateur…">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Statut</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tous</option>
                    @foreach (\App\Enums\PaymentStatus::cases() as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Tous</option>
                    @foreach (['deposit', 'rental', 'refund', 'penalty'] as $type)
                        <option value="{{ $type }}" @selected(request('type') === $type)>{{ ucfirst($type) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small">Du</label>
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Au</label>
                <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">Filtrer</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th>Référence</th>
                    <th>Utilisateur</th>
                    <th>Montant</th>
                    <th>Type</th>
                    <th>Statut</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $payment)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $payment->reference }}</div>
                        @if ($payment->labpay_reference)
                            <div class="small text-muted">{{ $payment->labpay_reference }}</div>
                        @endif
                    </td>
                    <td>
                        <div>{{ $payment->user?->name ?? '—' }}</div>
                        <div class="small text-muted">{{ $payment->user?->email }}</div>
                    </td>
                    <td>{{ number_format($payment->amount, 2, ',', ' ') }} {{ $currency }}</td>
                    <td>{{ ucfirst($payment->type) }}</td>
                    <td>
                        @php
                            $badge = match($payment->status->value) {
                                'completed' => 'success',
                                'failed', 'refunded' => 'danger',
                                'processing' => 'info',
                                default => 'warning',
                            };
                        @endphp
                        <span class="badge bg-{{ $badge }}">{{ $payment->status->label() }}</span>
                    </td>
                    <td class="small">{{ $payment->created_at->format('d/m/Y H:i') }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.payments.show', $payment) }}" class="btn btn-sm btn-outline-primary">Détails</a>
                        <a href="{{ route('admin.payments.edit', $payment) }}" class="btn btn-sm btn-outline-secondary">Modifier</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Aucun paiement trouvé.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($payments->hasPages())
        <div class="card-footer bg-white">{{ $payments->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
