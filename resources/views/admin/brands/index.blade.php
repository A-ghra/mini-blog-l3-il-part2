@extends('layouts.dashboard')

@section('title', 'Marques')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Marques</h1>
    <a href="{{ route('admin.brands.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Ajouter</a>
</div>

<form method="GET" action="{{ route('admin.brands.index') }}" class="row g-2 mb-4">
    <div class="col-md-4">
        <input type="text" name="search" class="form-control" placeholder="Rechercher..." value="{{ request('search') }}">
    </div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Filtrer</button></div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Nom</th><th>Véhicules</th><th>Statut</th><th></th></tr></thead>
            <tbody>
                @forelse($brands as $brand)
                <tr>
                    <td>{{ $brand->name }}</td>
                    <td>{{ $brand->vehicles_count }}</td>
                    <td><span class="badge bg-{{ $brand->is_active ? 'success' : 'secondary' }}">{{ $brand->is_active ? 'Actif' : 'Inactif' }}</span></td>
                    <td class="text-end">
                        <a href="{{ route('admin.brands.edit', $brand) }}" class="btn btn-sm btn-outline-primary">Modifier</a>
                        <form action="{{ route('admin.brands.destroy', $brand) }}" method="POST" class="d-inline">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ?')">Supprimer</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Aucune marque</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $brands->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
