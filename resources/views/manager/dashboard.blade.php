@extends('layouts.dashboard')

@section('title', 'Tableau de bord Gestionnaire')

@section('content')
<h1 class="h3 mb-4">Tableau de bord Gestionnaire</h1>
<div class="row g-3 mb-4">
    @foreach([['Réservations', $stats['reservations'], 'calendar-check', 'primary'], ['En attente', $stats['pending'], 'hourglass', 'warning'], ['Paiements', $stats['payments'], 'credit-card', 'success'], ['Contrats à signer', $stats['contracts'], 'file-earmark-text', 'info']] as [$label, $value, $icon, $color])
    <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body d-flex align-items-center gap-3">
        <div class="bg-{{ $color }} bg-opacity-10 text-{{ $color }} rounded p-3"><i class="bi bi-{{ $icon }} fs-4"></i></div>
        <div><div class="text-muted small">{{ $label }}</div><div class="fs-4 fw-bold">{{ $value }}</div></div>
    </div></div></div>
    @endforeach
</div>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0">Réservations récentes</h5></div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Réf.</th><th>Véhicule</th><th>Client</th><th>Statut</th><th></th></tr></thead>
            <tbody>
                @foreach($recentReservations as $r)
                <tr>
                    <td>{{ $r->reference }}</td>
                    <td>{{ $r->vehicle->title }}</td>
                    <td>{{ $r->client->name }}</td>
                    <td><span class="badge bg-{{ $r->status->badgeClass() }}">{{ $r->status->label() }}</span></td>
                    <td><a href="{{ route('manager.reservations.show', $r) }}" class="btn btn-sm btn-outline-primary">Voir</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
