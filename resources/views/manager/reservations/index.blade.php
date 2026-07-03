@extends('layouts.dashboard')

@section('title', 'Réservations')

@section('content')
<h1 class="h3 mb-4">Gestion des réservations</h1>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Réf.</th><th>Véhicule</th><th>Client</th><th>Période</th><th>Statut</th><th></th></tr></thead>
            <tbody>
                @foreach($reservations as $r)
                <tr>
                    <td>{{ $r->reference }}</td>
                    <td>{{ $r->vehicle->title }}</td>
                    <td>{{ $r->client->name }}</td>
                    <td>{{ $r->start_date->format('d/m') }} - {{ $r->end_date->format('d/m/Y') }}</td>
                    <td><span class="badge bg-{{ $r->status->badgeClass() }}">{{ $r->status->label() }}</span></td>
                    <td><a href="{{ route('manager.reservations.show', $r) }}" class="btn btn-sm btn-outline-primary">Gérer</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $reservations->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
