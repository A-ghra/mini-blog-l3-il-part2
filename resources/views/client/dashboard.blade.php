@extends('layouts.dashboard')

@section('page-title', 'Mon espace')

@section('content')
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3"><i class="bi bi-car-front text-primary fs-3"></i></div>
                <div>
                    <p class="text-muted small mb-0">Mes véhicules</p>
                    <h2 class="h3 fw-bold mb-0">{{ $vehicleStats['total'] }}</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-success bg-opacity-10 p-3"><i class="bi bi-check-circle text-success fs-3"></i></div>
                <div>
                    <p class="text-muted small mb-0">Disponibles</p>
                    <h2 class="h3 fw-bold mb-0">{{ $vehicleStats['available'] }}</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-warning bg-opacity-10 p-3"><i class="bi bi-key text-warning fs-3"></i></div>
                <div>
                    <p class="text-muted small mb-0">Loués</p>
                    <h2 class="h3 fw-bold mb-0">{{ $vehicleStats['rented'] }}</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-info bg-opacity-10 p-3"><i class="bi bi-cash-stack text-info fs-3"></i></div>
                <div>
                    <p class="text-muted small mb-0">Revenus générés</p>
                    <h2 class="h3 fw-bold mb-0">{{ number_format($vehicleStats['revenue'], 0, ',', ' ') }} €</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card stat-card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-success bg-opacity-10 p-3"><i class="bi bi-calendar-check text-success fs-3"></i></div>
                <div>
                    <p class="text-muted small mb-0">Réservations totales</p>
                    <h2 class="h3 fw-bold mb-0">{{ $stats['reservations'] }}</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-secondary bg-opacity-10 p-3"><i class="bi bi-file-earmark-text text-secondary fs-3"></i></div>
                <div>
                    <p class="text-muted small mb-0">Contrats</p>
                    <h2 class="h3 fw-bold mb-0">{{ $stats['contracts'] }}</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card shadow-sm border-0 h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3"><i class="bi bi-wallet2 text-primary fs-3"></i></div>
                <div>
                    <p class="text-muted small mb-0">Paiements effectués</p>
                    <h2 class="h3 fw-bold mb-0">{{ number_format($stats['payments'], 0, ',', ' ') }} €</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-car-front me-2"></i>Mes véhicules</span>
                <div class="d-flex gap-2">
                    <a href="{{ route('vehicles.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Ajouter</a>
                    <a href="{{ route('vehicles.index') }}" class="btn btn-sm btn-outline-secondary">Voir tout</a>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Véhicule</th><th>Prix</th><th>Statut</th><th class="text-end">Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($recentVehicles as $vehicle)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $vehicle->brand?->name }} {{ $vehicle->model }}</div>
                                    <div class="small text-muted">{{ $vehicle->title }}</div>
                                </td>
                                <td>{{ number_format($vehicle->price_per_day, 2, ',', ' ') }} €</td>
                                <td><span class="badge bg-{{ $vehicle->status->badgeClass() }}">{{ $vehicle->status->label() }}</span></td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                        <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                        <form action="{{ route('vehicles.destroy', $vehicle) }}" method="POST" class="d-inline" data-confirm="Supprimer ce véhicule ?">@csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">Aucun véhicule publié.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Réservations récentes</span>
                <a href="{{ route('client.reservations.index') }}" class="btn btn-sm btn-outline-primary">Voir tout</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light"><tr><th>Référence</th><th>Véhicule</th><th>Dates</th><th>Statut</th></tr></thead>
                    <tbody>
                        @forelse ($recentReservations as $reservation)
                            <tr>
                                <td><a href="{{ route('client.reservations.show', $reservation) }}" class="text-decoration-none fw-semibold">{{ $reservation->reference }}</a></td>
                                <td>{{ $reservation->vehicle?->title }}</td>
                                <td class="small">{{ $reservation->start_date->format('d/m/Y') }} — {{ $reservation->end_date->format('d/m/Y') }}</td>
                                <td><span class="badge bg-{{ $reservation->status->badgeClass() }}">{{ $reservation->status->label() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">Aucune réservation.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold">Actions rapides</div>
            <div class="card-body d-grid gap-2">
                <a href="{{ route('search') }}" class="btn btn-outline-primary"><i class="bi bi-search me-2"></i>Rechercher un véhicule</a>
                <a href="{{ route('vehicles.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-2"></i>Ajouter un véhicule</a>
                <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary"><i class="bi bi-car-front me-2"></i>Gérer mes véhicules</a>
            </div>
        </div>
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body">
                <h3 class="h6 fw-semibold">Bonjour, {{ auth()->user()->name }} !</h3>
                <p class="small opacity-90 mb-0">Gérez vos véhicules, suivez vos locations et vos revenus depuis votre tableau de bord.</p>
            </div>
        </div>
    </div>
</div>
@endsection
