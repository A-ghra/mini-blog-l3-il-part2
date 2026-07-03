@extends('layouts.app')

@section('title', 'Accueil — Location de véhicules')

@section('content')
<section class="hero-gradient text-white py-5">
    <div class="container py-4">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h1 class="display-5 fw-bold mb-3">Louez le véhicule parfait, en toute simplicité</h1>
                <p class="lead mb-4 opacity-90">
                    Des milliers de véhicules disponibles près de chez vous. Réservez en ligne et partez l'esprit tranquille.
                </p>
                <form action="{{ route('search') }}" method="GET" class="row g-2 bg-white rounded-3 p-3 shadow">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control" placeholder="Marque, modèle, ville…">
                    </div>
                    <div class="col-md-3">
                        <input type="text" name="city" class="form-control" placeholder="Ville">
                    </div>
                    <div class="col-md-3">
                        <input type="date" name="start_date" class="form-control" min="{{ date('Y-m-d') }}">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1"></i>Rechercher
                        </button>
                    </div>
                </form>
            </div>
            <div class="col-lg-5 text-center d-none d-lg-block">
                <i class="bi bi-car-front display-1 opacity-50"></i>
            </div>
        </div>
    </div>
</section>

<section class="py-4 bg-white border-bottom">
    <div class="container">
        <div class="row g-3 text-center">
            <div class="col-md-4">
                <div class="p-3">
                    <div class="display-6 fw-bold text-primary">{{ number_format($stats['vehicles']) }}</div>
                    <div class="text-muted">Véhicules disponibles</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <div class="display-6 fw-bold text-primary">{{ number_format($stats['users']) }}</div>
                    <div class="text-muted">Utilisateurs inscrits</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="p-3">
                    <div class="display-6 fw-bold text-primary">{{ number_format($stats['reservations']) }}</div>
                    <div class="text-muted">Réservations effectuées</div>
                </div>
            </div>
        </div>
    </div>
</section>

@if ($categories->isNotEmpty())
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h3 fw-bold mb-0">Catégories populaires</h2>
            <a href="{{ route('search') }}" class="btn btn-outline-primary btn-sm">Voir tout</a>
        </div>
        <div class="row g-3">
            @foreach ($categories as $category)
                <div class="col-6 col-md-3">
                    <a href="{{ route('search', ['category_id' => $category->id]) }}" class="card text-decoration-none h-100 border-0 shadow-sm">
                        <div class="card-body text-center py-4">
                            <i class="bi bi-{{ $category->icon ?? 'tag' }} fs-1 text-primary mb-2 d-block"></i>
                            <h3 class="h6 fw-semibold text-dark mb-1">{{ $category->name }}</h3>
                            <span class="text-muted small">{{ $category->vehicles_count }} véhicule(s)</span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="py-5 bg-white">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="h3 fw-bold mb-0">Véhicules récents</h2>
            <a href="{{ route('search') }}" class="btn btn-outline-primary btn-sm">Explorer</a>
        </div>

        @if ($vehicles->isEmpty())
            <div class="text-center py-5 text-muted">
                <i class="bi bi-car-front display-4 d-block mb-3"></i>
                <p class="mb-0">Aucun véhicule disponible pour le moment.</p>
            </div>
        @else
            <div class="row g-4">
                @foreach ($vehicles as $vehicle)
                    <div class="col-md-6 col-lg-4">
                        <div class="card vehicle-card h-100 border-0 shadow-sm">
                            @if ($vehicle->main_image)
                                <img src="{{ asset('storage/' . $vehicle->main_image) }}" class="card-img-top object-fit-cover" alt="{{ $vehicle->title }}" style="height: 200px;">
                            @else
                                <div class="bg-secondary bg-opacity-10 d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="bi bi-car-front text-secondary display-4"></i>
                                </div>
                            @endif
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="badge bg-success">{{ $vehicle->status->label() }}</span>
                                    @if ($vehicle->brand)
                                        <small class="text-muted">{{ $vehicle->brand->name }}</small>
                                    @endif
                                </div>
                                <h3 class="h6 fw-semibold">
                                    <a href="{{ route('catalog.show', $vehicle) }}" class="text-decoration-none text-dark stretched-link">
                                        {{ $vehicle->title }}
                                    </a>
                                </h3>
                                <p class="text-muted small mb-2">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $vehicle->city }}
                                    @if ($vehicle->category)
                                        · {{ $vehicle->category->name }}
                                    @endif
                                </p>
                                <div class="fw-bold text-primary">
                                    {{ number_format($vehicle->price_per_day, 2, ',', ' ') }} €
                                    <span class="text-muted fw-normal small">/ jour</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="py-5 bg-primary text-white">
    <div class="container text-center">
        <h2 class="h3 fw-bold mb-3">Proposez votre véhicule</h2>
        <p class="lead mb-4 opacity-90">Gagnez de l'argent en louant votre voiture quand vous ne l'utilisez pas.</p>
        @auth
            <a href="{{ route('vehicles.create') }}" class="btn btn-light btn-lg">Publier un véhicule</a>
        @else
            <a href="{{ route('register') }}" class="btn btn-light btn-lg">Créer un compte</a>
        @endauth
    </div>
</section>
@endsection
