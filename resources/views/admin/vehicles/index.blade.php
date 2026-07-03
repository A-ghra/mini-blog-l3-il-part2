@extends('layouts.dashboard')

@section('page-title', 'Gestion des véhicules')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <p class="text-muted mb-0">{{ $vehicles->total() }} véhicule(s)</p>
    @can('create', \App\Models\Vehicle::class)
        <a href="{{ route('admin.vehicles.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-2"></i>Ajouter</a>
    @endcan
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.vehicles.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3"><label class="form-label">Recherche</label><input type="text" name="search" class="form-control" value="{{ $filters['search'] ?? '' }}"></div>
            <div class="col-md-2"><label class="form-label">Marque</label><select name="brand_id" class="form-select"><option value="">Toutes</option>@foreach($brands as $b)<option value="{{ $b->id }}" @selected(($filters['brand_id']??'')==$b->id)>{{ $b->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Catégorie</label><select name="category_id" class="form-select"><option value="">Toutes</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category_id']??'')==$c->id)>{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label">Ville</label><input type="text" name="city" class="form-control" value="{{ $filters['city'] ?? '' }}"></div>
            <div class="col-md-2"><label class="form-label">Disponibilité</label><select name="available" class="form-select"><option value="">Tous</option><option value="1" @selected(($filters['available']??'')==='1')>Disponibles</option><option value="0" @selected(($filters['available']??'')==='0')>Indisponibles</option></select></div>
            <div class="col-md-1"><button class="btn btn-primary w-100">OK</button></div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light"><tr><th>Photo</th><th>Titre</th><th>Propriétaire</th><th>Marque</th><th>Prix/jour</th><th>Statut</th><th>Disponibilité</th><th></th></tr></thead>
            <tbody>
                @forelse($vehicles as $vehicle)
                <tr>
                    <td>@if($vehicle->main_image)<img src="{{ asset('storage/'.$vehicle->main_image) }}" class="rounded" width="48" height="36" style="object-fit:cover">@endif</td>
                    <td>{{ $vehicle->title }}</td>
                    <td>{{ $vehicle->owner->name }}</td>
                    <td>{{ $vehicle->brand->name }}</td>
                    <td>{{ number_format($vehicle->price_per_day, 2, ',', ' ') }} €</td>
                    <td><span class="badge bg-{{ $vehicle->status->badgeClass() }}">{{ $vehicle->status->label() }}</span></td>
                    <td><span class="badge bg-{{ $vehicle->is_available ? 'success' : 'secondary' }}">{{ $vehicle->is_available ? 'Oui' : 'Non' }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('admin.vehicles.show', $vehicle) }}" class="btn btn-sm btn-outline-secondary">Voir</a>
                        @can('update', $vehicle)<a href="{{ route('admin.vehicles.edit', $vehicle) }}" class="btn btn-sm btn-outline-primary">Modifier</a>@endcan
                        @can('delete', $vehicle)<form action="{{ route('admin.vehicles.destroy', $vehicle) }}" method="POST" class="d-inline" data-confirm="Supprimer ?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Supprimer</button></form>@endcan
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">Aucun véhicule.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $vehicles->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
