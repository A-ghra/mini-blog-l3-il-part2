@extends('layouts.dashboard')

@section('title', 'Contrat '.$contract->contract_number)

@section('content')
<div class="mb-4">
    <a href="{{ route('admin.contracts.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Retour</a>
    @can('update', $contract)
        <a href="{{ route('admin.contracts.edit', $contract) }}" class="btn btn-sm btn-outline-primary ms-2">Modifier</a>
    @endcan
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between">
                <span class="fw-semibold">{{ $contract->contract_number }}</span>
                <span class="badge bg-{{ $contract->status === 'signed' ? 'success' : 'warning' }}">{{ str_replace('_', ' ', ucfirst($contract->status)) }}</span>
            </div>
            <div class="card-body">
                <pre class="small bg-light p-3 rounded" style="white-space: pre-wrap;">{{ $contract->content }}</pre>
                @if ($contract->terms)
                    <h3 class="h6 mt-4">Conditions</h3>
                    <p class="small text-muted">{{ $contract->terms }}</p>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white fw-semibold">Parties</div>
            <div class="card-body small">
                <p><strong>Client :</strong> {{ $contract->reservation?->client?->name }}</p>
                <p><strong>Propriétaire :</strong> {{ $contract->reservation?->owner?->name }}</p>
                <p><strong>Véhicule :</strong> {{ $contract->reservation?->vehicle?->title }}</p>
                <p><strong>Période :</strong> {{ $contract->reservation?->start_date?->format('d/m/Y') }} — {{ $contract->reservation?->end_date?->format('d/m/Y') }}</p>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Signatures</div>
            <div class="card-body small">
                <p>Propriétaire : {{ $contract->signed_at_owner?->format('d/m/Y H:i') ?? 'En attente' }}</p>
                <p>Client : {{ $contract->signed_at_client?->format('d/m/Y H:i') ?? 'En attente' }}</p>
                @if ($contract->pdf_path)
                    <a href="{{ route('pdf.contract', $contract) }}" class="btn btn-primary w-100 mt-2"><i class="bi bi-file-pdf me-1"></i>Télécharger PDF</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
