@extends('layouts.dashboard')

@section('title', 'Réservation '.$reservation->reference)

@section('content')
<h1 class="h3 mb-4">Réservation {{ $reservation->reference }}</h1>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4"><div class="card-body">
            <h5>{{ $reservation->vehicle->title }}</h5>
            <p class="text-muted">Client: {{ $reservation->client->name }} | Propriétaire: {{ $reservation->owner->name }}</p>
            <p>Période: {{ $reservation->start_date->format('d/m/Y') }} → {{ $reservation->end_date->format('d/m/Y') }} ({{ $reservation->days }} jours)</p>
            <p>Total: <strong>{{ number_format($reservation->total_amount, 2) }} $</strong> | Caution: {{ number_format($reservation->deposit_amount, 2) }} $</p>
        </div></div>
        @if($reservation->contract)
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h6>Contrat {{ $reservation->contract->contract_number }}</h6>
            <span class="badge bg-info">{{ $reservation->contract->status }}</span>
        </div></div>
        @endif
    </div>
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h6>Changer le statut</h6>
            <form action="{{ route('manager.reservations.status', $reservation) }}" method="POST">@csrf @method('PATCH')
                <select name="status" class="form-select mb-3">
                    @foreach(\App\Enums\ReservationStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected($reservation->status === $s)>{{ $s->label() }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary w-100">Mettre à jour</button>
            </form>
        </div></div>
    </div>
</div>
@endsection
