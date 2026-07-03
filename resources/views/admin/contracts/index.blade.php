@extends('layouts.dashboard')

@section('title', 'Contrats')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Contrats</h1>
    <a href="{{ route('admin.contracts.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Ajouter</a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="N° contrat, réservation…">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tous statuts</option>
                    @foreach (['draft', 'pending_signatures', 'signed', 'cancelled'] as $s)
                        <option value="{{ $s }}" @selected(request('status') === $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <input type="date" name="from" class="form-control form-control-sm" value="{{ request('from') }}" placeholder="Du">
            </div>
            <div class="col-md-2">
                <input type="date" name="to" class="form-control form-control-sm" value="{{ request('to') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                <a href="{{ route('admin.contracts.index') }}" class="btn btn-outline-secondary btn-sm">Réinitialiser</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr><th>N° Contrat</th><th>Réservation</th><th>Client</th><th>Véhicule</th><th>Statut</th><th>Date</th><th></th></tr>
            </thead>
            <tbody>
                @forelse($contracts as $contract)
                <tr>
                    <td class="fw-semibold">{{ $contract->contract_number }}</td>
                    <td>{{ $contract->reservation?->reference ?? '—' }}</td>
                    <td>{{ $contract->reservation?->client?->name ?? '—' }}</td>
                    <td>{{ $contract->reservation?->vehicle?->title ?? '—' }}</td>
                    <td><span class="badge bg-{{ $contract->status === 'signed' ? 'success' : 'secondary' }}">{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span></td>
                    <td class="small">{{ $contract->created_at->format('d/m/Y') }}</td>
                    <td class="text-end">
                        <a href="{{ route('admin.contracts.show', $contract) }}" class="btn btn-sm btn-outline-primary">Voir</a>
                        <a href="{{ route('admin.contracts.edit', $contract) }}" class="btn btn-sm btn-outline-secondary">Modifier</a>
                        @if ($contract->pdf_path)
                            <a href="{{ route('pdf.contract', $contract) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i></a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Aucun contrat.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($contracts->hasPages())
        <div class="card-footer bg-white">{{ $contracts->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
