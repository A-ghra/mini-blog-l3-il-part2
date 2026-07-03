@extends('layouts.dashboard')

@section('page-title', 'Réserver un véhicule')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            @if ($vehicle->main_image)
                <img src="{{ asset('storage/' . $vehicle->main_image) }}" class="card-img-top object-fit-cover" alt="{{ $vehicle->title }}" style="height: 220px;">
            @else
                <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center" style="height: 220px;">
                    <i class="bi bi-car-front display-4 text-secondary"></i>
                </div>
            @endif
            <div class="card-body">
                <h2 class="h5 fw-semibold">{{ $vehicle->title }}</h2>
                <p class="text-muted small mb-2">{{ $vehicle->brand?->name }} · {{ $vehicle->model }} ({{ $vehicle->year }})</p>
                <p class="text-muted small"><i class="bi bi-geo-alt"></i> {{ $vehicle->city }}</p>
                <hr>
                <div class="d-flex justify-content-between">
                    <span>Prix / jour</span>
                    <strong class="text-primary">{{ number_format($vehicle->price_per_day, 2, ',', ' ') }} €</strong>
                </div>
                <div class="d-flex justify-content-between mt-2">
                    <span>Caution</span>
                    <strong>{{ number_format($vehicle->deposit_amount, 2, ',', ' ') }} €</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Dates de location</div>
            <div class="card-body">
                <form action="{{ route('client.reservations.store', $vehicle) }}" method="POST">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Date de début <span class="text-danger">*</span></label>
                            <input type="date" name="start_date" id="start_date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date') }}" min="{{ date('Y-m-d') }}" required>
                            @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">Date de fin <span class="text-danger">*</span></label>
                            <input type="date" name="end_date" id="end_date" class="form-control @error('end_date') is-invalid @enderror" value="{{ old('end_date') }}" required>
                            @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="notes" class="form-label">Notes (optionnel)</label>
                            <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="Informations complémentaires pour le propriétaire…">{{ old('notes') }}</textarea>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="alert alert-info mt-4 mb-0">
                        <i class="bi bi-info-circle me-2"></i>
                        Après validation, vous devrez payer la caution pour confirmer votre réservation.
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-calendar-check me-2"></i>Confirmer la réservation
                        </button>
                        <a href="{{ route('catalog.show', $vehicle) }}" class="btn btn-outline-secondary">Retour</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
