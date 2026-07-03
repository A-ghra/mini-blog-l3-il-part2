@extends('layouts.dashboard')

@section('title', $vehicle->title)
@section('page-title', 'Détail véhicule')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <h1 class="h4">{{ $vehicle->title }}</h1>
        <p class="text-muted">{{ $vehicle->brand->name }} · {{ $vehicle->model }} · {{ $vehicle->city }}</p>
        <p>{{ $vehicle->description }}</p>
        <dl class="row small">
            <dt class="col-sm-3">Propriétaire</dt><dd class="col-sm-9">{{ $vehicle->owner->name }}</dd>
            <dt class="col-sm-3">Prix / jour</dt><dd class="col-sm-9">{{ number_format($vehicle->price_per_day, 2) }} €</dd>
            <dt class="col-sm-3">Statut</dt><dd class="col-sm-9">{{ $vehicle->status->label() }}</dd>
            <dt class="col-sm-3">Réservations</dt><dd class="col-sm-9">{{ $vehicle->reservations->count() }}</dd>
        </dl>
        <a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="btn btn-primary">Modifier</a>
        <a href="{{ route('admin.vehicles.index') }}" class="btn btn-outline-secondary">Retour</a>
    </div>
</div>
@endsection
