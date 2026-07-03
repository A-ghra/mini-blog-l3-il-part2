@extends('layouts.dashboard')

@section('page-title', $vehicle->title)

@section('content')
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div id="vehicleGallery" class="carousel slide" data-bs-ride="carousel">
                <div class="carousel-inner">
                    @php $slides = collect([$vehicle->main_image])->merge($vehicle->photos->pluck('path'))->filter(); @endphp
                    @forelse ($slides as $index => $path)
                        <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                            <img src="{{ asset('storage/' . $path) }}" class="d-block w-100 object-fit-cover" alt="{{ $vehicle->title }}" style="max-height: 420px;">
                        </div>
                    @empty
                        <div class="carousel-item active">
                            <div class="bg-light d-flex align-items-center justify-content-center" style="height: 320px;">
                                <i class="bi bi-car-front display-1 text-muted"></i>
                            </div>
                        </div>
                    @endforelse
                </div>
                @if ($slides->count() > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#vehicleGallery" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                    <button class="carousel-control-next" type="button" data-bs-target="#vehicleGallery" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
                @endif
            </div>
            @if ($slides->count() > 1)
                <div class="card-body pt-3">
                    <div class="d-flex gap-2 flex-wrap">
                        @foreach ($slides as $path)
                            <img src="{{ asset('storage/' . $path) }}" alt="" class="rounded border" width="72" height="54" style="object-fit:cover;">
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Informations</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6"><strong>Marque :</strong> {{ $vehicle->brand?->name }}</div>
                    <div class="col-sm-6"><strong>Modèle :</strong> {{ $vehicle->model }}</div>
                    <div class="col-sm-6"><strong>Catégorie :</strong> {{ $vehicle->category?->name }}</div>
                    <div class="col-sm-6"><strong>Année :</strong> {{ $vehicle->year }}</div>
                    <div class="col-sm-6"><strong>Couleur :</strong> {{ $vehicle->color }}</div>
                    <div class="col-sm-6"><strong>Immatriculation :</strong> {{ $vehicle->plate_number }}</div>
                    <div class="col-sm-6"><strong>Ville :</strong> {{ $vehicle->city }}</div>
                    <div class="col-sm-6"><strong>Kilométrage :</strong> {{ $vehicle->mileage ? number_format($vehicle->mileage, 0, ',', ' ') . ' km' : '—' }}</div>
                    <div class="col-sm-6"><strong>Places :</strong> {{ $vehicle->seats }}</div>
                    <div class="col-sm-6"><strong>Carburant :</strong> {{ ucfirst($vehicle->fuel_type) }}</div>
                    <div class="col-sm-6"><strong>Transmission :</strong> {{ ucfirst($vehicle->transmission) }}</div>
                    <div class="col-12"><strong>Description :</strong><p class="mb-0 mt-1">{{ $vehicle->description }}</p></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge bg-{{ $vehicle->status->badgeClass() }}">{{ $vehicle->status->label() }}</span>
                    <span class="badge bg-{{ $vehicle->is_available ? 'success' : 'secondary' }}">{{ $vehicle->is_available ? 'Disponible' : 'Indisponible' }}</span>
                </div>
                <div class="display-6 fw-bold text-primary mb-1">{{ number_format($vehicle->price_per_day, 2, ',', ' ') }} €</div>
                <div class="text-muted small mb-3">par jour · Caution {{ number_format($vehicle->deposit_amount, 2, ',', ' ') }} €</div>

                <hr>
                <h3 class="h6 fw-semibold">Propriétaire</h3>
                <p class="mb-3">{{ $vehicle->owner->name }}<br><span class="text-muted small">{{ $vehicle->owner->email }}</span></p>

                <div class="d-grid gap-2">
                    <a href="{{ route('catalog.show', $vehicle) }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-up-right me-1"></i>Voir l'annonce publique</a>
                    @can('update', $vehicle)
                        <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Modifier</a>
                    @endcan
                    @if ($vehicle->is_available && $vehicle->status->value === 'available')
                        <a href="{{ route('client.reservations.create', $vehicle) }}" class="btn btn-success"><i class="bi bi-calendar-plus me-1"></i>Réserver</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
