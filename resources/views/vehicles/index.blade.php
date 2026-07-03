@extends('layouts.dashboard')

@section('page-title', 'Mes véhicules')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">{{ $vehicles->total() }} véhicule(s)</p>
    @can('create', \App\Models\Vehicle::class)
        <a href="{{ route('vehicles.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-2"></i>Ajouter un véhicule
        </a>
    @endcan
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('vehicles.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="search" class="form-label">Recherche</label>
                <input type="text" name="search" id="search" class="form-control" value="{{ $filters['search'] ?? '' }}" placeholder="Marque, modèle, ville…">
            </div>
            <div class="col-md-2">
                <label for="brand_id" class="form-label">Marque</label>
                <select name="brand_id" id="brand_id" class="form-select">
                    <option value="">Toutes</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}" @selected(($filters['brand_id'] ?? '') == $brand->id)>{{ $brand->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="category_id" class="form-label">Catégorie</label>
                <select name="category_id" id="category_id" class="form-select">
                    <option value="">Toutes</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label for="city" class="form-label">Ville</label>
                <input type="text" name="city" id="city" class="form-control" value="{{ $filters['city'] ?? '' }}">
            </div>
            <div class="col-md-1">
                <label for="min_price" class="form-label">Prix min</label>
                <input type="number" name="min_price" id="min_price" class="form-control" value="{{ $filters['min_price'] ?? '' }}" min="0">
            </div>
            <div class="col-md-1">
                <label for="max_price" class="form-label">Prix max</label>
                <input type="number" name="max_price" id="max_price" class="form-control" value="{{ $filters['max_price'] ?? '' }}" min="0">
            </div>
            <div class="col-md-2">
                <label for="available" class="form-label">Disponibilité</label>
                <select name="available" id="available" class="form-select">
                    <option value="">Tous</option>
                    <option value="1" @selected(($filters['available'] ?? '') === '1')>Disponibles</option>
                    <option value="0" @selected(($filters['available'] ?? '') === '0')>Indisponibles</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Filtrer</button>
                <a href="{{ route('vehicles.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

@if ($vehicles->isEmpty())
    <div class="card border-0 shadow-sm text-center py-5">
        <i class="bi bi-car-front display-4 text-muted mb-3 d-block"></i>
        <h2 class="h5">Aucun véhicule trouvé</h2>
        <p class="text-muted mb-4">Publiez votre premier véhicule ou modifiez vos filtres.</p>
        @can('create', \App\Models\Vehicle::class)
            <a href="{{ route('vehicles.create') }}" class="btn btn-primary">Ajouter un véhicule</a>
        @endcan
    </div>
@else
    <div class="table-responsive card border-0 shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Photo</th>
                    <th>Marque / Modèle</th>
                    <th>Année</th>
                    <th>Prix / jour</th>
                    <th>Statut</th>
                    <th>Disponibilité</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($vehicles as $vehicle)
                    <tr>
                        <td style="width: 80px;">
                            @if ($vehicle->main_image)
                                <img src="{{ asset('storage/' . $vehicle->main_image) }}" alt="" class="rounded object-fit-cover" width="64" height="48">
                            @else
                                <div class="bg-light rounded d-flex align-items-center justify-content-center" style="width:64px;height:48px;"><i class="bi bi-car-front text-muted"></i></div>
                            @endif
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $vehicle->brand?->name }} {{ $vehicle->model }}</div>
                            <div class="small text-muted">{{ $vehicle->title }}</div>
                        </td>
                        <td>{{ $vehicle->year }}</td>
                        <td class="fw-semibold text-primary">{{ number_format($vehicle->price_per_day, 2, ',', ' ') }} €</td>
                        <td><span class="badge bg-{{ $vehicle->status->badgeClass() }}">{{ $vehicle->status->label() }}</span></td>
                        <td>
                            @if ($vehicle->is_available)
                                <span class="badge bg-success">Disponible</span>
                            @else
                                <span class="badge bg-secondary">Indisponible</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('vehicles.show', $vehicle) }}" class="btn btn-outline-secondary" title="Voir"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('catalog.show', $vehicle) }}" class="btn btn-outline-info" title="Annonce publique"><i class="bi bi-box-arrow-up-right"></i></a>
                                @can('update', $vehicle)
                                    <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-outline-primary" title="Modifier"><i class="bi bi-pencil"></i></a>
                                @endcan
                                @can('delete', $vehicle)
                                    <form action="{{ route('vehicles.destroy', $vehicle) }}" method="POST" class="d-inline" data-confirm="Supprimer définitivement ce véhicule et toutes ses photos ?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $vehicles->links('pagination::bootstrap-5') }}
    </div>
@endif
@endsection
