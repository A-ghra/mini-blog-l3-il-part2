@extends('layouts.dashboard')

@section('page-title', 'Mes réservations')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">{{ $reservations->total() }} réservation(s)</p>
    <a href="{{ route('search') }}" class="btn btn-primary">
        <i class="bi bi-search me-2"></i>Nouvelle réservation
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Référence</th>
                    <th>Véhicule</th>
                    <th>Période</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reservations as $reservation)
                    <tr>
                        <td class="fw-semibold">{{ $reservation->reference }}</td>
                        <td>
                            <div>{{ $reservation->vehicle?->title }}</div>
                            <div class="small text-muted">{{ $reservation->vehicle?->brand?->name }}</div>
                        </td>
                        <td class="small">
                            {{ $reservation->start_date->format('d/m/Y') }}<br>
                            {{ $reservation->end_date->format('d/m/Y') }}
                            <span class="text-muted">({{ $reservation->days }} j)</span>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ number_format($reservation->total_amount, 2, ',', ' ') }} €</div>
                            <div class="small text-muted">Caution : {{ number_format($reservation->deposit_amount, 2, ',', ' ') }} €</div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $reservation->status->badgeClass() }}">{{ $reservation->status->label() }}</span>
                        </td>
                        <td class="text-end">
                            <a href="{{ route('client.reservations.show', $reservation) }}" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i> Détails
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-calendar-x display-6 d-block mb-2"></i>
                            Aucune réservation pour le moment.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($reservations->hasPages())
        <div class="card-footer bg-white">
            {{ $reservations->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
