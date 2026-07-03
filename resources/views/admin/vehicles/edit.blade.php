@extends('layouts.dashboard')

@section('page-title', 'Modifier : ' . $vehicle->title)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-pencil me-2"></i>Modifier le véhicule</div>
            <div class="card-body">
                <x-vehicle-form :vehicle="$vehicle" :brands="$brands" :categories="$categories" :owners="$owners" :action="route('admin.vehicles.update', $vehicle)" method="PUT">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Enregistrer</button>
                    <a href="{{ route('admin.vehicles.index') }}" class="btn btn-outline-secondary">Annuler</a>
                </x-vehicle-form>
            </div>
        </div>
    </div>
</div>
@endsection
