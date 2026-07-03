@extends('layouts.app')

@section('title', $vehicle->title)

@section('content')
<div class="container py-4">
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Accueil</a></li>
            <li class="breadcrumb-item"><a href="{{ route('search') }}">Recherche</a></li>
            <li class="breadcrumb-item active">{{ $vehicle->title }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4 overflow-hidden">
                @php $slides = collect([$vehicle->main_image])->merge($vehicle->photos->pluck('path'))->filter(); @endphp
                @if ($slides->isNotEmpty())
                    <div id="publicVehicleGallery" class="carousel slide">
                        <div class="carousel-inner">
                            @foreach ($slides as $index => $path)
                                <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                                    <img src="{{ asset('storage/' . $path) }}" class="d-block w-100 object-fit-cover" alt="{{ $vehicle->title }}" style="max-height: 420px;">
                                </div>
                            @endforeach
                        </div>
                        @if ($slides->count() > 1)
                            <button class="carousel-control-prev" type="button" data-bs-target="#publicVehicleGallery" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                            <button class="carousel-control-next" type="button" data-bs-target="#publicVehicleGallery" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
                        @endif
                    </div>
                @else
                    <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center" style="height: 320px;">
                        <i class="bi bi-car-front display-1 text-secondary"></i>
                    </div>
                @endif
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="badge bg-{{ $vehicle->status->badgeClass() }}">{{ $vehicle->status->label() }}</span>
                        @if ($vehicle->category)
                            <span class="badge bg-light text-dark border">{{ $vehicle->category->name }}</span>
                        @endif
                    </div>
                    <h1 class="h2 fw-bold mb-2">{{ $vehicle->title }}</h1>
                    <p class="text-muted mb-3">
                        {{ $vehicle->brand?->name }} {{ $vehicle->model }} · {{ $vehicle->year }} · {{ $vehicle->color }}
                    </p>
                    <p class="mb-0">{{ $vehicle->description }}</p>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Caractéristiques</div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6 col-md-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-people text-primary"></i>
                                <span>{{ $vehicle->seats }} places</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-fuel-pump text-primary"></i>
                                <span>{{ ucfirst($vehicle->fuel_type) }}</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-gear text-primary"></i>
                                <span>{{ ucfirst($vehicle->transmission) }}</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-geo-alt text-primary"></i>
                                <span>{{ $vehicle->city }}</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-speedometer2 text-primary"></i>
                                <span>{{ $vehicle->mileage ? number_format($vehicle->mileage, 0, ',', ' ') . ' km' : '—' }}</span>
                            </div>
                        </div>
                        <div class="col-sm-6 col-md-4">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-card-text text-primary"></i>
                                <span>{{ $vehicle->plate_number }}</span>
                            </div>
                        </div>
                    </div>
                    @if ($vehicle->features && count($vehicle->features))
                        <hr>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($vehicle->features as $feature)
                                <span class="badge bg-primary bg-opacity-10 text-primary">{{ $feature }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            @if ($vehicle->reviews->isNotEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">
                        Avis ({{ $vehicle->reviews->count() }})
                    </div>
                    <div class="card-body">
                        @foreach ($vehicle->reviews as $review)
                            <div class="@if (!$loop->last) border-bottom pb-3 mb-3 @endif">
                                <div class="d-flex justify-content-between mb-1">
                                    <strong>{{ $review->reviewer->name }}</strong>
                                    <span class="text-warning">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="bi bi-star{{ $i <= $review->rating ? '-fill' : '' }}"></i>
                                        @endfor
                                    </span>
                                </div>
                                <p class="text-muted small mb-0">{{ $review->comment }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                <div class="card-body">
                    <div class="text-center mb-4">
                        <div class="display-6 fw-bold text-primary">
                            {{ number_format($vehicle->price_per_day, 2, ',', ' ') }} €
                        </div>
                        <span class="text-muted">par jour</span>
                        <div class="small text-muted mt-1">
                            Caution : {{ number_format($vehicle->deposit_amount, 2, ',', ' ') }} €
                        </div>
                    </div>

                    @auth
                        @can('update', $vehicle)
                            <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-outline-secondary w-100">
                                <i class="bi bi-pencil me-2"></i>Modifier mon annonce
                            </a>
                        @else
                            @if ($vehicle->status->value === 'available')
                                @can('create', \App\Models\Vehicle::class)
                                    <a href="{{ route('client.reservations.create', $vehicle) }}" class="btn btn-primary w-100 btn-lg mb-2">
                                        <i class="bi bi-calendar-plus me-2"></i>Réserver
                                    </a>
                                @endcan
                            @else
                                <button class="btn btn-secondary w-100" disabled>Non disponible</button>
                            @endif
                        @endcan
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary w-100 btn-lg">
                            Connectez-vous pour réserver
                        </a>
                    @endauth

                    <hr>

                    <h3 class="h6 fw-semibold mb-3">Propriétaire</h3>
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle bg-primary bg-opacity-10 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                            <i class="bi bi-person fs-4 text-primary"></i>
                        </div>
                        <div>
                            <div class="fw-semibold">{{ $vehicle->owner->name }}</div>
                            @if ($vehicle->owner->city)
                                <div class="text-muted small">{{ $vehicle->owner->city }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
