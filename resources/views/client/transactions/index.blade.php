@extends('layouts.dashboard')

@section('title', 'Mes transactions')
@section('page-title', 'Historique des paiements')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="text-muted small">En attente</div>
                <div class="h3 text-warning mb-0">{{ $stats['pending'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="text-muted small">Réussies</div>
                <div class="h3 text-success mb-0">{{ $stats['success'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="text-muted small">Échouées</div>
                <div class="h3 text-danger mb-0">{{ $stats['failed'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="text-muted small">Annulées</div>
                <div class="h3 text-secondary mb-0">{{ $stats['cancelled'] ?? 0 }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Recherche</label>
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Référence, téléphone…">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Statut</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tous</option>
                    @foreach (['pending' => 'En attente', 'success' => 'Réussi', 'failed' => 'Échoué', 'cancelled' => 'Annulé'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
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
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-sm me-1">Filtrer</button>
                <a href="{{ route('client.transactions.index') }}" class="btn btn-outline-secondary btn-sm">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Montant</th>
                    <th>Numéro</th>
                    <th>Fournisseur</th>
                    <th>Référence LabPay</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $transaction)
                    <tr>
                        <td class="small">{{ $transaction->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            {{ number_format($transaction->amount, 2, ',', ' ') }}
                            {{ $transaction->currency }}
                        </td>
                        <td>{{ $transaction->phone ?? '—' }}</td>
                        <td>{{ $transaction->provider ?? '—' }}</td>
                        <td>
                            <div class="small">{{ $transaction->labpay_reference ?? '—' }}</div>
                            <div class="text-muted small">{{ $transaction->reference }}</div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $transaction->status->badgeClass() }}">
                                {{ $transaction->status->label() }}
                            </span>
                        </td>
                        <td>
                            @if ($transaction->status->value === 'success' && $transaction->payment)
                                <a href="{{ route('pdf.receipt', $transaction->payment) }}" class="btn btn-sm btn-outline-primary" title="Télécharger le reçu">
                                    <i class="bi bi-file-pdf"></i>
                                </a>
                            @endif
                            @if ($transaction->status->value === 'pending')
                                <a href="{{ route('client.payment.status', $transaction) }}" class="btn btn-sm btn-outline-secondary" title="Statut JSON" target="_blank">
                                    <i class="bi bi-arrow-repeat"></i>
                                </a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Aucune transaction trouvée.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($transactions->hasPages())
        <div class="card-footer bg-white">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
