@extends('layouts.app')

@section('title', 'Rechercher un véhicule')

@section('content')
<div class="container py-4">
    <div class="row g-4">
        <aside class="col-lg-3">
            <div class="card border-0 shadow-sm sticky-top" style="top: 80px;">
                <div class="card-header bg-white fw-semibold">
                    <i class="bi bi-funnel me-2"></i>Filtres
                </div>
                <div class="card-body">
                    <form action="{{ route('search') }}" method="GET" data-ajax-search>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Recherche instantanée</label>
                            <input type="text" name="search" class="form-control form-control-sm" value="{{ $filters['search'] ?? '' }}" placeholder="Titre, modèle…" autocomplete="off">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Catégorie</label>
                            <select name="category_id" class="form-select form-select-sm">
                                <option value="">Toutes</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Marque</label>
                            <select name="brand_id" class="form-select form-select-sm">
                                <option value="">Toutes</option>
                                @foreach ($brands as $brand)
                                    <option value="{{ $brand->id }}" @selected(($filters['brand_id'] ?? '') == $brand->id)>{{ $brand->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Ville</label>
                            <input type="text" name="city" class="form-control form-control-sm" value="{{ $filters['city'] ?? '' }}">
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Prix min.</label>
                                <input type="number" name="min_price" class="form-control form-control-sm" value="{{ $filters['min_price'] ?? '' }}" min="0">
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Prix max.</label>
                                <input type="number" name="max_price" class="form-control form-control-sm" value="{{ $filters['max_price'] ?? '' }}" min="0">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Date début</label>
                            <input type="date" name="start_date" class="form-control form-control-sm" value="{{ $filters['start_date'] ?? '' }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Date fin</label>
                            <input type="date" name="end_date" class="form-control form-control-sm" value="{{ $filters['end_date'] ?? '' }}">
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" name="available" value="1" class="form-check-input" id="available" @checked(($filters['available'] ?? '') === '1')>
                            <label class="form-check-label small" for="available">Disponibles uniquement</label>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">Appliquer</button>
                            <a href="{{ route('search') }}" class="btn btn-outline-secondary btn-sm">Réinitialiser</a>
                        </div>
                    </form>
                </div>
            </div>
        </aside>

        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 fw-bold mb-1">Résultats de recherche</h1>
                    <p class="text-muted mb-0">{{ $vehicles->total() }} véhicule(s) trouvé(s)</p>
                </div>
            </div>

            @if ($vehicles->isEmpty())
                <div id="ajax-search-results">
                    @include('public.partials.search-results', ['vehicles' => $vehicles])
                </div>
            @else
                <div id="ajax-search-results">
                    @include('public.partials.search-results', ['vehicles' => $vehicles])
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
